"""Concorrenza/cancellazione simulate; pyHanko reale con token sostituito."""

import asyncio
from concurrent.futures import CancelledError as FutureCancelled
from contextlib import contextmanager
from datetime import datetime, timedelta, timezone
from io import BytesIO
import threading
from types import SimpleNamespace

import pytest
from pypdf import PdfReader

from agent import main
from agent.device_worker import DeviceWorker, DeviceBusy, DeviceClosed
from asgi_helpers import call, headers, sign


async def event_set(event):
    assert await asyncio.to_thread(event.wait, 3), 'Timeout sincronizzazione test'


def test_worker_bounds_queue_and_skips_cancelled_jobs():
    worker = DeviceWorker(max_jobs=2)
    started, release = threading.Event(), threading.Event()
    called = []

    def first():
        started.set()
        assert release.wait(5)
        called.append('first')
        return 1
    try:
        running = worker.submit(first)
        assert started.wait(3)
        queued = worker.submit(lambda: called.append('cancelled'))
        assert queued.cancel()
        with pytest.raises(DeviceBusy):
            worker.submit(lambda: None)
        release.set()
        assert running.result(timeout=3) == 1
        with pytest.raises(FutureCancelled):
            queued.result()
    finally:
        release.set()
        worker.close()
    assert called == ['first']
    with pytest.raises(DeviceClosed):
        worker.submit(lambda: None)


def test_worker_shutdown_waits_for_active_session_and_cancels_queue():
    worker = DeviceWorker()
    entered, release, closed = threading.Event(), threading.Event(), threading.Event()
    called = []

    def operation():
        entered.set()
        try:
            assert release.wait(5)
        finally:
            closed.set()
    active = worker.submit(operation)
    assert entered.wait(3)
    queued = worker.submit(lambda: called.append('queued'))
    cancelled = threading.Event()
    queued.add_done_callback(lambda future: cancelled.set())
    closing = threading.Thread(target=worker.close)
    closing.start()
    try:
        assert cancelled.wait(3)
        assert not closed.is_set()
        assert closing.is_alive()
    finally:
        release.set()
        closing.join(timeout=3)
    assert not closing.is_alive()
    assert active.done() and closed.is_set()
    assert queued.cancelled() and called == []


def test_signing_is_off_loop_serial_and_http_remains_responsive(monkeypatch):
    entered, release = threading.Event(), threading.Event()
    order, threads = [], set()
    active = 0

    def fake_sign(data, pin, box, page):
        nonlocal active
        # Riproduce il wrapper sincrono di pyHanko: deve poter creare un loop.
        asyncio.run(asyncio.sleep(0))
        assert active == 0
        active += 1
        threads.add(threading.get_ident())
        order.append('enter')
        entered.set()
        try:
            assert release.wait(5)
            return data
        finally:
            active -= 1
            order.append('exit')
    monkeypatch.setattr(main, 'sign_pdf', fake_sign)
    monkeypatch.setattr(main, 'inspect_token', lambda: {'present': False, 'tokens': []})

    async def scenario():
        app = main.create_app()
        async with app.router.lifespan_context(app):
            tasks = [asyncio.create_task(sign(app)) for _ in range(3)]
            try:
                await event_set(entered)
                state = await asyncio.wait_for(call(app), timeout=1)
                assert state.status == 200 and state.json()['token']['busy'] is True
                assert not release.is_set()
                assert order == ['enter']
                release.set()
                replies = await asyncio.gather(*tasks)
                assert [reply.status for reply in replies] == [200, 200, 200]
            finally:
                release.set()
                await asyncio.gather(*tasks, return_exceptions=True)
    asyncio.run(scenario())
    assert order == ['enter', 'exit'] * 3
    assert len(threads) == 1


def test_signing_and_certificate_reading_share_the_same_worker(monkeypatch):
    entered, release = threading.Event(), threading.Event()
    order, threads = [], set()

    def fake_sign(data, pin, box, page):
        threads.add(threading.get_ident())
        order.append('sign-enter')
        entered.set()
        assert release.wait(5)
        order.append('sign-exit')
        return data

    def fake_certs(pin):
        threads.add(threading.get_ident())
        order.append('certificates')
        return []
    monkeypatch.setattr(main, 'sign_pdf', fake_sign)
    monkeypatch.setattr(main, 'certificates', fake_certs)

    async def scenario():
        app = main.create_app()
        async with app.router.lifespan_context(app):
            task = asyncio.create_task(sign(app))
            certs = None
            try:
                await event_set(entered)
                certs = asyncio.create_task(call(app, '/api/certificates', method='POST',
                    headers=headers((b'content-type', b'application/json'), authenticated=True),
                    body=b'{"pin":"synthetic-test-pin"}'))
                state = await call(app)
                assert state.json()['token']['busy'] is True
                assert order == ['sign-enter']
                release.set()
                assert (await task).status == 200
                assert (await certs).status == 200
            finally:
                release.set()
                await asyncio.gather(*([task, certs] if certs else [task]), return_exceptions=True)
    asyncio.run(scenario())
    assert order == ['sign-enter', 'sign-exit', 'certificates']
    assert len(threads) == 1


@pytest.mark.parametrize('cancellation', ['task', 'disconnect'])
def test_cancelled_active_request_keeps_device_until_session_closes(monkeypatch, cancellation):
    entered, operation_release, closing, close_release = [threading.Event() for _ in range(4)]
    order = []
    calls = 0

    @contextmanager
    def session():
        order.append('open')
        try:
            yield
        finally:
            closing.set()
            assert close_release.wait(5)
            order.append('close')

    def fake_sign(data, pin, box, page):
        nonlocal calls
        calls += 1
        with session():
            if calls == 1:
                entered.set()
                assert operation_release.wait(5)
            return data
    monkeypatch.setattr(main, 'sign_pdf', fake_sign)

    async def scenario():
        app = main.create_app()
        disconnected = asyncio.Event()
        async with app.router.lifespan_context(app):
            first = asyncio.create_task(sign(app, disconnect=disconnected))
            second = None
            try:
                await event_set(entered)
                if cancellation == 'task':
                    first.cancel()
                    with pytest.raises(asyncio.CancelledError):
                        await first
                else:
                    disconnected.set()
                    assert (await first).status == 499
                second = asyncio.create_task(sign(app))
                assert (await asyncio.wait_for(call(app), 1)).json()['token']['busy'] is True
                assert calls == 1
                operation_release.set()
                await event_set(closing)
                assert calls == 1 and order == ['open']
                close_release.set()
                assert (await asyncio.wait_for(second, 3)).status == 200
            finally:
                operation_release.set()
                close_release.set()
                await asyncio.gather(*([first, second] if second else [first]), return_exceptions=True)
    asyncio.run(scenario())
    assert order == ['open', 'close', 'open', 'close']


def test_disconnected_queued_request_never_opens_device(monkeypatch):
    entered, release = threading.Event(), threading.Event()
    calls = []

    def fake_sign(data, pin, box, page):
        calls.append(pin)
        entered.set()
        assert release.wait(5)
        return data
    monkeypatch.setattr(main, 'sign_pdf', fake_sign)

    async def scenario():
        app = main.create_app()
        disconnected = asyncio.Event()
        async with app.router.lifespan_context(app):
            first = asyncio.create_task(sign(app, pin='first-test'))
            second = None
            try:
                await event_set(entered)
                # Identifica la sottomissione della seconda richiesta, senza sleep.
                original = app.state.devices.submit
                submitted = asyncio.Event()
                def submit(*args, **kwargs):
                    future = original(*args, **kwargs)
                    submitted.set()
                    return future
                monkeypatch.setattr(app.state.devices, 'submit', submit)
                second = asyncio.create_task(sign(app, pin='cancelled-test', disconnect=disconnected))
                await asyncio.wait_for(submitted.wait(), 2)
                disconnected.set()
                assert (await second).status == 499
                release.set()
                assert (await first).status == 200
                assert (await sign(app, pin='last-test')).status == 200
            finally:
                release.set()
                await asyncio.gather(*([first, second] if second else [first]), return_exceptions=True)
    asyncio.run(scenario())
    assert calls == ['first-test', 'last-test']


def test_full_queue_returns_429_without_opening_device(monkeypatch):
    entered, release = threading.Event(), threading.Event()
    calls = 0

    def fake_sign(data, pin, box, page):
        nonlocal calls
        calls += 1
        entered.set()
        assert release.wait(5)
        return data
    monkeypatch.setattr(main, 'sign_pdf', fake_sign)
    monkeypatch.setattr(main, 'MAX_DEVICE_JOBS', 1)

    async def scenario():
        app = main.create_app()
        async with app.router.lifespan_context(app):
            task = asyncio.create_task(sign(app))
            try:
                await event_set(entered)
                result = await sign(app)
                assert result.status == 429
                assert result.headers['retry-after'] == '1'
                assert calls == 1
            finally:
                release.set()
                await task
    asyncio.run(scenario())


def software_signer():
    """Chiave/certificato sintetici in RAM, nessuna chiave di dispositivo."""
    from asn1crypto import keys, x509 as asn1_x509
    from cryptography import x509
    from cryptography.hazmat.primitives import hashes, serialization
    from cryptography.hazmat.primitives.asymmetric import rsa
    from cryptography.x509.oid import NameOID
    from pyhanko.sign import signers
    from pyhanko_certvalidator.registry import SimpleCertificateStore

    key = rsa.generate_private_key(public_exponent=65537, key_size=2048)
    subject = x509.Name([x509.NameAttribute(NameOID.COMMON_NAME, 'FirmaAgent synthetic test')])
    now = datetime.now(timezone.utc)
    cert = (x509.CertificateBuilder().subject_name(subject).issuer_name(subject)
            .public_key(key.public_key()).serial_number(1)
            .not_valid_before(now - timedelta(days=1)).not_valid_after(now + timedelta(days=1))
            .add_extension(x509.KeyUsage(True, True, False, False, False, False, False, False, False), critical=True)
            .sign(key, hashes.SHA256()))
    return signers.SimpleSigner(
        signing_cert=asn1_x509.Certificate.load(cert.public_bytes(serialization.Encoding.DER)),
        signing_key=keys.PrivateKeyInfo.load(key.private_bytes(serialization.Encoding.DER,
            serialization.PrivateFormat.PKCS8, serialization.NoEncryption())),
        cert_registry=SimpleCertificateStore())


@pytest.mark.parametrize('fail', [False, True])
def test_existing_pyhanko_path_and_session_cleanup(monkeypatch, fail, caplog):
    import pkcs11
    import pyhanko.sign.pkcs11 as pyhanko_pkcs11
    from pyhanko.sign import signers
    from agent import config

    session_events = []
    @contextmanager
    def opened(**kwargs):
        session_events.append('open')
        try:
            yield object()
        finally:
            session_events.append('close')
    token = SimpleNamespace(open=opened)
    monkeypatch.setattr(config, 'MODULE', 'synthetic-module')
    monkeypatch.setattr(pkcs11, 'lib', lambda module: SimpleNamespace(get_tokens=lambda: iter([token])))
    from agent.middleware import runtime
    monkeypatch.setattr(runtime, 'load_library', lambda legacy=None: SimpleNamespace(get_tokens=lambda: iter([token])))
    signer = software_signer()
    def signer_factory(**kwargs):
        return signer
    monkeypatch.setattr(pyhanko_pkcs11, 'PKCS11Signer', signer_factory)
    if fail:
        def failure(*args, **kwargs):
            raise RuntimeError('sensitive-test-pin /private/middleware/path')
        monkeypatch.setattr(signers.PdfSigner, 'sign_pdf', failure)

    async def scenario():
        app = main.create_app()
        async with app.router.lifespan_context(app):
            response = await sign(app)
            if fail:
                assert response.status == 400
                assert b'sensitive' not in response.body and b'private' not in response.body
                assert (await sign(app)).status == 400  # Il worker resta utilizzabile.
            else:
                assert response.status == 200
                assert response.headers['content-type'] == 'application/pdf'
                assert response.headers['cache-control'] == 'no-store'
                reader = PdfReader(BytesIO(response.body))
                signature = reader.get_fields()['FirmaAgentSig']['/V'].get_object()
                assert '/ByteRange' in signature and len(signature['/Contents']) > 0
    asyncio.run(scenario())
    assert session_events == ['open', 'close'] * (2 if fail else 1)
    assert 'sensitive-test-pin' not in caplog.text
