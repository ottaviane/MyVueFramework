"""Registro/configurazione: binari e trust simulati; nessun dlopen in questi test."""
import json
import os
from pathlib import Path
import struct
import subprocess
import sys
from concurrent.futures import ThreadPoolExecutor

import pytest

from agent.middleware import registry as module
from agent.middleware.diagnostics import MiddlewareError, diagnostic
from agent.middleware.inspection import binary_info, fingerprint
from agent.middleware.registry import Registry


def elf(path, machine=62, bits=64):
    data = bytearray(128)
    data[:6] = b'\x7fELF' + bytes([2 if bits == 64 else 1, 1])
    struct.pack_into('<HH', data, 16, 3, machine)
    path.write_bytes(data)
    return path


@pytest.fixture
def setup_registry(tmp_path, monkeypatch):
    roots = tmp_path / 'libraries'
    roots.mkdir()
    # Solo questi test modellano directory fidate: i controlli reali hanno test
    # separati, non esiste un flag applicativo per ignorarli.
    monkeypatch.setattr(module, 'trusted_path', lambda *args, **kwargs: None)
    monkeypatch.setattr(module, 'compatible', lambda info: info == {'platform': 'linux', 'bits': 64, 'architecture': 'x86_64'})
    registry = Registry(tmp_path / 'profile', platform='linux', roots=[roots])
    return registry, roots


def approve(registry, entry):
    return registry.authorize(entry['id'], fingerprint(entry['path'])['sha256'])


def test_discovery_and_stable_id(setup_registry):
    registry, roots = setup_registry
    elf(roots / 'opensc-pkcs11.so')
    first = registry.entries()
    assert len(first) == 1 and first[0]['source'] == 'automatic'
    assert registry.entries()[0]['id'] == first[0]['id']
    assert registry.report()['entries'][0]['diagnostic']['code'] == 'UNAUTHORIZED'
    assert not registry.store.path.exists()


def test_not_installed(setup_registry):
    registry, _ = setup_registry
    assert registry.report()['diagnostic']['code'] == 'NOT_INSTALLED'
    with pytest.raises(MiddlewareError, match='Nessun middleware'):
        registry.select()


def test_add_valid_path_is_not_authorization(setup_registry, monkeypatch):
    from agent.middleware import probe
    registry, roots = setup_registry
    path = elf(roots / 'generic.so')
    entry = registry.add(path, name='Generic standard provider')
    assert entry['source'] == 'manual' and entry['approval'] is None
    monkeypatch.setattr(probe, 'verify', lambda *a, **k: pytest.fail('Caricamento non autorizzato'))
    assert registry.check(entry['id'])['code'] == 'UNAUTHORIZED'
    assert registry.get(entry['id'])['last_check']['code'] == 'UNAUTHORIZED'


def test_missing_and_relative_paths_rejected(setup_registry):
    registry, roots = setup_registry
    for path, code in [(roots / 'missing.so', 'LIBRARY_NOT_FOUND'), ('relative.so', 'PATH_INVALID'), (roots, 'PATH_INVALID')]:
        with pytest.raises(MiddlewareError) as error:
            registry.add(path)
        assert error.value.code == code


def test_duplicate_symlinks_and_hardlinks(setup_registry):
    registry, roots = setup_registry
    path = elf(roots / 'generic.so')
    alias = roots / 'alias.so'
    alias.symlink_to(path)
    hard = roots / 'hard.so'
    os.link(path, hard)
    original = registry.add(path)
    assert registry.add(alias)['id'] == original['id']
    assert registry.add(hard)['id'] == original['id']
    assert len(registry.entries()) == 1
    assert len(registry.entries()[0]['aliases']) == 3


def test_independent_libraries_priorities_disable_remove_restart(setup_registry):
    registry, roots = setup_registry
    first = approve(registry, registry.add(elf(roots / 'first.so'), priority=20))
    second = approve(registry, registry.add(elf(roots / 'second.so'), priority=5))
    assert registry.select()['id'] == second['id']
    registry.update(second['id'], enabled=False)
    assert registry.select()['id'] == first['id']
    registry.update(first['id'], priority=2)
    restarted = Registry(registry.store.directory, platform='linux', roots=[roots])
    assert restarted.get(first['id'])['priority'] == 2
    assert restarted.get(second['id'])['enabled'] is False
    registry.remove(first['id'])
    with pytest.raises(MiddlewareError) as error:
        registry.select()
    assert error.value.code == 'DISABLED'


def test_removed_automatic_candidate_stays_removed(setup_registry):
    registry, roots = setup_registry
    path = elf(roots / 'opensc-pkcs11.so')
    entry = registry.entries()[0]
    registry.remove(entry['id'])
    assert registry.entries() == []
    assert Registry(registry.store.directory, platform='linux', roots=[roots]).entries() == []
    assert registry.add(path)['id'] == entry['id']


def test_disabled_library_never_probed(setup_registry, monkeypatch):
    from agent.middleware import probe
    registry, roots = setup_registry
    entry = approve(registry, registry.add(elf(roots / 'generic.so')))
    registry.update(entry['id'], enabled=False)
    monkeypatch.setattr(probe, 'verify', lambda *a, **k: pytest.fail('Disabilitata'))
    assert registry.check(entry['id'])['code'] == 'DISABLED'


@pytest.mark.parametrize('bits,machine', [(32, 3), (64, 183)])
def test_incompatible_architecture(setup_registry, bits, machine):
    registry, roots = setup_registry
    entry = registry.add(elf(roots / 'other.so', machine, bits))
    assert registry.check(entry['id'])['code'] == 'ARCH_INCOMPATIBLE'
    with pytest.raises(MiddlewareError) as error:
        approve(registry, entry)
    assert error.value.code == 'ARCH_INCOMPATIBLE'


def test_replacement_revokes_approval(setup_registry):
    registry, roots = setup_registry
    path = elf(roots / 'generic.so')
    entry = approve(registry, registry.add(path))
    path.write_bytes(path.read_bytes() + b'new content')
    assert registry.inspect(registry.get(entry['id']))['diagnostic']['code'] == 'CHANGED'
    with pytest.raises(MiddlewareError) as error:
        registry.select()
    assert error.value.code == 'CHANGED'
    assert approve(registry, registry.get(entry['id']))['approval'] != entry['approval']


def test_wrong_consent_hash_is_rejected(setup_registry):
    registry, roots = setup_registry
    entry = registry.add(elf(roots / 'generic.so'))
    with pytest.raises(MiddlewareError) as error:
        registry.authorize(entry['id'], '0' * 64)
    assert error.value.code == 'CHANGED'


def test_legacy_binding_persists_and_never_approves_replacement(setup_registry):
    registry, roots = setup_registry
    path = elf(roots / 'generic.so')
    alias = roots / 'configured.so'
    alias.symlink_to(path)
    entry = registry.import_legacy(str(alias))
    assert entry['approval'] is not None
    assert registry.select(str(alias))['id'] == entry['id']
    path.write_bytes(path.read_bytes() + b'updated')
    assert registry.import_legacy(str(alias))['approval'] == entry['approval']
    with pytest.raises(MiddlewareError) as error:
        registry.select(str(alias))
    assert error.value.code == 'CHANGED'
    alternate = elf(roots / 'alternate.so')
    alias.unlink(); alias.symlink_to(alternate)
    with pytest.raises(MiddlewareError) as error:
        registry.import_legacy(str(alias))
    assert error.value.code == 'CHANGED'


def test_no_devices_is_success_and_last_check_is_persistent(setup_registry, monkeypatch):
    from agent.middleware import probe
    registry, roots = setup_registry
    entry = approve(registry, registry.add(elf(roots / 'generic.so')))
    monkeypatch.setattr(probe, 'verify', lambda *a, **k: diagnostic('NO_DEVICES', token_slots=0, vendor='Synthetic', version='1.2'))
    assert registry.check(entry['id'])['ok'] is True
    restarted = Registry(registry.store.directory, platform='linux', roots=[roots])
    result = restarted.inspect(restarted.get(entry['id']))
    assert result['compatibility'] == 'initialized'
    assert result['version'] == '1.2' and result['diagnostic']['code'] == 'NO_DEVICES'


def test_stale_diagnostic_cannot_restore_revoked_approval(setup_registry, monkeypatch):
    from agent.middleware import probe
    registry, roots = setup_registry
    entry = approve(registry, registry.add(elf(roots / 'generic.so')))
    def checked(*args, **kwargs):
        registry.revoke(entry['id'])
        return diagnostic('NO_DEVICES', token_slots=0)
    monkeypatch.setattr(probe, 'verify', checked)
    with pytest.raises(MiddlewareError) as error:
        registry.check(entry['id'])
    assert error.value.code == 'CONFIG_LOCKED'
    assert registry.get(entry['id'])['approval'] is None


def test_concurrent_configuration_updates_merge(setup_registry):
    registry, roots = setup_registry
    entry = registry.add(elf(roots / 'generic.so'))
    with ThreadPoolExecutor(2) as pool:
        futures = [pool.submit(registry.update, entry['id'], **change)
                   for change in ({'enabled': False}, {'priority': 42})]
        for future in futures:
            future.result(timeout=5)
    result = registry.get(entry['id'])
    assert result['enabled'] is False and result['priority'] == 42
    assert registry.store.path.stat().st_mode & 0o077 == 0


@pytest.mark.parametrize('contents', ['not JSON', '{}', '{"schema":999}', '{"schema":1,"entries":[],"ignored":[],"legacy":[]}'])
def test_invalid_config_fails_closed(setup_registry, contents):
    registry, roots = setup_registry
    registry.store.directory.mkdir(mode=0o700)
    registry.store.path.write_text(contents)
    registry.store.path.chmod(0o600)
    with pytest.raises(MiddlewareError) as error:
        registry.entries()
    assert error.value.code == 'CONFIG_INVALID'


def test_symlink_configuration_is_rejected(setup_registry, tmp_path):
    registry, roots = setup_registry
    registry.store.directory.mkdir(mode=0o700)
    target = tmp_path / 'data.json'
    target.write_text('{}')
    registry.store.path.symlink_to(target)
    with pytest.raises(MiddlewareError) as error:
        registry.entries()
    assert error.value.code == 'PATH_UNTRUSTED'


@pytest.mark.parametrize('machine,architecture,bits', [(0x14c, 'x86', 32), (0x8664, 'x86_64', 64), (0xaa64, 'aarch64', 64)])
def test_windows_pe_headers_are_parsed_without_loading(tmp_path, machine, architecture, bits):
    data = bytearray(256)
    data[:2] = b'MZ'
    struct.pack_into('<I', data, 60, 128)
    data[128:132] = b'PE\x00\x00'
    struct.pack_into('<H', data, 132, machine)
    struct.pack_into('<H', data, 150, 0x2000)
    path = tmp_path / 'module.dll'
    path.write_bytes(data)
    assert binary_info(path) == {'platform': 'windows', 'architecture': architecture, 'bits': bits}


def test_windows_discovery_uses_catalog_names(setup_registry):
    registry, roots = setup_registry
    (roots / 'bit4xpki.dll').write_bytes(b'not loaded')
    windows = Registry(registry.store.directory, platform='windows', roots=[roots])
    entry = windows.entries()[0]
    assert entry['family'] == 'bit4id' and entry['platform'] == 'windows'


def test_automatic_scan_excludes_untrusted_candidates(tmp_path):
    path = elf(tmp_path / 'opensc-pkcs11.so')
    registry = Registry(tmp_path / 'profile', roots=[tmp_path])
    assert registry.entries() == []  # /tmp non è mai una fonte automatica fidata.


def test_no_http_native_configuration_surface():
    from agent.main import app
    native_routes = {p: methods for p, methods in app.openapi()['paths'].items() if 'middleware' in p}
    assert set(native_routes) == {'/api/middleware/slots'}
    assert set(native_routes['/api/middleware/slots']) == {'get'}
    assert not native_routes['/api/middleware/slots']['get'].get('parameters')


def test_generic_system_registration_is_bounded_and_data_only(setup_registry):
    registry, roots = setup_registry
    manifests = roots / 'modules'
    manifests.mkdir()
    elf(roots / 'other-pkcs11.so')
    (manifests / 'vendor.module').write_text('module: other-pkcs11.so\n')
    (manifests / 'injected.module').write_text('module: $(run-something)\n')
    (manifests / 'relative.module').write_text('module: ../../outside.so\n')
    registry.roots = None
    registry.catalog['linux_roots'] = [str(roots)]
    registry.catalog['linux_manifests'] = [str(manifests)]
    entries = registry.entries()
    assert len(entries) == 1 and entries[0]['family'] == 'system-pkcs11'
    assert entries[0]['approval'] is None


def test_manually_configured_library_removed_after_registration(setup_registry):
    registry, roots = setup_registry
    path = elf(roots / 'generic.so')
    entry = approve(registry, registry.add(path))
    path.unlink()
    result = registry.inspect(registry.get(entry['id']))
    assert result['available'] is False
    assert registry.check(entry['id'])['code'] == 'LIBRARY_NOT_FOUND'


def test_authorization_does_not_read_named_pipes(setup_registry):
    registry, roots = setup_registry
    path = elf(roots / 'generic.so')
    entry = registry.add(path)
    path.unlink()
    os.mkfifo(path)
    with pytest.raises(MiddlewareError) as error:
        registry.authorize(entry['id'], '0' * 64)
    assert error.value.code == 'PATH_INVALID'


def test_invalid_transaction_does_not_replace_configuration(setup_registry):
    registry, roots = setup_registry
    entry = registry.add(elf(roots / 'generic.so'))
    before = registry.store.path.read_bytes()
    with pytest.raises(MiddlewareError):
        with registry.store.edit() as doc:
            doc['entries'] = [entry] * 257
    assert registry.store.path.read_bytes() == before


def test_diagnostic_cannot_restore_removed_entry(setup_registry, monkeypatch):
    from agent.middleware import probe
    registry, roots = setup_registry
    entry = approve(registry, registry.add(elf(roots / 'generic.so')))
    def checked(*args, **kwargs):
        registry.remove(entry['id'])
        return diagnostic('NO_DEVICES', token_slots=0)
    monkeypatch.setattr(probe, 'verify', checked)
    with pytest.raises(MiddlewareError) as error:
        registry.check(entry['id'])
    assert error.value.code == 'CONFIG_LOCKED'
    assert not registry.entries()


def test_rejected_discovery_is_not_misreported_as_missing(tmp_path):
    elf(tmp_path / 'opensc-pkcs11.so')
    registry = Registry(tmp_path / 'profile', roots=[tmp_path])
    report = registry.report()
    assert report['entries'] == []
    assert report['rejected_candidates'][0]['diagnostic']['code'] == 'PATH_UNTRUSTED'
    assert report['diagnostic']['code'] == 'PATH_UNTRUSTED'
