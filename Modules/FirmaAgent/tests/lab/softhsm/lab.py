"""Laboratorio opzionale, separato dal runtime. Nessun PIN su disco/argv/env."""
import argparse
from contextlib import contextmanager
from datetime import datetime, timezone
import getpass
import json
import os
from pathlib import Path
import shutil
import signal
import stat
import subprocess
import sys
import sysconfig
import uuid

PROJECT = Path(__file__).resolve().parents[3]
sys.path.insert(0, str(PROJECT))
from agent.middleware.diagnostics import MiddlewareError
from agent.middleware.inspection import binary_info, compatible, fingerprint
from agent.middleware.platforms import trusted_path
from agent.middleware.registry import Registry
from agent.middleware.storage import Store

LAB_SOURCE = Path(__file__).resolve().parent
STATE_HOME = Path(os.getenv('LOCALAPPDATA' if os.name == 'nt' else 'XDG_STATE_HOME') or Path.home() / '.local' / 'state')
DEFAULT_ROOT = STATE_HOME / 'firmaagent-softhsm-lab'
MESSAGES = {
    'OK': 'Operazione di laboratorio completata.',
    'SOFTHSM_MISSING': 'SoftHSM2 opzionale non disponibile; nessuna installazione automatica.',
    'LAB_UNSAFE': 'Directory o risorse del laboratorio non riconosciute o non sicure.',
    'LAB_NOT_INITIALIZED': 'Laboratorio non inizializzato.',
    'LAB_CHANGED': 'Configurazione o middleware cambiati: non vengono riapprovati automaticamente.',
    'LAB_UNAUTHORIZED': 'Middleware del laboratorio non abilitato o non autorizzato; nessun caricamento consentito.',
    'LAB_BUSY': 'Laboratorio occupato; fermare il servizio prima di modificarlo.',
    'LAB_PIN_INVALID': 'Usare PIN esclusivamente di test, distinti, da 8 a 64 caratteri ASCII.',
    'LAB_NATIVE_ERROR': 'Operazione PKCS#11 del laboratorio non riuscita; nessun dettaglio sensibile esposto.',
    'LAB_TIMEOUT': 'Operazione di laboratorio oltre il tempo massimo.',
}


class LabError(RuntimeError):
    def __init__(self, code): self.code = code; super().__init__(MESSAGES[code])


def prerequisites(module=None):
    multiarch = sysconfig.get_config_var('MULTIARCH') or ''
    candidates = ([Path(module)] if module else
                  [Path(p) for p in (f'/usr/lib/{multiarch}/softhsm/libsofthsm2.so',
                                    '/usr/lib/softhsm/libsofthsm2.so', '/usr/local/lib/softhsm/libsofthsm2.so')])
    selected = None
    for path in candidates:
        if path.is_file():
            canonical = path.resolve()
            trusted_path(canonical)
            if not compatible(binary_info(canonical)):
                raise LabError('LAB_UNSAFE')
            selected = str(canonical)
            break
    return {'ok': selected is not None, 'code': 'OK' if selected else 'SOFTHSM_MISSING',
            'module': selected, 'fingerprint': fingerprint(selected) if selected else None,
            'softhsm2_util': shutil.which('softhsm2-util'), 'pkcs11_tool': shutil.which('pkcs11-tool'),
            'python': sys.version.split()[0], 'platform': sys.platform,
            'system_install_performed': False}


def safe(path, *, directory=None):
    if path.is_symlink(): raise LabError('LAB_UNSAFE')
    info = path.lstat()
    if not (stat.S_ISDIR(info.st_mode) if directory else stat.S_ISREG(info.st_mode)):
        raise LabError('LAB_UNSAFE')
    if os.name == 'nt':
        trusted_path(path)
    elif info.st_uid != os.geteuid() or info.st_mode & 0o077:
        raise LabError('LAB_UNSAFE')
    if not directory and info.st_nlink != 1: raise LabError('LAB_UNSAFE')


def write(path, value):
    encoded = value.encode() if isinstance(value, str) else value
    if path.exists() or path.is_symlink():
        safe(path)
        if path.read_bytes() != encoded: raise LabError('LAB_CHANGED')
        return
    fd = os.open(path, os.O_CREAT | os.O_EXCL | os.O_WRONLY | getattr(os, 'O_NOFOLLOW', 0), 0o600)
    with os.fdopen(fd, 'wb') as stream:
        stream.write(encoded); stream.flush(); os.fsync(stream.fileno())


class Lab:
    def __init__(self, root=DEFAULT_ROOT):
        value = Path(root).absolute()
        if (value != value.resolve() or value == Path(value.anchor)
                or value.is_relative_to(PROJECT.parent / '0.1')
                or value.is_relative_to(PROJECT) and value != DEFAULT_ROOT
                and not value.is_relative_to(LAB_SOURCE / '.work')):
            raise LabError('LAB_UNSAFE')
        self.root = value
        self.marker = value / 'lab.json'

    def config(self):
        # Un percorso con metacaratteri di configurazione non viene interpolato.
        if any(c in str(self.root) for c in '\n\r#='):
            raise LabError('LAB_UNSAFE')
        return (f'directories.tokendir = {self.root / "tokens"}\nobjectstore.backend = file\n'
                'log.level = ERROR\nslots.removable = false\nslots.mechanisms = ALL\nlibrary.reset_on_fork = false\n')

    def load(self):
        if not self.root.exists(): raise LabError('LAB_NOT_INITIALIZED')
        safe(self.root, directory=True); safe(self.marker)
        Store(self.root).read()  # Controlla anche gli antenati, senza creare configurazioni.
        if self.marker.stat().st_size > 16384: raise LabError('LAB_UNSAFE')
        try:
            data = json.loads(self.marker.read_text())
            if (set(data) != {'schema', 'purpose', 'id', 'root', 'created_at', 'module', 'fingerprint'}
                    or data['schema'] != 1 or data['purpose'] != 'FIRMAAGENT TEST ONLY'
                    or data['root'] != str(self.root) or not Path(data['module']).is_absolute()):
                raise ValueError
            uuid.UUID(data['id']); datetime.fromisoformat(data['created_at'])
        except (ValueError, KeyError, TypeError): raise LabError('LAB_UNSAFE') from None
        self.validate_tree()
        for name in ('tokens', 'profile', 'artifacts'): safe(self.root / name, directory=True)
        safe(self.root / 'softhsm2.conf')
        if (self.root / 'softhsm2.conf').read_text() != self.config(): raise LabError('LAB_CHANGED')
        return data

    def validate_tree(self):
        allowed = {'lab.json', 'softhsm2.conf', 'tokens', 'profile', 'artifacts', '.lock'}
        if any(p.name not in allowed for p in self.root.iterdir()): raise LabError('LAB_UNSAFE')
        for path in self.root.rglob('*'):
            safe(path, directory=path.is_dir() and not path.is_symlink())

    @contextmanager
    def lock(self):
        safe(self.root, directory=True)
        path = self.root / '.lock'
        if path.exists() or path.is_symlink(): safe(path)
        fd = os.open(path, os.O_CREAT | os.O_RDWR | getattr(os, 'O_NOFOLLOW', 0), 0o600)
        with os.fdopen(fd, 'r+b') as stream:
            if not stream.read(1): stream.write(b'0'); stream.flush()
            try:
                if os.name == 'nt':
                    import msvcrt
                    stream.seek(0); msvcrt.locking(stream.fileno(), msvcrt.LK_NBLCK, 1)
                else:
                    import fcntl
                    fcntl.flock(stream.fileno(), fcntl.LOCK_EX | fcntl.LOCK_NB)
            except OSError: raise LabError('LAB_BUSY') from None
            try: yield
            finally:
                if os.name == 'nt':
                    stream.seek(0); msvcrt.locking(stream.fileno(), msvcrt.LK_UNLCK, 1)
                else: fcntl.flock(stream.fileno(), fcntl.LOCK_UN)

    def init(self, module=None):
        if self.root.exists():
            data = self.load()
            with self.lock():
                if module and str(Path(module).resolve()) != data['module']: raise LabError('LAB_CHANGED')
                if fingerprint(data['module']) != data['fingerprint']: raise LabError('LAB_CHANGED')
                registry = Registry(self.root / 'profile')
                item = registry.get(self.module_id(data))
                if item['approval'] != data['fingerprint']: raise LabError('LAB_CHANGED')
            return {'ok': True, 'code': 'OK', 'created': False, 'root': str(self.root)}
        check = prerequisites(module)
        if not check['ok']: raise LabError('SOFTHSM_MISSING')
        # Nessuna adozione o sovrascrittura di directory preesistenti.
        self.root.mkdir(mode=0o700)
        try:
            Store(self.root).read()
        except BaseException:
            self.root.rmdir()  # È ancora vuoto: nessuna risorsa estranea da rimuovere.
            raise
        with self.lock():
            for name in ('tokens', 'profile', 'artifacts'): (self.root / name).mkdir(mode=0o700)
            data = {'schema': 1, 'purpose': 'FIRMAAGENT TEST ONLY', 'id': str(uuid.uuid4()), 'root': str(self.root),
                    'created_at': datetime.now(timezone.utc).isoformat(), 'module': check['module'],
                    'fingerprint': check['fingerprint']}
            write(self.marker, json.dumps(data, indent=2) + '\n')
            write(self.root / 'softhsm2.conf', self.config())
            registry = Registry(self.root / 'profile')
            item = registry.add(data['module'], name='FIRMAAGENT TEST ONLY SoftHSM2', priority=-1000)
            for other in registry.entries():
                if other['id'] != item['id']: registry.update(other['id'], enabled=False)
            # init è consenso locale esplicito, vincolato alla fingerprint.
            registry.authorize(item['id'], data['fingerprint']['sha256'])
        return {'ok': True, 'code': 'OK', 'created': True, 'root': str(self.root), 'middleware_id': item['id']}

    @staticmethod
    def module_id(data):
        from agent.middleware.registry import entry_id
        return entry_id(Path(data['module']), 'windows' if os.name == 'nt' else 'linux')

    def environment(self, port=18766):
        data = self.load()
        for entry in Registry(self.root / 'profile').entries():
            if entry['id'] != self.module_id(data) and entry['enabled']:
                raise LabError('LAB_UNSAFE')
        env = os.environ.copy()
        env.update(SOFTHSM2_CONF=str(self.root / 'softhsm2.conf'), FIRMAAGENT_CONFIG_DIR=str(self.root / 'profile'),
                   FIRMAAGENT_PKCS11='', FIRMAAGENT_PCSC='0', FIRMAAGENT_ORIGINS='',
                   FIRMAAGENT_PORT=str(port), PYTHONDONTWRITEBYTECODE='1')
        return env

    def native(self, command, *, user_pin=None, so_pin=None):
        self.load()
        with self.lock():
            return self._native(command, user_pin=user_pin, so_pin=so_pin)

    def _native(self, command, **pins):
        request = json.dumps({k: v for k, v in pins.items() if v is not None}).encode()
        options = {'start_new_session': True, 'umask': 0o077} if os.name != 'nt' else {'creationflags': subprocess.CREATE_NO_WINDOW}
        with subprocess.Popen([sys.executable, '-I', str(Path(__file__).with_name('_worker.py')), str(self.root), command],
                              env=self.environment(), cwd=PROJECT, stdin=subprocess.PIPE, stdout=subprocess.PIPE,
                              stderr=subprocess.DEVNULL, **options) as process:
            try: output, _ = process.communicate(request, timeout=120)
            except subprocess.TimeoutExpired:
                if os.name == 'nt': process.kill()
                else:
                    try: os.killpg(process.pid, signal.SIGKILL)
                    except ProcessLookupError: pass
                process.wait(); raise LabError('LAB_TIMEOUT') from None
        if len(output) > 1024 * 1024: raise LabError('LAB_NATIVE_ERROR')
        try: result = json.loads(output)
        except (ValueError, UnicodeError): raise LabError('LAB_NATIVE_ERROR') from None
        if process.returncode or not isinstance(result, dict) or not result.get('ok'):
            code = result.get('code') if isinstance(result, dict) else None
            raise LabError(code if code in MESSAGES else 'LAB_NATIVE_ERROR')
        return result

    def clean(self):
        if not self.root.exists(): return {'ok': True, 'code': 'OK', 'removed': False}
        self.load()
        with self.lock():
            self.load()  # Prima della rimozione, controllo anche file aggiunti/rimpiazzati.
            for name in ('tokens', 'profile', 'artifacts'): shutil.rmtree(self.root / name)
            for name in ('softhsm2.conf', 'lab.json'): (self.root / name).unlink()
        (self.root / '.lock').unlink()
        self.root.rmdir()
        return {'ok': True, 'code': 'OK', 'removed': True}


def pins_valid(user_pin, so_pin=None):
    for value in (user_pin,) if so_pin is None else (user_pin, so_pin):
        if (not isinstance(value, str) or not 8 <= len(value) <= 64
                or not value.isascii() or not value.isprintable()): raise LabError('LAB_PIN_INVALID')
    if so_pin is not None and so_pin == user_pin: raise LabError('LAB_PIN_INVALID')


def main(argv=None):
    parser = argparse.ArgumentParser(description='Laboratorio SoftHSM2 opzionale. Usare soltanto PIN fittizi di test.')
    parser.add_argument('--root', type=Path, default=DEFAULT_ROOT)
    commands = parser.add_subparsers(dest='command', required=True)
    for name in ('check', 'init', 'tokens', 'material', 'identity-fixtures', 'verify', 'status', 'clean', 'reset', 'agent', 'run'):
        sub = commands.add_parser(name)
        if name in ('check', 'init'): sub.add_argument('--module')
        if name in ('agent', 'run'): sub.add_argument('--port', type=int, default=18766)
        if name == 'run': sub.add_argument('args', nargs=argparse.REMAINDER)
    args = parser.parse_args(argv)
    try:
        os.umask(0o077)
        lab = Lab(args.root)
        if args.command == 'check': result = prerequisites(args.module)
        elif args.command == 'init': result = lab.init(args.module)
        elif args.command == 'clean': result = lab.clean()
        elif args.command == 'reset':
            data = lab.load()
            if fingerprint(data['module']) != data['fingerprint']: raise LabError('LAB_CHANGED')
            lab.clean(); result = lab.init(data['module'])
        elif args.command in ('tokens', 'material', 'identity-fixtures', 'verify'):
            if not sys.stdin.isatty(): raise LabError('LAB_PIN_INVALID')
            user_pin = getpass.getpass('PIN esclusivamente di TEST del token: ')
            so_pin = getpass.getpass('SO PIN esclusivamente di TEST (distinto): ') if args.command == 'tokens' else None
            pins_valid(user_pin, so_pin)
            try: result = lab.native(args.command, user_pin=user_pin, so_pin=so_pin)
            finally: user_pin = so_pin = None
        elif args.command == 'status': result = lab.native('status')
        else:
            if not 1 <= args.port <= 65535: raise LabError('LAB_UNSAFE')
            lab.load()
            forwarded = args.args[1:] if args.command == 'run' and args.args[:1] == ['--'] else getattr(args, 'args', [])
            if args.command == 'run' and (not forwarded or forwarded[0] not in
                   ('devices', 'device', 'slots', 'monitor', 'refresh', 'diagnostics', 'list', 'verify',
                    'identities', 'identity', 'identity-state', 'identity-auth', 'identity-verify', 'identity-select', 'identity-validate', 'identity-diagnostics', 'identity-close')):
                raise LabError('LAB_UNSAFE')
            if args.command == 'run' and forwarded[0] in ('devices', 'device', 'slots', 'monitor', 'refresh', 'diagnostics',
                'identities', 'identity', 'identity-state', 'identity-auth', 'identity-verify', 'identity-select', 'identity-validate', 'identity-diagnostics', 'identity-close') and '--offline' not in forwarded and '--url' not in forwarded:
                forwarded += ['--url', f'http://127.0.0.1:{args.port}']
            command = ([sys.executable, 'run.py'] if args.command == 'agent' else
                       [sys.executable, '-m', 'agent.middleware', *forwarded])
            # Le letture HTTP non richiedono il lock nativo detenuto dal servizio.
            from contextlib import nullcontext
            native = args.command == 'agent' or '--offline' in forwarded or forwarded[:1] == ['verify']
            with lab.lock() if native else nullcontext():
                with subprocess.Popen(command, cwd=PROJECT, env=lab.environment(args.port)) as child:
                    while True:
                        try: return child.wait()
                        except KeyboardInterrupt:
                            child.send_signal(signal.SIGINT)
                            # Conserva il lock fino al cleanup/uscita del processo.
        print(json.dumps(result, indent=2, ensure_ascii=False))
        return 0 if result.get('ok') else 2
    except (LabError, MiddlewareError) as exc:
        code = exc.code
        print(json.dumps({'ok': False, 'code': code, 'message': MESSAGES.get(code, 'Verifica del registro middleware non riuscita.')}))
        return 2
    except (OSError, ValueError, KeyError):
        print(json.dumps({'ok': False, 'code': 'LAB_UNSAFE', 'message': MESSAGES['LAB_UNSAFE']}))
        return 2


if __name__ == '__main__': sys.exit(main())
