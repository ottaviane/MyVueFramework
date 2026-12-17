from datetime import datetime, timezone

MESSAGES = {
    'OK': 'Rilevamento completato.',
    'NO_AUTHORIZED_MIDDLEWARE': 'Nessun middleware abilitato e autorizzato; rilevamento dei token non attivo.',
    'NO_MIDDLEWARE': 'Nessun middleware disponibile per il rilevamento.',
    'PCSC_READY': 'Stato PC/SC acquisito.',
    'NO_READERS': 'Nessun lettore PC/SC disponibile.',
    'PCSC_DISABLED': 'Rilevamento PC/SC opzionale disabilitato.',
    'PCSC_UNAVAILABLE': 'Libreria PC/SC di sistema non disponibile o non attestabile.',
    'PCSC_SERVICE_UNAVAILABLE': 'Servizio PC/SC non disponibile.',
    'PCSC_QUERY_ERROR': 'Stato PC/SC non aggiornabile.',
    'TOKEN_UNREADABLE': 'Informazioni del token non aggiornabili.',
    'SLOT_UNREADABLE': 'Informazioni dello slot non aggiornabili.',
    'IDENTITY_EPHEMERAL': 'Identità priva di seriale: limitata alla presenza continua osservata.',
    'DUPLICATE_SERIAL': 'Seriale dichiarato duplicato: identità separata per slot/middleware.',
    'UNKNOWN_CATEGORY': 'Dati insufficienti per una classificazione più specifica.',
    'READER_UNCONFIRMED': 'Associazione a un lettore PC/SC non accertata.',
    'BUSY': 'Worker o lettore occupato: rilevamento differito.',
    'BACKOFF': 'Nuovo tentativo differito dopo errore temporaneo.',
    'TRUNCATED': 'Limite di rilevamento raggiunto; snapshot incompleto.',
    'NOT_UPDATED': 'Stato corrente non accertabile; conservata l’ultima osservazione.',
    'NOT_CONFIGURED': 'Middleware non più configurato.',
    'SERVICE_UNAVAILABLE': 'Servizio locale non disponibile.',
    'HISTORY_ERROR': 'Registro delle identità non disponibile.',
    'MONITOR_ERROR': 'Rilevamento non completato.',
}
SUCCESS = {'OK', 'PCSC_READY', 'NO_READERS'}


def diagnostic(code, **details):
    return {'code': code, 'message': MESSAGES[code], 'ok': code in SUCCESS,
            'checked_at': datetime.now(timezone.utc).isoformat(), **details}


def safe_diagnostic(value):
    from ..middleware.diagnostics import MESSAGES as middleware_messages, diagnostic as mw_diagnostic
    code = value.get('code') if isinstance(value, dict) else None
    if code in MESSAGES:
        return diagnostic(code)
    if code in middleware_messages:
        return mw_diagnostic(code)
    return diagnostic('MONITOR_ERROR')
