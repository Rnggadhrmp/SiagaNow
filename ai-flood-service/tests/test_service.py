import base64
import hashlib
import hmac
import io
import json
import os
import time
import unittest
from unittest.mock import patch, MagicMock

import httpx
from fastapi.testclient import TestClient
from PIL import Image
from app import main
from app.detector import Detector


class ServiceTests(unittest.TestCase):
    def setUp(self):
        self.env = patch.dict(os.environ, {'FLOOD_AI_INGEST_TOKEN': 'i'*32, 'FLOOD_AI_WEBCAM_SIGNING_KEY': 'x'*32, 'YOLO_MODEL_PATH': 'models/missing-test-only.pt'})
        self.env.start()
        self.addCleanup(self.env.stop)
        self.cal = dict(id='test', top_y=100, bottom_y=300, min_cm=0, max_cm=20, gauge_x=320, width=640, height=480)
        self.claims = dict(session_id='test', camera_source_id=1, exp=time.time()+120, calibration=self.cal, minimum_confidence=.7)
        self.client = TestClient(main.app)
        self.client.__enter__()
        self.addCleanup(self.client.__exit__, None, None, None)
        main.last_frame = 0
        self.sent = []
        async def transport(request):
            self.sent.append(json.loads(request.content))
            return httpx.Response(201, json={'status': 'accepted', 'risk_status': 'unknown'})
        self.original = main.app.state.client
        main.app.state.client = httpx.AsyncClient(transport=httpx.MockTransport(transport))

    def token(self, signing_key=b'x'*32):
        encoded = base64.urlsafe_b64encode(json.dumps(self.claims).encode()).decode().rstrip('=')
        return 'Bearer '+encoded+'.'+hmac.new(signing_key, encoded.encode(), hashlib.sha256).hexdigest()

    def test_signing_scope_does_not_accept_ingest_or_report_credentials(self):
        for unrelated in (b'i'*32, b'r'*32):
            with self.subTest(unrelated=unrelated[:1]):
                response = self.client.post('/infer', content=b'bad', headers={'Authorization': self.token(unrelated)})
                self.assertEqual(response.status_code, 401)
        self.assertEqual(self.sent, [])

    def test_signing_rotation_and_missing_or_shared_configuration(self):
        with patch.dict(os.environ, {'FLOOD_AI_WEBCAM_SIGNING_KEY': 'n'*32}):
            self.assertEqual(self.post().status_code, 401)
            self.assertEqual(main.verify_token(self.token(b'n'*32))['session_id'], 'test')
        with patch.dict(os.environ, {'FLOOD_AI_INGEST_TOKEN': 'new-ingest-token'*4}):
            self.assertEqual(main.verify_token(self.token())['session_id'], 'test')
        for invalid in ('', 'i'*32):
            with patch.dict(os.environ, {'FLOOD_AI_WEBCAM_SIGNING_KEY': invalid}):
                self.assertEqual(self.post().status_code, 503)

    def post(self, raw=None):
        if raw is None:
            buffer = io.BytesIO()
            Image.new('RGB', (640, 480)).save(buffer, format='JPEG')
            raw = buffer.getvalue()
        return self.client.post('/infer', content=raw, headers={'Authorization': self.token(), 'Content-Type': 'image/jpeg'})

    def test_missing_model_reports_unknown_and_posts_to_existing_ingest(self):
        health = self.client.get('/health').json()
        self.assertEqual(health['status'], 'MODEL_NOT_CONFIGURED')
        self.assertFalse(health['ready'])
        self.assertEqual(health['frame_size'], [640, 480])
        response = self.post()
        self.assertEqual(response.status_code, 200)
        self.assertEqual(response.json()['status'], 'MODEL_NOT_CONFIGURED')
        self.assertIsNone(self.sent[0]['water_level_cm'])
        self.assertEqual(self.sent[0]['risk_status'], 'unknown')
        self.assertTrue(self.sent[0]['is_simulation'])

    def test_invalid_image_posts_unknown_without_inference(self):
        self.assertEqual(self.post(b'invalid').json()['status'], 'INVALID_FRAME')
        self.assertIsNone(self.sent[0]['water_level_cm'])

    def test_inference_contract_with_test_double_not_real_weights(self):
        detector = main.app.state.detector
        detector.model = object()
        detector.version = 'fixture-only'
        with patch.object(detector, 'infer', return_value=[
            dict(class_name='water_surface', confidence=.9, bbox=[200, 195, 400, 205]),
            dict(class_name='staff_gauge', confidence=.85, bbox=[310, 100, 330, 300])]):
            response = self.post()
        self.assertEqual(response.json()['water_level_cm'], 10)
        self.assertEqual(response.json()['confidence'], .85)
        self.assertEqual(self.sent[0]['detection_metadata']['calibration_id'], 'test')

    def test_bad_or_expired_token_cannot_ingest(self):
        self.assertEqual(self.client.post('/infer', content=b'bad').status_code, 401)
        self.claims['exp'] = time.time()-1
        self.assertEqual(self.post().status_code, 401)
        self.assertEqual(self.sent, [])

    def test_invalid_grant_contract_cannot_ingest(self):
        for field, value in [('camera_source_id', True), ('minimum_confidence', True),
                             ('minimum_confidence', False), ('minimum_confidence', 2)]:
            old = self.claims[field]
            self.claims[field] = value
            self.assertEqual(self.post().status_code, 401)
            self.claims[field] = old
        self.claims['minimum_confidence'] = .7
        self.claims['calibration'] = 'not-an-object'
        self.assertEqual(self.post().status_code, 401)
        self.assertEqual(self.sent, [])

    def test_invalid_tolerance_is_rejected_before_processing_or_ingest(self):
        detector = main.app.state.detector
        detector.model = object()
        for tolerance in (None, True, '', '-1.1', 'NaN', 'Infinity', [], {}):
            with self.subTest(tolerance=tolerance):
                self.cal['gauge_tolerance_px'] = tolerance
                with patch.object(detector, 'infer') as predict:
                    receipt = self.post()
                self.assertEqual(receipt.status_code, 422)
                self.assertEqual(receipt.json(), {'detail': 'CALIBRATION_NOT_CONFIGURED'})
                predict.assert_not_called()
        self.assertEqual(self.sent, [])

    def test_rate_limit_and_size_limit(self):
        self.assertEqual(self.post().status_code, 200)
        self.assertEqual(self.post().status_code, 429)
        self.assertEqual(self.post(b'x'*500001).status_code, 413)

    def test_backend_failure_is_not_reported_as_accepted(self):
        async def failed(request):
            return httpx.Response(422)
        main.app.state.client = httpx.AsyncClient(transport=httpx.MockTransport(failed))
        self.assertEqual(self.post().status_code, 502)

    def test_timeout_retry_reuses_the_same_idempotency_reference(self):
        requests = []
        async def flaky(request):
            requests.append(json.loads(request.content))
            if len(requests) == 1:
                raise httpx.ReadTimeout('fixture timeout', request=request)
            return httpx.Response(201, json={'status': 'accepted', 'risk_status': 'unknown'})
        main.app.state.client = httpx.AsyncClient(transport=httpx.MockTransport(flaky))
        self.assertEqual(self.post().status_code, 200)
        self.assertEqual(len(requests), 2)
        self.assertEqual(requests[0]['external_reference'], requests[1]['external_reference'])

    def test_model_is_loaded_once_and_unrelated_classes_are_rejected(self):
        fake = MagicMock()
        fake.YOLO.return_value.names = {0: 'water_surface', 1: 'staff_gauge'}
        with patch.dict('sys.modules', {'ultralytics': fake}), patch('pathlib.Path.is_file', return_value=True), patch.dict(os.environ, {'YOLO_MODEL_VERSION': 'fixture'}):
            detector = Detector()
            self.assertEqual(detector.status, 'READY')
            fake.YOLO.assert_called_once()
            fake.YOLO.return_value.names = {0: 'person'}
            self.assertEqual(Detector().status, 'MODEL_CLASSES_OR_VERSION_INVALID')

    def test_detector_normalizes_boxes_to_frame_contract(self):
        self.assertEqual(Detector.normalized_box([-5, 10, 650, 490], 640, 480), [0, 10, 640, 480])
        self.assertIsNone(Detector.normalized_box([10, 10, 10, 20], 640, 480))
        self.assertIsNone(Detector.normalized_box([0, 0, float('nan'), 20], 640, 480))
