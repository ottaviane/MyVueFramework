import os
from pathlib import Path

from .security import canonical_origin

BASE = Path(__file__).resolve().parent.parent
HOST = "127.0.0.1"
PORT = int(os.getenv("FIRMAAGENT_PORT", "18765"))
if not 1 <= PORT <= 65535:
    raise ValueError("FIRMAAGENT_PORT deve essere compresa fra 1 e 65535")
MODULE = os.getenv("FIRMAAGENT_PKCS11", "")
ALLOWED_HOSTS = tuple(
    authority
    for host in ("127.0.0.1", "localhost")
    for authority in ((host, f"{host}:80") if PORT == 80 else (f"{host}:{PORT}",))
)
LOCAL_ORIGINS = frozenset(canonical_origin(f"http://{authority}")
                          for authority in ALLOWED_HOSTS if not authority.endswith(":80"))
_external = os.getenv("FIRMAAGENT_ORIGINS", "")
try:
    EXTERNAL_ORIGINS = frozenset(canonical_origin(item.strip()) for item in _external.split(",")) if _external else frozenset()
except ValueError:
    raise ValueError("FIRMAAGENT_ORIGINS deve contenere origini HTTP(S) canoniche esplicite") from None
ALLOWED_ORIGINS = sorted(LOCAL_ORIGINS | EXTERNAL_ORIGINS)
MAX_BYTES = 30 * 1024 * 1024
# Un solo dispositivo alla volta; il limite comprende il lavoro attivo.
MAX_DEVICE_JOBS = 8

# Monitoraggio opzionale; valori invalidi impediscono un avvio ambiguo.
def _switch(name, default='1'):
    value = os.getenv(name, default)
    if value not in ('0', '1'):
        raise ValueError(f'{name} deve essere 0 oppure 1')
    return value == '1'


def _duration(name, default, minimum, maximum):
    value = float(os.getenv(name, default))
    if not minimum <= value <= maximum:
        raise ValueError(f'{name} fuori intervallo')
    return value


DEVICE_MONITOR = _switch('FIRMAAGENT_DEVICE_MONITOR')
DEVICE_INTERVAL = _duration('FIRMAAGENT_DEVICE_INTERVAL', '5', 1, 3600)
DEVICE_TIMEOUT = _duration('FIRMAAGENT_DEVICE_TIMEOUT', '5', .1, 60)
PCSC_ENABLED = _switch('FIRMAAGENT_PCSC')
