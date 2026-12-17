"""Regressioni delle anomalie 3B: provider simulati, registro/worker reali."""
import asyncio
import pytest
from agent.middleware.diagnostics import diagnostic as mw
from agent.devices.diagnostics import diagnostic
from agent.devices.model import classify
from test_devices_model import entry, readers, T1, T2, T3
from test_devices_monitor import make, close, refresh


@pytest.mark.parametrize('excluded', ['unauthorized', 'disabled'])
def test_excluded_providers_do_not_degrade_operational_opensc(tmp_path, excluded):
    async def scenario():
        worker, backend, monitor = make(tmp_path)
        extra = entry('software')
        extra.update(authorized=False, approval=None, diagnostic=mw('UNAUTHORIZED'))
        if excluded == 'disabled': extra['enabled'] = False
        backend.entries.append(extra)
        original = backend.scan
        calls = []
        backend.scan = lambda item, timeout: calls.append(item['id']) or original(item, timeout)
        try:
            await refresh(monitor)
            assert calls == ['m1']
            assert monitor.state == 'IDLE' and monitor.last_reason == 'OK'
            assert monitor.providers[excluded] == 1 and monitor.providers['operational'] == 1
            row = next(e for e in monitor.snapshot()['middlewares'] if e['id'] == 'software')
            assert row['state'] == excluded.upper() and not row['authorized']
        finally: await close(worker, monitor)
    asyncio.run(scenario())


def test_all_providers_unauthorized_report_inactive_not_fault(tmp_path):
    async def scenario():
        worker, backend, monitor = make(tmp_path)
        backend.entries[0].update(authorized=False, approval=None, diagnostic=mw('UNAUTHORIZED'))
        try:
            await refresh(monitor)
            assert backend.calls == 0
            assert monitor.state == 'IDLE' and monitor.last_reason == 'NO_AUTHORIZED_MIDDLEWARE'
        finally: await close(worker, monitor)
    asyncio.run(scenario())


@pytest.mark.parametrize('failure', ['INIT_ERROR', 'INIT_TIMEOUT', 'CHANGED'])
def test_approved_provider_fault_degrades_with_specific_reason(tmp_path, failure):
    async def scenario():
        worker, backend, monitor = make(tmp_path)
        if failure == 'CHANGED':
            backend.entries[0].update(approval={'sha256': 'approved'}, authorized=False, diagnostic=mw('CHANGED'))
        else: backend.result = mw(failure)
        try:
            await refresh(monitor)
            assert monitor.state == 'DEGRADED' and monitor.last_reason == failure
            assert monitor.providers['failed'] == 1
        finally: await close(worker, monitor)
    asyncio.run(scenario())


def test_busy_is_deferred_and_optional_pcsc_fault_is_explicit(tmp_path):
    async def scenario():
        worker, backend, monitor = make(tmp_path)
        try:
            backend.readers = lambda timeout: readers(busy=True)
            await refresh(monitor)
            assert monitor.state == 'DEFERRED' and monitor.last_reason == 'BUSY'
            backend.readers = lambda timeout: diagnostic('PCSC_SERVICE_UNAVAILABLE')
            await refresh(monitor)
            assert monitor.state == 'DEGRADED' and monitor.last_reason == 'PCSC_SERVICE_UNAVAILABLE'
        finally: await close(worker, monitor)
    asyncio.run(scenario())


def test_reader_available_means_current_operability(model):
    model.apply_readers(readers(card=False), T1)
    before = model.snapshot()['readers'][0]
    model.apply_readers(readers(present=False), T2)
    removed = model.snapshot()['readers'][0]
    assert removed['present'] is False and removed['available'] is False and not removed['stale']
    model.apply_readers(readers(card=False), T3)
    after = model.snapshot()['readers'][0]
    assert after['available'] is True and after['id'] == before['id'] and after['first_seen'] == T1


@pytest.mark.parametrize('description', ['Implementation of PKCS11', 'Implementation of PKCS11+FIPS'])
def test_softhsm_is_software_even_with_matching_pcsc_reader(description):
    category, evidence = classify({'vendor': 'SoftHSM', 'description': description}, {'available': True, 'card_present': True})
    assert category == 'SOFTWARE_TOKEN' and evidence == ['SOFTHSM_MODULE']


# Fixture importata intenzionalmente: stessa infrastruttura delle prove Fase 3A.
from test_devices_model import model
