"""Persistenza con processi CLI distinti; nessun caricamento non autorizzato."""
import json
import os
import subprocess
import sys

from test_middleware_registry import elf


def test_configuration_survives_cli_restarts(tmp_path):
    path = elf(tmp_path / 'generic.so')
    profile = tmp_path / 'profile'
    def cli(*args):
        env = os.environ.copy()
        env['PYTHONDONTWRITEBYTECODE'] = '1'
        result = subprocess.run([sys.executable, '-m', 'agent.middleware', '--config-dir', str(profile), *args],
                                capture_output=True, text=True, env=env, timeout=5)
        assert result.returncode == 0, result.stdout
        return json.loads(result.stdout)
    entry = cli('add', str(path), '--name', 'Generic', '--priority', '7')
    cli('disable', entry['id'])
    cli('priority', entry['id'], '12')
    selected = next(e for e in cli('list')['entries'] if e['id'] == entry['id'])
    assert selected['enabled'] is False and selected['priority'] == 12
    assert selected['approval'] is None
    cli('remove', entry['id'])
    assert not any(e['id'] == entry['id'] for e in cli('list')['entries'])


def test_configuration_fifo_does_not_block_cli(tmp_path):
    if not hasattr(os, 'mkfifo'):
        import pytest
        pytest.skip('FIFO POSIX')
    profile = tmp_path / 'fifo-profile'
    profile.mkdir(mode=0o700)
    os.mkfifo(profile / 'middleware.json', 0o600)
    env = os.environ.copy()
    env['PYTHONDONTWRITEBYTECODE'] = '1'
    result = subprocess.run([sys.executable, '-m', 'agent.middleware', '--config-dir', str(profile), 'list'],
                            capture_output=True, text=True, env=env, timeout=3)
    assert result.returncode == 2
    assert json.loads(result.stdout)['code'] == 'CONFIG_INVALID'
