"""Persistenza privata e rivalidazione del consenso durante la scansione."""
import os
import pytest
from agent.devices.history import History
from agent.middleware.diagnostics import MiddlewareError
from agent.middleware import probe
from test_middleware_registry import setup_registry, elf
from agent.middleware.inspection import fingerprint
from test_devices_model import scan


@pytest.mark.parametrize('bad', ['symlink', 'fifo', 'schema', 'permissions'])
def test_history_rejects_unsafe_storage(tmp_path, bad):
    if os.name == 'nt' and bad in ('fifo', 'permissions', 'symlink'):
        pytest.skip('Verifica filesystem POSIX')
    profile = tmp_path / 'profile'
    profile.mkdir(mode=0o700)
    target = profile / 'device-history.json'
    if bad == 'fifo': os.mkfifo(target, 0o600)
    if bad == 'symlink':
        other = tmp_path / 'other.json'; other.write_text('{}'); target.symlink_to(other)
    if bad in ('schema', 'permissions'):
        target.write_text('{}'); target.chmod(0o600 if bad == 'schema' else 0o644)
    with pytest.raises(MiddlewareError): History(profile).load()


def test_scan_requires_enabled_approved_unchanged_module(setup_registry, monkeypatch):
    registry, roots = setup_registry
    item = registry.add(elf(roots / 'native.so'))
    calls = []
    monkeypatch.setattr(probe, 'inventory', lambda *args, **kwargs: calls.append(args) or scan())
    assert registry.scan_slots(item['id'])['code'] == 'UNAUTHORIZED'
    assert not calls
    registry.authorize(item['id'], fingerprint(item['path'])['sha256'])
    assert registry.scan_slots(item['id'])['ok']
    registry.update(item['id'], enabled=False)
    assert registry.scan_slots(item['id'])['code'] == 'DISABLED'
    assert len(calls) == 1
    registry.update(item['id'], enabled=True)
    def revoked(*args, **kwargs):
        registry.revoke(item['id'])
        return scan()
    monkeypatch.setattr(probe, 'inventory', revoked)
    assert registry.scan_slots(item['id'])['code'] == 'UNAUTHORIZED'
