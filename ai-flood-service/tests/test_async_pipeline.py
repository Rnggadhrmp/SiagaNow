import asyncio
import threading
import time
import unittest
from types import SimpleNamespace
from unittest.mock import AsyncMock, patch

import httpx
from fastapi import HTTPException
from PIL import Image
from starlette.requests import ClientDisconnect

from app import main


class FixtureRequest:
    headers = {'content-type': 'image/jpeg'}

    def __init__(self, body_gate=None, disconnect_when_read=False):
        self.connected = True
        self.body_gate = body_gate
        self.disconnect_when_read = disconnect_when_read
        self.reads = 0
        self.reading = asyncio.Event()

    async def stream(self):
        self.reads += 1
        self.reading.set()
        if self.body_gate is not None:
            await self.body_gate.wait()
        if self.disconnect_when_read:
            raise ClientDisconnect()
        yield b'synthetic-frame'

    async def is_disconnected(self):
        return not self.connected


class PipelineTests(unittest.IsolatedAsyncioTestCase):
    async def asyncSetUp(self):
        self.claims = {
            'camera_source_id': 1,
            'session_id': 'synthetic-only',
            'calibration': {},
            'minimum_confidence': 0.7,
            'exp': time.time() + 120,
        }
        self.addCleanup(patch.stopall)
        patch.object(main, 'verify_token', return_value=self.claims).start()
        patch.object(main, 'last_frame', 0).start()
        patch.object(main, 'lock', threading.Lock()).start()
        self.actual_process = main.process
        self.process = patch.object(
            main, 'process', return_value=([], (None, None, None, 'MODEL_NOT_CONFIGURED')),
        ).start()
        self.post = AsyncMock(return_value=httpx.Response(
            201, json={'status': 'accepted'}, request=httpx.Request('POST', 'http://fixture.test'),
        ))
        patch.object(main.app, 'state', SimpleNamespace(
            client=SimpleNamespace(post=self.post),
            detector=SimpleNamespace(name='fixture', version='fixture'),
        )).start()

    async def assert_rejected(self, request, status, detail):
        with self.assertRaises(HTTPException) as failure:
            await main.infer(request, 'fixture')
        self.assertEqual((failure.exception.status_code, failure.exception.detail), (status, detail))

    async def test_busy_request_never_reads_its_body(self):
        gate = asyncio.Event()
        first = FixtureRequest(body_gate=gate)
        second = FixtureRequest()
        active = asyncio.create_task(main.infer(first, 'fixture'))
        try:
            await asyncio.wait_for(first.reading.wait(), 2)
            await self.assert_rejected(second, 429, 'INFERENCE_BUSY')
            self.assertEqual(second.reads, 0)
            self.process.assert_not_called()
            self.post.assert_not_awaited()
        finally:
            gate.set()
            await active
        self.post.assert_awaited_once()

    async def test_body_timeout_and_disconnect_release_capacity(self):
        with patch.object(main, 'FRAME_BODY_TIMEOUT_SECONDS', 0):
            await self.assert_rejected(FixtureRequest(body_gate=asyncio.Event()), 408, 'FRAME_BODY_TIMEOUT')
        await self.assert_rejected(FixtureRequest(disconnect_when_read=True), 499, 'FRAME_CLIENT_DISCONNECTED')
        self.process.assert_not_called()
        self.post.assert_not_awaited()
        self.assertFalse(main.lock.locked())
        await main.infer(FixtureRequest(), 'fixture')

    async def test_disconnect_before_preprocessing_skips_model_and_upload(self):
        first = FixtureRequest()
        first.connected = False
        await self.assert_rejected(first, 499, 'FRAME_CLIENT_DISCONNECTED')
        self.process.assert_not_called()
        self.post.assert_not_awaited()

    async def test_disconnect_during_deferred_inference_invalidates_late_result(self):
        first = FixtureRequest()
        entered, release = threading.Event(), threading.Event()

        def delayed(*_):
            entered.set()
            if not release.wait(3):
                raise RuntimeError('Fixture was not released')
            return [], (None, None, None, 'MODEL_NOT_CONFIGURED')

        self.process.side_effect = delayed
        active = asyncio.create_task(main.infer(first, 'fixture'))
        try:
            self.assertTrue(await asyncio.to_thread(entered.wait, 2))
            first.connected = False
            await self.assert_rejected(FixtureRequest(), 429, 'INFERENCE_BUSY')
        finally:
            release.set()
        with self.assertRaises(HTTPException) as failure:
            await active
        self.assertEqual(failure.exception.status_code, 499)
        self.post.assert_not_awaited()

    async def test_disconnect_during_preprocessing_never_uploads(self):
        entered, release = threading.Event(), threading.Event()
        first = FixtureRequest()

        def delayed_decode(_):
            entered.set()
            if not release.wait(3):
                raise RuntimeError('Fixture preprocessing was not released')
            return Image.new('RGB', (640, 480))

        self.process.side_effect = self.actual_process
        main.app.state.detector.model = object()
        main.app.state.detector.infer = lambda _: []
        with patch.object(main, 'decode_frame', side_effect=delayed_decode):
            active = asyncio.create_task(main.infer(first, 'fixture'))
            try:
                self.assertTrue(await asyncio.to_thread(entered.wait, 2))
                first.connected = False
            finally:
                release.set()
            with self.assertRaises(HTTPException) as failure:
                await active
        self.assertEqual(failure.exception.status_code, 499)
        self.post.assert_not_awaited()

    async def test_canceled_asgi_task_keeps_slot_until_thread_exits(self):
        entered, release = threading.Event(), threading.Event()

        def delayed(*_):
            entered.set()
            if not release.wait(3):
                raise RuntimeError('Fixture was not released')
            return [], (None, None, None, 'MODEL_NOT_CONFIGURED')

        self.process.side_effect = delayed
        active = asyncio.create_task(main.infer(FixtureRequest(), 'fixture'))
        try:
            self.assertTrue(await asyncio.to_thread(entered.wait, 2))
            active.cancel()
            with self.assertRaises(asyncio.CancelledError):
                await active
            second = FixtureRequest()
            await self.assert_rejected(second, 429, 'INFERENCE_BUSY')
            self.assertEqual(second.reads, 0)
            self.post.assert_not_awaited()
        finally:
            release.set()
        async with asyncio.timeout(2):
            while main.lock.locked():
                await asyncio.sleep(0.01)
        self.post.assert_not_awaited()

    async def test_grant_expiry_before_upload_invalidates_result(self):
        def expired(*_):
            self.claims['exp'] = time.time() - 1
            return [], (None, None, None, 'MODEL_NOT_CONFIGURED')

        self.process.side_effect = expired
        await self.assert_rejected(FixtureRequest(), 401, 'INVALID_SESSION')
        self.post.assert_not_awaited()

    async def test_disconnect_during_upload_suppresses_response_and_retry(self):
        for upload_fails in (False, True):
            with self.subTest(upload_fails=upload_fails):
                first = FixtureRequest()
                entered, release = asyncio.Event(), asyncio.Event()

                async def delayed(*_, **__):
                    entered.set()
                    await release.wait()
                    if upload_fails:
                        raise httpx.ReadTimeout('Synthetic timeout')
                    return self.post.return_value

                self.post.reset_mock()
                self.post.side_effect = delayed
                main.last_frame = 0
                active = asyncio.create_task(main.infer(first, 'fixture'))
                try:
                    await asyncio.wait_for(entered.wait(), 2)
                    first.connected = False
                finally:
                    release.set()
                with self.assertRaises(HTTPException) as failure:
                    await active
                self.assertEqual(failure.exception.status_code, 499)
                self.post.assert_awaited_once()
