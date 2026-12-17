"""Codici stabili, senza percorsi o eccezioni native nei messaggi."""
from datetime import datetime, timezone

MESSAGES = {
    'NOT_INSTALLED': 'Nessun middleware individuato.',
    'LIBRARY_NOT_FOUND': 'Libreria non trovata.',
    'PATH_INVALID': 'Percorso non valido o file non regolare.',
    'PATH_UNTRUSTED': 'Percorso o permessi non attendibili.',
    'UNAUTHORIZED': 'Caricamento non autorizzato per questa impronta.',
    'DISABLED': 'Middleware disabilitato.',
    'ARCH_INCOMPATIBLE': 'Piattaforma o architettura incompatibile.',
    'INVALID_BINARY': 'Formato della libreria non riconosciuto.',
    'DEPENDENCY_MISSING': 'Dipendenza nativa non trovata.',
    'NATIVE_LOAD_ERROR': 'Il caricatore nativo ha rifiutato la libreria.',
    'NOT_PKCS11': 'La libreria non espone l’interfaccia PKCS#11 richiesta.',
    'INIT_ERROR': 'Inizializzazione o interrogazione PKCS#11 non riuscita.',
    'INIT_TIMEOUT': 'Tempo massimo della verifica superato.',
    'PROBE_CRASH': 'Il sottoprocesso di verifica è terminato anormalmente.',
    'PROBE_PROTOCOL_ERROR': 'Risultato della verifica non valido.',
    'INITIALIZED': 'Middleware correttamente inizializzato.',
    'NO_DEVICES': 'Middleware inizializzato; nessuno slot con token presente.',
    'CHANGED': 'La libreria è cambiata; occorre una nuova autorizzazione.',
    'RESTART_REQUIRED': 'Riavviare l’agente prima di cambiare libreria caricata.',
    'CONFIG_INVALID': 'Configurazione middleware non valida.',
    'CONFIG_LOCKED': 'Configurazione in uso; riprovare.',
    'UNSUPPORTED_PLATFORM': 'Piattaforma non supportata.',
    'NOT_CHECKED': 'Verifica nativa non eseguita.'
}
SUCCESS = frozenset({'INITIALIZED', 'NO_DEVICES'})


def diagnostic(code, **details):
    if code not in MESSAGES:
        code = 'PROBE_PROTOCOL_ERROR'
    return {'code': code, 'message': MESSAGES[code], 'ok': code in SUCCESS,
            'checked_at': datetime.now(timezone.utc).isoformat(), **details}


class MiddlewareError(RuntimeError):
    def __init__(self, code):
        self.code = code
        super().__init__(MESSAGES[code])
