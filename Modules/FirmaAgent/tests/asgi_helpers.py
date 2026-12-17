"""Client ASGI di test, senza nuove dipendenze o trasporti simulati opachi."""

import asyncio
from dataclasses import dataclass
import json
from io import BytesIO

from pypdf import PdfWriter

from agent.config import PORT
from agent.main import KEY


@dataclass
class Reply:
    status: int
    headers: dict
    body: bytes

    def json(self):
        return json.loads(self.body)


async def call(app, path='/api/status', *, method='GET', headers=None, body=b'', disconnect=None):
    raw_headers = [(b'host', f'127.0.0.1:{PORT}'.encode())] if headers is None else list(headers)
    scope = {'type': 'http', 'asgi': {'version': '3.0', 'spec_version': '2.4'},
             'http_version': '1.1', 'method': method, 'scheme': 'http',
             'path': path, 'raw_path': path.encode(), 'query_string': b'',
             'root_path': '', 'headers': raw_headers, 'client': ('127.0.0.1', 12345),
             'server': ('127.0.0.1', PORT)}
    delivered = False
    sent = []

    async def receive():
        nonlocal delivered
        if not delivered:
            delivered = True
            return {'type': 'http.request', 'body': body, 'more_body': False}
        if disconnect is not None:
            await disconnect.wait()
            return {'type': 'http.disconnect'}
        await asyncio.Future()

    async def send(message):
        sent.append(message)

    await app(scope, receive, send)
    start = next(message for message in sent if message['type'] == 'http.response.start')
    return Reply(start['status'], {key.decode(): value.decode() for key, value in start['headers']},
                 b''.join(message.get('body', b'') for message in sent if message['type'] == 'http.response.body'))


def headers(*extra, authenticated=False):
    result = [(b'host', f'127.0.0.1:{PORT}'.encode())]
    if authenticated:
        result.append((b'x-firmaagent-key', KEY.encode()))
    return result + list(extra)


def pdf_bytes():
    writer = PdfWriter()
    writer.add_blank_page(width=595, height=842)
    output = BytesIO()
    writer.write(output)
    return output.getvalue()


def multipart(pin='synthetic-test-pin', pdf=None, page='1'):
    boundary = b'FirmaAgentTestBoundary'
    data = b''
    for name, value in [('pin', pin), ('page', page)]:
        data += b'--' + boundary + b'\r\nContent-Disposition: form-data; name="' + name.encode() + b'"\r\n\r\n' + value.encode() + b'\r\n'
    data += (b'--' + boundary + b'\r\nContent-Disposition: form-data; name="pdf"; filename="test.pdf"\r\n'
             b'Content-Type: application/pdf\r\n\r\n' + (pdf_bytes() if pdf is None else pdf)
             + b'\r\n--' + boundary + b'--\r\n')
    return data, (b'content-type', b'multipart/form-data; boundary=' + boundary)


async def sign(app, *, pin='synthetic-test-pin', disconnect=None):
    body, content_type = multipart(pin)
    return await call(app, '/api/sign', method='POST',
                      headers=headers(content_type, authenticated=True), body=body,
                      disconnect=disconnect)
