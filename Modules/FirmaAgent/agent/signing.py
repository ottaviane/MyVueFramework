from io import BytesIO
from pypdf import PdfReader
def validate_pdf(data):
    if not data.startswith(b'%PDF-'): raise ValueError("Il file non è un PDF")
    r=PdfReader(BytesIO(data))
    if r.is_encrypted: raise ValueError("PDF cifrati non supportati")
    return r
def sign_pdf(data,pin,box=None,page=1,reason="Firma digitale",location=""):
    from .config import MODULE
    from pyhanko.sign import signers, fields
    from pyhanko.sign.pkcs11 import PKCS11Signer
    from pyhanko.pdf_utils.incremental_writer import IncrementalPdfFileWriter
    from pyhanko.pdf_utils import layout
    reader=validate_pdf(data)
    if page<1 or page>len(reader.pages): raise ValueError("Pagina inesistente")
    from .middleware.runtime import load_library
    lib=load_library(MODULE or None)
    token=next(iter(lib.get_tokens()),None)
    if token is None: raise RuntimeError("Token non presente")
    with token.open(user_pin=pin) as session:
        signer=PKCS11Signer(pkcs11_session=session,cert_label=None)
        source=BytesIO(data)
        writer=IncrementalPdfFileWriter(source)
        name="FirmaAgentSig"
        existing=set(fields.enumerate_sig_fields(writer,filled_status=None))
        i=1
        while any(name==item[0] for item in existing):
            name=f"FirmaAgentSig{i}";i+=1
        if box:
            x,y,w,h=[float(box[k]) for k in ("x","y","width","height")]
            if w<=0 or h<=0: raise ValueError("Dimensioni firma non valide")
            fields.append_signature_field(writer,fields.SigFieldSpec(sig_field_name=name,on_page=page-1,box=(x,y,x+w,y+h)))
        else:
            fields.append_signature_field(writer,fields.SigFieldSpec(sig_field_name=name))
        metadata=signers.PdfSignatureMetadata(field_name=name,reason=reason,location=location)
        pdf_signer=signers.PdfSigner(metadata,signer=signer)
        out=BytesIO()
        pdf_signer.sign_pdf(writer,output=out)
        return out.getvalue()
