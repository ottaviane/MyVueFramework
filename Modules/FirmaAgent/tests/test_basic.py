from io import BytesIO
from pypdf import PdfWriter
from agent.signing import validate_pdf
def test_pdf():
    w=PdfWriter();w.add_blank_page(width=595,height=842);b=BytesIO();w.write(b)
    assert len(validate_pdf(b.getvalue()).pages)==1
