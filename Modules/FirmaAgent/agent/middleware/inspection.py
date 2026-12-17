"""Ispezione binaria senza dlopen: ELF/PE, identità e impronta SHA-256."""
import hashlib
import os
from pathlib import Path
import struct
import sys

from .diagnostics import MiddlewareError


def canonical_path(value):
    try:
        p = Path(value)
        if not p.is_absolute() or str(p).startswith('\\\\'):
            raise MiddlewareError('PATH_INVALID')
        resolved = p.resolve()
        if str(resolved).startswith('\\\\'):
            raise MiddlewareError('PATH_INVALID')
        return resolved
    except (OSError, RuntimeError, ValueError, TypeError):
        raise MiddlewareError('PATH_INVALID') from None


def fingerprint(path):
    try:
        # Il percorso canonico finale non deve essere diventato un symlink.
        if Path(path).is_symlink():
            raise MiddlewareError('CHANGED')
        fd = os.open(path, os.O_RDONLY | getattr(os, 'O_NOFOLLOW', 0) | getattr(os, 'O_NONBLOCK', 0))
        with os.fdopen(fd, 'rb') as stream:
            before = os.fstat(stream.fileno())
            import stat
            if not stat.S_ISREG(before.st_mode):
                raise MiddlewareError('PATH_INVALID')
            digest = hashlib.file_digest(stream, 'sha256').hexdigest()
            after = os.fstat(stream.fileno())
        current = Path(path).stat()
        identity = lambda st: (st.st_dev, st.st_ino, st.st_size, st.st_mtime_ns)
        if identity(before) != identity(after) or identity(after) != identity(current):
            raise MiddlewareError('CHANGED')
        return {'sha256': digest, 'size': after.st_size, 'device': after.st_dev,
                'inode': after.st_ino, 'mtime_ns': after.st_mtime_ns}
    except FileNotFoundError:
        raise MiddlewareError('LIBRARY_NOT_FOUND') from None
    except (OSError, ValueError):
        raise MiddlewareError('PATH_INVALID') from None


def binary_info(path, *, require_library=True):
    try:
        import stat
        fd = os.open(path, os.O_RDONLY | getattr(os, 'O_NOFOLLOW', 0) | getattr(os, 'O_NONBLOCK', 0))
        with os.fdopen(fd, 'rb') as stream:
            if not stat.S_ISREG(os.fstat(stream.fileno()).st_mode):
                raise MiddlewareError('PATH_INVALID')
            data = stream.read(4096)
            if data[:4] == b'\x7fELF' and len(data) >= 20:
                endian = '<' if data[5] == 1 else '>' if data[5] == 2 else None
                if endian is None or data[4] not in (1, 2):
                    raise MiddlewareError('INVALID_BINARY')
                kind, machine = struct.unpack_from(endian + 'HH', data, 16)
                if require_library and kind != 3:
                    raise MiddlewareError('INVALID_BINARY')
                architecture = {3: 'x86', 62: 'x86_64', 40: 'arm', 183: 'aarch64', 243: 'riscv64'}.get(machine, 'unknown')
                return {'platform': 'linux', 'bits': 32 if data[4] == 1 else 64, 'architecture': architecture}
            if data[:2] == b'MZ' and len(data) >= 64:
                offset = struct.unpack_from('<I', data, 60)[0]
                if offset > 16 * 1024 * 1024:
                    raise MiddlewareError('INVALID_BINARY')
                stream.seek(offset)
                pe = stream.read(26)
                if len(pe) != 26 or pe[:4] != b'PE\x00\x00':
                    raise MiddlewareError('INVALID_BINARY')
                machine = struct.unpack_from('<H', pe, 4)[0]
                flags = struct.unpack_from('<H', pe, 22)[0]
                if require_library and not flags & 0x2000:
                    raise MiddlewareError('INVALID_BINARY')
                arch, bits = {0x14c: ('x86', 32), 0x8664: ('x86_64', 64), 0xaa64: ('aarch64', 64)}.get(machine, ('unknown', 0))
                return {'platform': 'windows', 'bits': bits, 'architecture': arch}
        raise MiddlewareError('INVALID_BINARY')
    except FileNotFoundError:
        raise MiddlewareError('LIBRARY_NOT_FOUND') from None
    except OSError:
        raise MiddlewareError('PATH_INVALID') from None


def process_info():
    return binary_info(Path(sys.executable).resolve(), require_library=False)


def compatible(info):
    process = process_info()
    return info['architecture'] != 'unknown' and info == process
