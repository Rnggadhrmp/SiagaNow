import asyncio
import base64
import hashlib
import hmac
import io
import json
import logging
import os
import threading
import time
from contextlib import asynccontextmanager
from datetime import datetime, timezone
from uuid import uuid4

import httpx
from dotenv import load_dotenv
from fastapi import FastAPI, Header, HTTPException, Request
from fastapi.middleware.cors import CORSMiddleware
from PIL import Image, UnidentifiedImageError
from starlette.concurrency import run_in_threadpool
from starlette.requests import ClientDisconnect

from .alert_mapping import ingest_payload
from .detector import Detector
from .schemas import InferenceResponse
from .water_level import gauge_tolerance, measure

load_dotenv()
Image.MAX_IMAGE_PIXELS = 1_000_000
lock = threading.Lock()
last_frame = 0.0
MAX_FRAME_BYTES = 500_000
FRAME_BODY_TIMEOUT_SECONDS = 15
logger = logging.getLogger(__name__)


@asynccontextmanager
async def lifespan(app):
    app.state.detector = Detector()
    async with httpx.AsyncClient(timeout=8) as client:
        app.state.client = client
        yield


app = FastAPI(title='SiagaNow Webcam Simulation', lifespan=lifespan)
app.add_middleware(CORSMiddleware,
    allow_origins=[o.strip() for o in os.getenv('CORS_ORIGINS', 'http://localhost:8000,http://127.0.0.1:8000').split(',') if o.strip()],
    allow_methods=['GET', 'POST'], allow_headers=['Authorization', 'Content-Type'])


def verify_token(authorization):
    secret = os.getenv('FLOOD_AI_WEBCAM_SIGNING_KEY', '')
    ingest_token = os.getenv('FLOOD_AI_INGEST_TOKEN', '')
    if len(secret.strip()) < 32 or len(ingest_token.strip()) < 32 or secret.strip() == ingest_token.strip():
        raise HTTPException(503, 'WEBCAM_CREDENTIALS_NOT_CONFIGURED')
    try:
        scheme, token = authorization.split(' ', 1)
        encoded, signature = token.split('.')
        expected = hmac.new(secret.encode(), encoded.encode(), hashlib.sha256).hexdigest()
        if scheme != 'Bearer' or not hmac.compare_digest(signature, expected):
            raise ValueError()
        claims = json.loads(base64.urlsafe_b64decode(encoded + '=' * (-len(encoded) % 4)))
        if not time.time() < claims['exp'] <= time.time()+125:
            raise ValueError()
        if (not claims['session_id'] or not isinstance(claims['camera_source_id'], int)
                or not isinstance(claims['calibration'], dict)
                or not isinstance(claims['minimum_confidence'], (int, float))
                or not 0 <= claims['minimum_confidence'] <= 1):
            raise ValueError()
        return claims
    except (ValueError, KeyError, TypeError):
        raise HTTPException(401, 'INVALID_SESSION') from None


@app.get('/health')
def health():
    return {'status': app.state.detector.status, 'model_name': app.state.detector.name,
            'model_version': app.state.detector.version, 'simulation': True,
            'ready': app.state.detector.status == 'READY', 'frame_size': [640, 480]}


def decode_frame(raw):
    image = Image.open(io.BytesIO(raw))
    if image.format != 'JPEG' or image.size != (640, 480):
        image.close()
        raise ValueError()
    try:
        image.load()
    except Exception:
        image.close()
        raise
    return image


def process(raw, claims):
    detector = app.state.detector
    try:
        with decode_frame(raw) as decoded:
            image = decoded.convert('RGB')
    except (UnidentifiedImageError, OSError, ValueError, Image.DecompressionBombError):
        return [], (None, None, None, 'INVALID_FRAME')
    if detector.model is None:
        return [], (None, None, None, detector.status)
    try:
        detections = detector.infer(image)
        return detections, measure(detections, claims['calibration'], claims['minimum_confidence'])
    except Exception:
        logger.exception('Inference failed; returning UNKNOWN measurement')
        return [], (None, None, None, 'INFERENCE_ERROR')


async def require_active_request(request, claims):
    if await request.is_disconnected():
        raise HTTPException(499, 'FRAME_CLIENT_DISCONNECTED')
    if time.time() >= claims['exp']:
        raise HTTPException(401, 'INVALID_SESSION')


def release_completed_work(work):
    try:
        if not work.cancelled():
            work.exception()
    finally:
        lock.release()


@app.post('/infer', response_model=InferenceResponse)
async def infer(request: Request, authorization: str = Header(default='')):
    global last_frame
    claims = verify_token(authorization)
    if request.headers.get('content-type') != 'image/jpeg':
        raise HTTPException(415, 'JPEG_REQUIRED')
    try:
        gauge_tolerance(claims['calibration'])
    except (OverflowError, ValueError):
        raise HTTPException(422, 'CALIBRATION_NOT_CONFIGURED') from None
    if not lock.acquire(blocking=False):
        raise HTTPException(429, 'INFERENCE_BUSY')
    release_on_exit = True
    try:
        raw = bytearray()
        try:
            async with asyncio.timeout(FRAME_BODY_TIMEOUT_SECONDS):
                async for chunk in request.stream():
                    if len(raw) + len(chunk) > MAX_FRAME_BYTES:
                        raise HTTPException(413, 'FRAME_TOO_LARGE')
                    raw.extend(chunk)
        except TimeoutError:
            raise HTTPException(408, 'FRAME_BODY_TIMEOUT') from None
        except ClientDisconnect:
            raise HTTPException(499, 'FRAME_CLIENT_DISCONNECTED') from None
        await require_active_request(request, claims)
        started = time.monotonic()
        if started-last_frame < 0.9:
            raise HTTPException(429, 'RATE_LIMITED')
        last_frame = started
        observed = datetime.now(timezone.utc).isoformat()
        work = asyncio.create_task(run_in_threadpool(process, bytes(raw), claims))
        try:
            detections, measurement = await asyncio.shield(work)
        except asyncio.CancelledError:
            # Cancellation cannot interrupt an active model thread. Keep the
            # sole slot occupied until the thread exits, but never upload it.
            release_on_exit = False
            work.add_done_callback(release_completed_work)
            raise
        latency = round((time.monotonic()-started)*1000, 2)
        payload = ingest_payload(claims, 'webcam-'+str(uuid4()), observed, app.state.detector, detections, measurement, latency)
        response = None
        for attempt in range(2):
            await require_active_request(request, claims)
            try:
                response = await app.state.client.post(os.getenv('LARAVEL_INGEST_URL', 'http://127.0.0.1:8000/api/ai/detections'),
                    json=payload, headers={'Authorization': 'Bearer '+os.getenv('FLOOD_AI_INGEST_TOKEN', '')})
                response.raise_for_status()
                break
            except (httpx.TimeoutException, httpx.ConnectError):
                logger.warning('Laravel ingest connection failed', extra={'attempt': attempt + 1})
                if attempt == 1:
                    raise HTTPException(502, 'LARAVEL_INGEST_FAILED') from None
            except httpx.HTTPError:
                logger.warning('Laravel ingest rejected the observation')
                raise HTTPException(502, 'LARAVEL_INGEST_FAILED') from None
        await require_active_request(request, claims)
        return InferenceResponse(status=measurement[3] or 'MEASURED', water_level_cm=measurement[0],
            confidence=measurement[1], latency_ms=latency, detections=detections, laravel=response.json())
    finally:
        if release_on_exit:
            lock.release()
