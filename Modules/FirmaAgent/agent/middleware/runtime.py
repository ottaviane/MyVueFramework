"""Unico punto di caricamento operativo, chiamato dal worker della Fase 1."""
from pathlib import Path
import threading

from .diagnostics import MiddlewareError, SUCCESS
from .inspection import fingerprint
from .platforms import dll_search
from .registry import Registry

_lock = threading.Lock()
_loaded = None


def load_library(legacy=None):
    global _loaded
    with _lock:
        registry = Registry()
        entry = registry.select(legacy)
        identity = entry['approval']
        if _loaded is not None:
            old_id, old_identity, library, dll_handle = _loaded
            if old_id != entry['id'] or old_identity != identity:
                raise MiddlewareError('RESTART_REQUIRED')
            return library
        # La prima inizializzazione è sempre provata fuori processo; nessun
        # fallback automatico ad altre librerie dopo un fallimento.
        result = registry.check(entry['id'])
        if result['code'] not in SUCCESS:
            raise MiddlewareError(result['code'])
        current = registry.select(legacy)
        if current['id'] != entry['id'] or current['approval'] != identity or fingerprint(entry['path']) != identity:
            raise MiddlewareError('CHANGED')
        handle = dll_search(Path(entry['path']))
        handle.__enter__()
        try:
            import pkcs11
            library = pkcs11.lib(entry['path'])
        except BaseException:
            handle.__exit__(*__import__('sys').exc_info())
            raise
        # Il mapping non viene scaricato a caldo: ctypes/PKCS#11 possono mantenere
        # riferimenti nativi. Cambi di libreria richiedono il riavvio del processo.
        _loaded = (entry['id'], identity, library, handle)
        return library
