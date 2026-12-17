"""PC/SC opzionale via ABI native verificate, eseguito solo nella sonda."""
import ctypes as c
import json
import os
from pathlib import Path
import sysconfig

from .diagnostics import diagnostic
from ..middleware.inspection import binary_info, compatible, fingerprint
from ..middleware.platforms import trusted_path, windows_locations, dll_search
from ..middleware.registry import CATALOG

MAX_READERS = 256


def abi(windows=None):
    windows = os.name == 'nt' if windows is None else windows
    dword, long, context = (c.c_uint32, c.c_int32, c.c_size_t) if windows else (c.c_ulong, c.c_long, c.c_long)
    class ReaderState(c.Structure):
        _fields_ = [('name', c.c_void_p), ('user', c.c_void_p), ('current', dword),
                    ('event', dword), ('atr_len', dword), ('atr', c.c_ubyte * (36 if windows else 33))]
    return dword, long, context, ReaderState


def library_path():
    if os.name == 'nt':
        system = windows_locations().get('system')
        paths = [system / 'winscard.dll'] if system else []
    else:
        data = json.loads(CATALOG.read_text())
        multiarch = sysconfig.get_config_var('MULTIARCH') or ''
        paths = [Path(p.format(multiarch=multiarch)) for p in data['pcsc_linux']]
    for path in paths:
        if path.is_file():
            resolved = path.resolve()
            trusted_path(resolved, automatic=True)
            if compatible(binary_info(resolved)):
                return resolved
    return None


def collect(api, *, windows=None):
    windows = os.name == 'nt' if windows is None else windows
    dword, long, context_type, state_type = abi(windows)
    establish, release = api.SCardEstablishContext, api.SCardReleaseContext
    listing = getattr(api, 'SCardListReadersW' if windows else 'SCardListReaders')
    status = getattr(api, 'SCardGetStatusChangeW' if windows else 'SCardGetStatusChange')
    establish.argtypes, establish.restype = [dword, c.c_void_p, c.c_void_p, c.POINTER(context_type)], long
    release.argtypes, release.restype = [context_type], long
    listing.argtypes, listing.restype = [context_type, c.c_void_p, c.c_void_p, c.POINTER(dword)], long
    status.argtypes, status.restype = [context_type, dword, c.POINTER(state_type), dword], long
    context = context_type()
    code = int(establish(0, None, None, c.byref(context))) & 0xffffffff
    if code:
        return {**diagnostic('PCSC_SERVICE_UNAVAILABLE'), 'readers': [], 'complete': False}
    try:
        length = dword()
        code = int(listing(context, None, None, c.byref(length))) & 0xffffffff
        if code == 0x8010002e:
            return {**diagnostic('NO_READERS'), 'readers': [], 'complete': True}
        if code or length.value > 65536:
            return {**diagnostic('PCSC_QUERY_ERROR'), 'readers': [], 'complete': False}
        buffer = c.create_unicode_buffer(length.value) if windows else c.create_string_buffer(length.value)
        code = int(listing(context, None, buffer, c.byref(length))) & 0xffffffff
        if code:
            return {**diagnostic('PCSC_QUERY_ERROR'), 'readers': [], 'complete': False}
        text = ''.join(buffer[:length.value]) if windows else bytes(buffer[:length.value]).decode('utf-8')
        names = [name for name in text.split('\0') if name]
        if len(set(names)) != len(names) or any(len(name) > 256 or not name.isprintable() for name in names):
            return {**diagnostic('PCSC_QUERY_ERROR'), 'readers': [], 'complete': False}
        readers = []
        for name in names[:MAX_READERS]:
            encoded = c.create_unicode_buffer(name) if windows else c.create_string_buffer(name.encode('utf-8'))
            state = state_type()
            state.name = c.cast(encoded, c.c_void_p).value
            rc = int(status(context, 0, c.byref(state), 1)) & 0xffffffff
            unknown = bool(rc or state.event & (0x4 | 0x8))
            readers.append({'name': name, 'card_present': None if unknown else bool(state.event & 0x20),
                            'busy': bool(state.event & (0x80 | 0x100)), 'available': not unknown,
                            'error': 'PCSC_QUERY_ERROR' if unknown else None})
        return {**diagnostic('PCSC_READY' if readers else 'NO_READERS'),
                'readers': readers, 'complete': len(names) <= MAX_READERS}
    finally:
        release(context)


def collect_system():
    try:
        path = library_path()
        if path is None:
            return {**diagnostic('PCSC_UNAVAILABLE'), 'readers': [], 'complete': False}
        fingerprint(path)
        with dll_search(path):
            api = c.WinDLL(str(path)) if os.name == 'nt' else c.CDLL(str(path))
            return collect(api)
    except Exception:
        return {**diagnostic('PCSC_UNAVAILABLE'), 'readers': [], 'complete': False}


def validate(value):
    from .diagnostics import MESSAGES, SUCCESS
    if (not isinstance(value, dict) or value.get('code') not in MESSAGES
            or type(value.get('ok')) is not bool or value['ok'] != (value['code'] in SUCCESS)
            or type(value.get('complete')) is not bool or not isinstance(value.get('readers'), list)
            or len(value['readers']) > MAX_READERS):
        raise ValueError
    readers = []
    names = set()
    for reader in value['readers']:
        if (not isinstance(reader, dict) or set(reader) != {'name', 'card_present', 'busy', 'available', 'error'}
                or not isinstance(reader['name'], str) or not reader['name'].isprintable()
                or len(reader['name']) > 256 or reader['name'] in names
                or reader['card_present'] is not None and type(reader['card_present']) is not bool
                or type(reader['busy']) is not bool or type(reader['available']) is not bool
                or reader['error'] not in (None, 'PCSC_QUERY_ERROR')):
            raise ValueError
        readers.append(reader); names.add(reader['name'])
    return {**diagnostic(value['code']), 'readers': readers, 'complete': value['complete']}
