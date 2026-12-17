"""Sonda nativa separata: crash/timeout non terminano il processo chiamante.

Isolamento di stabilità, NON sandbox: il codice nativo mantiene i permessi utente.
"""
import json
import os
from pathlib import Path
import signal
import stat
import subprocess
import sys
import tempfile

# Lanciato anche come script con Python -I, senza CWD/PYTHONPATH importabili.
if __name__ == '__main__':
    sys.dont_write_bytecode = True
    sys.path.insert(0, str(Path(__file__).resolve().parents[2]))

from agent.middleware.diagnostics import MiddlewareError, SUCCESS, diagnostic
from agent.middleware.inspection import binary_info, compatible, fingerprint
from agent.middleware.platforms import dll_search


def verify(path, expected, *, timeout=5):
    return _run({'path': str(path), 'fingerprint': expected, 'operation': 'verify'}, timeout)


def inventory(path, expected, *, timeout=5):
    return _run({'path': str(path), 'fingerprint': expected, 'operation': 'inventory'}, timeout)


def pcsc(*, timeout=5):
    return _run({'operation': 'pcsc'}, timeout)


def _run(request_data, timeout):
    if not .1 <= timeout <= 60:
        raise MiddlewareError('CONFIG_INVALID')
    operation = request_data['operation']
    limit = 512 * 1024 if operation != 'verify' else 16384
    with tempfile.TemporaryDirectory(prefix='firmaagent-probe-') as directory:
        result_path = Path(directory) / 'result.json'
        env = os.environ.copy()
        env['LC_ALL'] = 'C'
        for name in ('LD_PRELOAD', 'LD_AUDIT', 'PYTHONPATH', 'PYTHONHOME'):
            env.pop(name, None)
        command = [sys.executable, '-I', str(Path(__file__).resolve()), str(result_path)]
        options = {'start_new_session': True} if os.name != 'nt' else {'creationflags': subprocess.CREATE_NO_WINDOW}
        with subprocess.Popen(command, stdin=subprocess.PIPE, stdout=subprocess.DEVNULL,
                              stderr=subprocess.DEVNULL, cwd=directory, env=env, **options) as process:
            try:
                request = json.dumps(request_data).encode()
                process.communicate(request, timeout=timeout)
            except subprocess.TimeoutExpired:
                if os.name != 'nt':
                    try:
                        os.killpg(process.pid, signal.SIGKILL)
                    except ProcessLookupError:
                        pass
                else:
                    process.kill()
                process.wait()
                return diagnostic('INIT_TIMEOUT')
            if process.returncode != 0:
                return diagnostic('PROBE_CRASH', exit_code=process.returncode)
        try:
            fd = os.open(result_path, os.O_RDONLY | getattr(os, 'O_NOFOLLOW', 0) | getattr(os, 'O_NONBLOCK', 0))
            with os.fdopen(fd, 'rb') as stream:
                info = os.fstat(stream.fileno())
                if not stat.S_ISREG(info.st_mode) or info.st_size > limit:
                    raise ValueError
                raw = stream.read(limit + 1)
            if len(raw) > limit:
                raise ValueError
            data = json.loads(raw.decode('utf-8'))
            if operation == 'pcsc':
                from agent.devices.pcsc import validate
                return validate(data)
            from agent.middleware.diagnostics import MESSAGES
            if (not isinstance(data, dict) or data.get('code') not in MESSAGES
                    or type(data.get('ok')) is not bool
                    or data['ok'] != (data['code'] in SUCCESS)):
                raise ValueError
            # Non fidarsi di messaggi arbitrari scritti dal codice nativo.
            allowed = {k: data[k] for k in ('vendor', 'version', 'description', 'token_slots') if k in data}
            if any(not isinstance(allowed[k], str) or len(allowed[k]) > 128
                   for k in allowed if k != 'token_slots'):
                raise ValueError
            if 'token_slots' in allowed and (type(allowed['token_slots']) is not int or allowed['token_slots'] < 0):
                raise ValueError
            if operation == 'inventory' and data['ok']:
                from agent.devices.inventory import validate
                allowed.update(validate(data))
            return diagnostic(data['code'], **allowed)
        except (OSError, ValueError, UnicodeError):
            return diagnostic('PROBE_PROTOCOL_ERROR')


def _child(request):
    import ctypes
    try:
        if request.get('operation') == 'pcsc':
            from agent.devices.pcsc import collect_system
            return collect_system()
        path = request['path']
        if fingerprint(path) != request['fingerprint']:
            return diagnostic('CHANGED')
        if not compatible(binary_info(path)):
            return diagnostic('ARCH_INCOMPATIBLE')
        with dll_search(path):
            try:
                native = ctypes.CDLL(path)
            except OSError as exc:
                # dlopen su Linux non valorizza sempre errno in ctypes.
                missing = (getattr(exc, 'errno', None) == 2 or getattr(exc, 'winerror', None) == 126
                    or os.name != 'nt' and 'cannot open shared object file' in str(exc)
                    and 'No such file or directory' in str(exc))
                return diagnostic('DEPENDENCY_MISSING' if missing else 'NATIVE_LOAD_ERROR')
            if not hasattr(native, 'C_GetFunctionList'):
                return diagnostic('NOT_PKCS11')
            import pkcs11
            try:
                library = pkcs11.lib(path)
                try:
                    details = {}
                    if request.get('operation') == 'inventory':
                        from agent.devices.inventory import collect
                        details = collect(library)
                        count = sum(s['token_present'] is True for s in details['slots'])
                    else:
                        count = len(list(library.get_slots(token_present=True)))
                    clean = lambda text: ''.join(c for c in str(text).strip() if c.isprintable())[:128]
                    return diagnostic('INITIALIZED' if count else 'NO_DEVICES', token_slots=count,
                        vendor=clean(library.manufacturer_id), description=clean(library.library_description),
                        version='.'.join(map(str, library.library_version)), **details)
                finally:
                    library.finalize()
            except Exception:
                return diagnostic('INIT_ERROR')
    except MiddlewareError as exc:
        return diagnostic(exc.code)
    except Exception:
        return diagnostic('PROBE_PROTOCOL_ERROR')


def child_main():
    if os.name != 'nt':
        import resource
        resource.setrlimit(resource.RLIMIT_CORE, (0, 0))
    try:
        request = json.loads(sys.stdin.buffer.read(16385))
        result = _child(request)
    except Exception:
        result = diagnostic('PROBE_PROTOCOL_ERROR')
    fd = os.open(sys.argv[1], os.O_WRONLY | os.O_CREAT | os.O_EXCL, 0o600)
    with os.fdopen(fd, 'w', encoding='utf-8') as stream:
        json.dump(result, stream, ensure_ascii=False)


if __name__ == '__main__':
    child_main()
