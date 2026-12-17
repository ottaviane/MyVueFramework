"""Sonda identità isolata, privata e limitata; PIN soltanto nella pipe stdin."""
import json
import os
from pathlib import Path
import signal
import stat
import subprocess
import sys
import tempfile

if __name__ == '__main__':
    sys.dont_write_bytecode = True
    sys.path.insert(0, str(Path(__file__).resolve().parents[2]))
from agent.identities.diagnostics import IdentityError, exception_code, MESSAGES

LIMIT = 4 * 1024 * 1024


class Backend:
    def binding(self, middleware_id, expected):
        from agent.middleware.registry import Registry
        from agent.middleware.diagnostics import MiddlewareError
        registry = Registry()
        try: entry = registry.get(middleware_id)
        except MiddlewareError: raise IdentityError('MIDDLEWARE_UNAUTHORIZED') from None
        checked = registry.inspect(entry)
        if not checked['authorized']:
            raise IdentityError('MIDDLEWARE_CHANGED' if checked['diagnostic']['code'] == 'CHANGED' else 'MIDDLEWARE_UNAUTHORIZED')
        if expected != entry['approval']: raise IdentityError('MIDDLEWARE_CHANGED')

    def run(self, device, operation='public', *, module_fingerprint=None, timeout=30, **options):
        if operation not in ('public', 'authenticate', 'challenge', 'validate') or not .1 <= timeout <= 120:
            raise IdentityError('INVALID_REQUEST')
        target = {k: device[k] for k in ('id', 'middleware_id', 'slot_id', 'manufacturer', 'model', 'serial', 'serial_encoding', 'token_label')}
        payload = {'device': target, 'operation': operation, 'module_fingerprint': module_fingerprint, **options}
        with tempfile.TemporaryDirectory(prefix='firmaagent-identities-') as directory:
            path = Path(directory) / 'result.json'
            env = os.environ.copy(); env['LC_ALL'] = 'C'
            for name in ('LD_PRELOAD', 'LD_AUDIT', 'PYTHONPATH', 'PYTHONHOME'): env.pop(name, None)
            launch = {'start_new_session': True, 'umask': 0o077} if os.name != 'nt' else {'creationflags': subprocess.CREATE_NO_WINDOW}
            try:
                with subprocess.Popen([sys.executable, '-I', str(Path(__file__).resolve()), str(path)], cwd=directory,
                                      stdin=subprocess.PIPE, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
                                      env=env, **launch) as child:
                    try: child.communicate(json.dumps(payload).encode(), timeout=timeout)
                    except subprocess.TimeoutExpired:
                        if os.name == 'nt': child.kill()
                        else:
                            try: os.killpg(child.pid, signal.SIGKILL)
                            except ProcessLookupError: pass
                        child.wait(); raise IdentityError('NATIVE_TIMEOUT') from None
                    if child.returncode: raise IdentityError('NATIVE_ERROR')
            finally:
                payload.pop('pin', None); options.pop('pin', None)
            try:
                fd = os.open(path, os.O_RDONLY | getattr(os, 'O_NOFOLLOW', 0) | getattr(os, 'O_NONBLOCK', 0))
                with os.fdopen(fd, 'rb') as stream:
                    info = os.fstat(stream.fileno())
                    if not stat.S_ISREG(info.st_mode) or info.st_size > LIMIT: raise ValueError
                    raw = stream.read(LIMIT + 1)
                if len(raw) > LIMIT: raise ValueError
                result = json.loads(raw)
                if not isinstance(result, dict) or type(result.get('ok')) is not bool or result.get('code') not in MESSAGES: raise ValueError
                if not result['ok']: raise IdentityError(result['code'])
                if (result['code'] != 'OK' or type(result.get('complete')) is not bool
                        or not isinstance(result.get('records'), list) or len(result['records']) > 256
                        or not isinstance(result.get('module_fingerprint'), dict)):
                    raise ValueError
                return result
            except (OSError, ValueError, UnicodeError): raise IdentityError('NATIVE_ERROR') from None


if __name__ == '__main__':
    if os.name != 'nt':
        import resource
        resource.setrlimit(resource.RLIMIT_CORE, (0, 0))
    request = None
    try:
        request = json.loads(sys.stdin.buffer.read(32769))
        from agent.identities.native import execute
        result = execute(request)
    except Exception as exc:
        from agent.middleware.diagnostics import MiddlewareError
        code = ('MIDDLEWARE_UNAUTHORIZED' if isinstance(exc, MiddlewareError) else exception_code(exc))
        result = {'ok': False, 'code': code}
    finally:
        if isinstance(request, dict): request.pop('pin', None)
        request = None
    encoded = json.dumps(result).encode()
    if len(encoded) > LIMIT: encoded = b'{"ok":false,"code":"INVENTORY_TRUNCATED"}'
    fd = os.open(sys.argv[1], os.O_WRONLY | os.O_CREAT | os.O_EXCL, 0o600)
    with os.fdopen(fd, 'wb') as stream: stream.write(encoded)
