"""Caricamento operativo simulato: approvazione, prova preventiva e revoca."""
from types import SimpleNamespace

import pytest

from agent.middleware import registry as registry_module, runtime, probe
from agent.middleware.diagnostics import MiddlewareError, diagnostic
from agent.middleware.inspection import fingerprint
from agent.middleware.registry import Registry
from test_middleware_registry import elf


@pytest.fixture
def runtime_setup(tmp_path, monkeypatch):
    import pkcs11
    monkeypatch.setenv('FIRMAAGENT_CONFIG_DIR', str(tmp_path / 'profile'))
    monkeypatch.setattr(registry_module, 'trusted_path', lambda *a, **k: None)
    monkeypatch.setattr(runtime, '_loaded', None)
    monkeypatch.setattr(probe, 'verify', lambda *a, **k: diagnostic('NO_DEVICES', token_slots=0))
    library = SimpleNamespace(get_slots=lambda **kwargs: [])
    calls = []
    monkeypatch.setattr(pkcs11, 'lib', lambda path: calls.append(path) or library)
    return tmp_path, library, calls


def test_manual_config_works_without_legacy_env(runtime_setup):
    tmp_path, library, calls = runtime_setup
    registry = Registry()
    entry = registry.add(elf(tmp_path / 'manual.so'))
    registry.authorize(entry['id'], fingerprint(entry['path'])['sha256'])
    assert runtime.load_library() is library
    assert runtime.load_library() is library
    assert calls == [entry['path']]
    registry.revoke(entry['id'])
    with pytest.raises(MiddlewareError):
        runtime.load_library()
    assert len(calls) == 1


def test_legacy_first_import_and_replacement_protection(runtime_setup):
    tmp_path, library, calls = runtime_setup
    path = elf(tmp_path / 'legacy.so')
    assert runtime.load_library(str(path)) is library
    entry = Registry().entries()[0]
    assert entry['approval'] is not None
    path.write_bytes(path.read_bytes() + b'new')
    with pytest.raises(MiddlewareError) as error:
        runtime.load_library(str(path))
    assert error.value.code == 'CHANGED' and len(calls) == 1


def test_failed_probe_prevents_parent_load(runtime_setup, monkeypatch):
    tmp_path, library, calls = runtime_setup
    monkeypatch.setattr(probe, 'verify', lambda *a, **k: diagnostic('PROBE_CRASH'))
    with pytest.raises(MiddlewareError) as error:
        runtime.load_library(str(elf(tmp_path / 'crash.so')))
    assert error.value.code == 'PROBE_CRASH' and calls == []


def test_different_library_requires_restart(runtime_setup):
    tmp_path, library, calls = runtime_setup
    registry = Registry()
    first = registry.add(elf(tmp_path / 'one.so'), priority=1)
    second = registry.add(elf(tmp_path / 'two.so'), priority=2)
    for entry in (first, second):
        registry.authorize(entry['id'], fingerprint(entry['path'])['sha256'])
    assert runtime.load_library() is library
    registry.update(first['id'], enabled=False)
    with pytest.raises(MiddlewareError) as error:
        runtime.load_library()
    assert error.value.code == 'RESTART_REQUIRED' and calls == [first['path']]


def test_change_between_probe_and_load_is_detected(runtime_setup, monkeypatch):
    tmp_path, library, calls = runtime_setup
    path = elf(tmp_path / 'race.so')
    def modified(*args, **kwargs):
        path.write_bytes(path.read_bytes() + b'replaced')
        return diagnostic('NO_DEVICES', token_slots=0)
    monkeypatch.setattr(probe, 'verify', modified)
    with pytest.raises(MiddlewareError) as error:
        runtime.load_library(str(path))
    assert error.value.code == 'CHANGED' and calls == []
