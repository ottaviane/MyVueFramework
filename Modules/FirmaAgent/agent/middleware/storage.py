"""Configurazione locale versionata, scritture atomiche e lock multipiattaforma."""
from contextlib import contextmanager
import json
import os
import stat
from pathlib import Path
import time
import uuid

from .diagnostics import MiddlewareError


def default_directory():
    if os.name == 'nt':
        base = os.getenv('LOCALAPPDATA')
        if not base:
            raise MiddlewareError('CONFIG_INVALID')
        return Path(base) / 'FirmaAgent'
    base = os.getenv('XDG_CONFIG_HOME')
    return (Path(base) if base else Path.home() / '.config') / 'firmaagent'


def empty():
    return {'schema': 1, 'entries': [], 'ignored': [], 'legacy': {}}


def validate(data):
    if (not isinstance(data, dict) or set(data) != {'schema', 'entries', 'ignored', 'legacy'}
            or type(data['schema']) is not int or data['schema'] != 1
            or not isinstance(data['entries'], list) or len(data['entries']) > 256
            or not isinstance(data['ignored'], list) or len(data['ignored']) > 1024
            or not all(isinstance(i, str) for i in data['ignored'])
            or not isinstance(data['legacy'], dict)
            or not all(isinstance(k, str) and isinstance(v, dict) and set(v) == {'id', 'canonical'}
                       and all(isinstance(s, str) for s in v.values())
                       for k, v in data['legacy'].items())):
        raise MiddlewareError('CONFIG_INVALID')
    return data


class Store:
    def __init__(self, directory=None, *, filename='middleware.json', validator=validate, empty_factory=empty):
        self.directory = Path(directory or os.getenv('FIRMAAGENT_CONFIG_DIR') or default_directory())
        if not self.directory.is_absolute():
            raise MiddlewareError('CONFIG_INVALID')
        if Path(filename).name != filename or not filename.endswith('.json'):
            raise MiddlewareError('CONFIG_INVALID')
        self.path = self.directory / filename
        self.validator = validator
        self.empty_factory = empty_factory

    def _safe(self, path):
        if path.is_symlink():
            raise MiddlewareError('PATH_UNTRUSTED')
        info = path.stat()
        if not (stat.S_ISDIR(info.st_mode) if path == self.directory else stat.S_ISREG(info.st_mode)):
            raise MiddlewareError('CONFIG_INVALID')
        if os.name != 'nt':
            if info.st_uid != os.geteuid() or info.st_mode & 0o077:
                raise MiddlewareError('PATH_UNTRUSTED')
            for parent in path.parents:
                mode = parent.stat()
                if mode.st_uid not in (0, os.geteuid()):
                    raise MiddlewareError('PATH_UNTRUSTED')
                if mode.st_mode & 0o022 and not mode.st_mode & 0o1000:
                    raise MiddlewareError('PATH_UNTRUSTED')
        else:
            from .platforms import trusted_path
            trusted_path(path)

    def read(self):
        if self.directory.is_symlink() or self.path.is_symlink():
            raise MiddlewareError('PATH_UNTRUSTED')
        if not self.directory.exists():
            return self.empty_factory()
        self._safe(self.directory)
        if not self.path.exists():
            return self.empty_factory()
        self._safe(self.path)
        try:
            if self.path.stat().st_size > 1024 * 1024:
                raise ValueError
            data = json.loads(self.path.read_text(encoding='utf-8'))
            return self.validator(data)
        except (ValueError, OSError, UnicodeError):
            raise MiddlewareError('CONFIG_INVALID') from None

    @contextmanager
    def edit(self):
        self.directory.mkdir(mode=0o700, parents=True, exist_ok=True)
        self._safe(self.directory)
        lock_path = self.path.with_suffix('.lock')
        if lock_path.exists():
            self._safe(lock_path)
        fd = os.open(lock_path, os.O_CREAT | os.O_RDWR | getattr(os, 'O_NOFOLLOW', 0), 0o600)
        with os.fdopen(fd, 'r+b') as lock:
            if lock.seek(0, 2) == 0:
                lock.write(b'0'); lock.flush()
            deadline = time.monotonic() + 3
            while True:
                try:
                    if os.name == 'nt':
                        import msvcrt
                        lock.seek(0); msvcrt.locking(lock.fileno(), msvcrt.LK_NBLCK, 1)
                    else:
                        import fcntl
                        fcntl.flock(lock.fileno(), fcntl.LOCK_EX | fcntl.LOCK_NB)
                    break
                except OSError:
                    if time.monotonic() >= deadline:
                        raise MiddlewareError('CONFIG_LOCKED') from None
                    time.sleep(.02)
            try:
                data = self.read()
                yield data
                self.validator(data)
                encoded = json.dumps(data, indent=2, ensure_ascii=False) + '\n'
                if len(encoded.encode('utf-8')) > 1024 * 1024:
                    raise MiddlewareError('CONFIG_INVALID')
                temp = self.directory / ('.middleware-' + uuid.uuid4().hex)
                try:
                    with os.fdopen(os.open(temp, os.O_WRONLY | os.O_CREAT | os.O_EXCL, 0o600), 'w', encoding='utf-8') as stream:
                        stream.write(encoded); stream.flush(); os.fsync(stream.fileno())
                    os.replace(temp, self.path)
                    if os.name != 'nt':
                        parent_fd = os.open(self.directory, os.O_RDONLY | os.O_DIRECTORY)
                        try:
                            os.fsync(parent_fd)
                        finally:
                            os.close(parent_fd)
                finally:
                    temp.unlink(missing_ok=True)
            finally:
                if os.name == 'nt':
                    import msvcrt
                    lock.seek(0); msvcrt.locking(lock.fileno(), msvcrt.LK_UNLCK, 1)
                else:
                    import fcntl
                    fcntl.flock(lock.fileno(), fcntl.LOCK_UN)
