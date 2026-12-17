"""Codici pubblici stabili: mai messaggi nativi, PIN o percorsi."""
MESSAGES = {
    'OK': 'Operazione completata.',
    'DEVICE_UNAVAILABLE': 'Dispositivo non disponibile o osservazione non aggiornata.',
    'DEVICE_REMOVED': 'Dispositivo rimosso durante l’operazione.',
    'CERTIFICATE_NOT_FOUND': 'Certificato non trovato nel contesto.',
    'CERTIFICATE_MALFORMED': 'Certificato X.509 non valido.',
    'CERTIFICATE_EXPIRED': 'Certificato scaduto.',
    'CERTIFICATE_NOT_YET_VALID': 'Certificato non ancora valido.',
    'USAGE_INCOMPATIBLE': 'Utilizzo dichiarato non compatibile con la firma.',
    'AUTH_REQUIRED': 'Autenticazione locale necessaria; nessun tentativo automatico.',
    'PIN_INCORRECT': 'PIN errato; nessun nuovo tentativo automatico.',
    'PIN_LOCKED': 'PIN bloccato.',
    'PIN_LAST_TRY': 'Il token segnala l’ultimo tentativo: serve autorizzazione esplicita.',
    'PIN_CHANGE_REQUIRED': 'Il token richiede inizializzazione o modifica del PIN.',
    'SESSION_INVALID': 'Sessione o stato di login non utilizzabile in modo esclusivo.',
    'PRIVATE_KEY_NOT_FOUND': 'Chiave privata non trovata dopo autenticazione.',
    'ASSOCIATION_AMBIGUOUS': 'Associazione ambigua: utilizzo impedito.',
    'KEY_UNUSABLE': 'Chiave non utilizzabile per la firma.',
    'KEY_INCOMPATIBLE': 'Tipo o parametri della chiave incompatibili.',
    'MATCH_NOT_VERIFIED': 'Corrispondenza crittografica non verificata.',
    'MATCH_FAILED': 'La chiave non corrisponde al certificato.',
    'UNSUPPORTED_ALGORITHM': 'Algoritmo o meccanismo non supportato.',
    'ATTRIBUTE_UNAVAILABLE': 'Attributi PKCS#11 non disponibili o non supportati.',
    'INVENTORY_TRUNCATED': 'Inventario incompleto: selezione impedita.',
    'DUPLICATE_CERTIFICATE': 'Più oggetti espongono lo stesso certificato.',
    'CONTEXT_INVALID': 'Contesto scaduto o invalidato: ripetere la selezione.',
    'SELECTION_REQUIRED': 'Selezione esplicita di certificato e chiave necessaria.',
    'MIDDLEWARE_UNAUTHORIZED': 'Middleware disabilitato o non autorizzato.',
    'MIDDLEWARE_CHANGED': 'Il middleware è cambiato: contesto invalidato.',
    'PROTECTED_PATH_UNAVAILABLE': 'Percorso di autenticazione protetto non dichiarato dal token.',
    'NATIVE_TIMEOUT': 'Tempo massimo dell’operazione superato.',
    'NATIVE_ERROR': 'Operazione PKCS#11 non riuscita.',
    'INVALID_REQUEST': 'Richiesta non valida.',
    'CONTEXT_LIMIT': 'Limite dei contesti attivi raggiunto.',
}


class IdentityError(RuntimeError):
    def __init__(self, code):
        self.code = code if code in MESSAGES else 'NATIVE_ERROR'
        super().__init__(MESSAGES[self.code])


def diagnostic(code):
    code = code if code in MESSAGES else 'NATIVE_ERROR'
    return {'code': code, 'message': MESSAGES[code]}


def exception_code(exc):
    if isinstance(exc, IdentityError): return exc.code
    return {'PinIncorrect': 'PIN_INCORRECT', 'PinInvalid': 'PIN_INCORRECT', 'PinLenRange': 'PIN_INCORRECT',
            'PinLocked': 'PIN_LOCKED', 'PinExpired': 'PIN_CHANGE_REQUIRED', 'UserPinNotInitialized': 'PIN_CHANGE_REQUIRED',
            'DeviceRemoved': 'DEVICE_REMOVED', 'TokenNotPresent': 'DEVICE_REMOVED',
            'SessionHandleInvalid': 'SESSION_INVALID', 'SessionClosed': 'SESSION_INVALID',
            'UserAlreadyLoggedIn': 'SESSION_INVALID', 'AnotherUserAlreadyLoggedIn': 'SESSION_INVALID',
            'MechanismInvalid': 'UNSUPPORTED_ALGORITHM', 'MechanismParamInvalid': 'UNSUPPORTED_ALGORITHM'}.get(type(exc).__name__, 'NATIVE_ERROR')
