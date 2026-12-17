from .config import MODULE
def _lib():
    from .middleware.runtime import load_library
    return load_library(MODULE or None)
def inspect_token():
    try:
        lib=_lib()
        slots=list(lib.get_slots(token_present=True))
        if not slots: return {"present":False,"tokens":[]}
        tokens=[]
        for slot in slots:
            t=slot.get_token()
            tokens.append({"label":str(t.label).strip(),"serial":str(t.serial).strip(),"manufacturer":str(t.manufacturer_id).strip()})
        return {"present":True,"tokens":tokens}
    except Exception as exc:
        return {"present":False,"tokens":[],"error":str(exc)}
def certificates(pin):
    # Il vecchio endpoint provava lo stesso PIN su tutti i token. La gestione
    # 4B richiede un dispositivo/contesto esplicito, senza tentativi impliciti.
    from .identities.diagnostics import IdentityError
    raise IdentityError('SELECTION_REQUIRED')
