"""Concorrenza e cancellazione reali nel worker; provider/dispositivi simulati."""
import asyncio
import threading
import time

from agent.device_worker import DeviceWorker
from agent.devices.history import History
from agent.devices.monitor import Monitor
from agent.devices.diagnostics import diagnostic
from agent.middleware.diagnostics import diagnostic as mw_diagnostic
from test_devices_model import entry, scan, readers


class Backend:
    def __init__(self):
        self.entries = [entry()]
        self.result = scan()
        self.calls = 0
        self.pcsc_calls = 0
        self.block = None
        self.started = threading.Event()
        self.plan_failure = False
    def plan(self):
        if self.plan_failure: raise RuntimeError('private config path')
        return self.entries
    def scan(self, entry, timeout):
        self.calls += 1
        self.started.set()
        if self.block: self.block.wait(3)
        return self.result
    def readers(self, timeout):
        self.pcsc_calls += 1
        return readers()


def make(tmp_path, **kwargs):
    worker = DeviceWorker()
    backend = Backend()
    monitor = Monitor(worker, backend=backend, history=History(tmp_path / 'profile'), **kwargs)
    return worker, backend, monitor


async def close(worker, monitor):
    await monitor.stop()
    await asyncio.to_thread(worker.close)


async def refresh(monitor):
    # Avanza solo il throttle del test, non il backoff dei provider.
    monitor._last_attempt = -float('inf')
    await monitor.update_wait()


def test_no_middleware_no_reader_is_normal(tmp_path):
    async def scenario():
        worker, backend, monitor = make(tmp_path)
        backend.entries = []
        backend.readers = lambda timeout: readers(present=False)
        try:
            await refresh(monitor)
            assert monitor.last_reason == 'NO_MIDDLEWARE'
            assert monitor.snapshot()['devices'] == []
            assert monitor.diagnostics['pcsc']['code'] == 'NO_READERS'
        finally: await close(worker, monitor)
    asyncio.run(scenario())


def test_busy_signing_never_enqueues_monitor_and_http_remains_responsive(tmp_path, monkeypatch):
    from agent import main
    from asgi_helpers import call, sign
    started, release = threading.Event(), threading.Event()
    backend = Backend()
    def prolonged_sign(*args):
        started.set()
        release.wait(3)
        return b'%PDF-simulated'
    monkeypatch.setattr(main, 'sign_pdf', prolonged_sign)
    monkeypatch.setattr(main, 'inspect_token', lambda: {'present': False, 'tokens': []})
    monkeypatch.setattr(main, 'Monitor', lambda worker, **kwargs: Monitor(worker, backend=backend,
                       history=History(tmp_path / 'profile'), interval=1))
    async def scenario():
        app = main.create_app()
        async with app.router.lifespan_context(app):
            operation = asyncio.create_task(sign(app))
            try:
                assert await asyncio.to_thread(started.wait, 1)
                monitor = app.state.monitor
                for _ in range(100):
                    assert monitor.request_refresh()['reason'] == 'BUSY'
                assert len(app.state.devices._jobs) == 1 and backend.calls == 0
                assert (await asyncio.wait_for(call(app), .5)).status == 200
            finally: release.set()
            assert (await operation).status == 200
    asyncio.run(scenario())


def test_refresh_coalesces_throttles_and_stop_keeps_native_lock(tmp_path):
    async def scenario():
        worker, backend, monitor = make(tmp_path, pcsc=False)
        backend.block = threading.Event()
        try:
            assert monitor.request_refresh()['accepted']
            assert await asyncio.to_thread(backend.started.wait, 1)
            for _ in range(100):
                assert monitor.request_refresh()['reason'] == 'COALESCED'
            assert len(worker._jobs) == 1 and backend.calls == 1
            await monitor.stop()
            assert worker.busy  # cancellation does not release native resource early
            assert monitor.request_refresh()['reason'] == 'STOPPED'
        finally:
            backend.block.set()
            await close(worker, monitor)
        assert not worker.busy
    asyncio.run(scenario())


def test_error_backoff_recovery_and_whole_plan_failure(tmp_path):
    async def scenario():
        worker, backend, monitor = make(tmp_path)
        try:
            await refresh(monitor)
            backend.result = mw_diagnostic('INIT_TIMEOUT')
            await refresh(monitor)
            assert monitor.snapshot()['devices'][0]['present'] is None
            attempts = backend.calls
            await refresh(monitor)
            assert backend.calls == attempts
            assert monitor.diagnostics['middlewares']['m1']['code'] == 'BACKOFF'
            monitor._retry.clear()
            backend.result = scan()
            await refresh(monitor)
            assert monitor.snapshot()['devices'][0]['present'] is True
            backend.plan_failure = True
            await refresh(monitor)
            assert monitor.state == 'DEGRADED'
            assert monitor.snapshot()['devices'][0]['present'] is None
            assert 'private config path' not in str(monitor.snapshot())
        finally: await close(worker, monitor)
    asyncio.run(scenario())


def test_busy_pcsc_reader_does_not_probe_physical_provider(tmp_path):
    async def scenario():
        worker, backend, monitor = make(tmp_path)
        backend.readers = lambda timeout: readers(busy=True)
        try:
            await refresh(monitor)
            assert backend.calls == 0
            assert monitor.diagnostics['middlewares']['m1']['code'] == 'BUSY'
        finally: await close(worker, monitor)
    asyncio.run(scenario())


def test_periodic_hotplug_and_clean_shutdown(tmp_path):
    async def scenario():
        worker, backend, monitor = make(tmp_path, interval=1)
        try:
            monitor.start()
            deadline = time.monotonic() + 3
            while monitor.generation < 1 and time.monotonic() < deadline:
                await asyncio.sleep(.05)
            assert monitor.generation >= 1
            backend.result = scan(present=False)
            deadline = time.monotonic() + 3
            while monitor.generation < 2 and time.monotonic() < deadline:
                await asyncio.sleep(.05)
            assert monitor.snapshot()['devices'][0]['present'] is False
        finally: await close(worker, monitor)
        count = backend.calls
        await asyncio.sleep(.05)
        assert monitor.state == 'STOPPED' and backend.calls == count and monitor._loop.done()
    asyncio.run(scenario())


def test_disabled_monitor_manual_refresh_and_throttle(tmp_path):
    async def scenario():
        worker, backend, monitor = make(tmp_path, enabled=False, pcsc=False)
        try:
            monitor.start()
            assert monitor._loop is None
            await monitor.update_wait()
            assert monitor.generation == 1
            assert monitor.request_refresh()['reason'] == 'THROTTLED'
        finally: await close(worker, monitor)
    asyncio.run(scenario())


def test_removal_during_signing_is_observed_only_after_native_cleanup(tmp_path, monkeypatch):
    from agent import main
    from asgi_helpers import sign
    from pkcs11 import DeviceRemoved
    started, release = threading.Event(), threading.Event()
    backend = Backend()
    def removed_sign(*args):
        started.set()
        release.wait(3)
        raise DeviceRemoved('private driver data')
    monkeypatch.setattr(main, 'sign_pdf', removed_sign)
    monkeypatch.setattr(main, 'Monitor', lambda worker, **kwargs: Monitor(worker, backend=backend,
                       history=History(tmp_path / 'profile'), enabled=False))
    async def scenario():
        app = main.create_app()
        async with app.router.lifespan_context(app):
            monitor = app.state.monitor
            await refresh(monitor)
            operation = asyncio.create_task(sign(app))
            try:
                assert await asyncio.to_thread(started.wait, 1)
                backend.result = scan(present=False)  # mock physical removal
                before = backend.calls
                assert monitor.request_refresh()['reason'] == 'BUSY'
                assert backend.calls == before and monitor.snapshot()['devices'][0]['present'] is True
            finally: release.set()
            response = await operation
            assert response.status == 400 and b'private driver data' not in response.body
            await refresh(monitor)
            assert monitor.snapshot()['devices'][0]['present'] is False
    asyncio.run(scenario())


def test_multiple_providers_fail_independently(tmp_path):
    async def scenario():
        worker, backend, monitor = make(tmp_path)
        backend.entries = [entry(), entry('m2')]
        backend.scan = lambda item, timeout: mw_diagnostic('INIT_TIMEOUT') if item['id'] == 'm1' else scan()
        try:
            await refresh(monitor)
            assert monitor.diagnostics['middlewares']['m1']['code'] == 'INIT_TIMEOUT'
            assert monitor.diagnostics['middlewares']['m2']['ok']
            assert monitor.snapshot()['devices'][0]['middleware_id'] == 'm2'
        finally: await close(worker, monitor)
    asyncio.run(scenario())
