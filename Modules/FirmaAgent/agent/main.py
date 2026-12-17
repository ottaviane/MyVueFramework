import asyncio
from contextlib import asynccontextmanager
import secrets

from fastapi import FastAPI, HTTPException, Request, UploadFile, File, Form
from fastapi.exceptions import RequestValidationError
from fastapi.responses import Response, FileResponse, JSONResponse
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel

from . import __version__
from .config import (HOST, PORT, MODULE, ALLOWED_HOSTS, LOCAL_ORIGINS,
                     ALLOWED_ORIGINS, MAX_BYTES, MAX_DEVICE_JOBS, BASE,
                     DEVICE_MONITOR, DEVICE_INTERVAL, DEVICE_TIMEOUT, PCSC_ENABLED)
from .devices.monitor import Monitor
from .identities.manager import IdentityManager
from .identities.diagnostics import IdentityError, diagnostic as identity_diagnostic
from .identities.api import router as identity_router
from .device_worker import DeviceWorker, DeviceBusy, DeviceClosed
from .security import BoundaryMiddleware, APIKeyMiddleware
from .token import inspect_token, certificates
from .signing import sign_pdf

KEY = secrets.token_urlsafe(32)


@asynccontextmanager
async def lifespan(app):
    app.state.devices = DeviceWorker(MAX_DEVICE_JOBS)
    app.state.token_snapshot = {"present": None, "tokens": []}
    app.state.monitor = Monitor(app.state.devices, enabled=DEVICE_MONITOR,
                                interval=DEVICE_INTERVAL, timeout=DEVICE_TIMEOUT, pcsc=PCSC_ENABLED)
    app.state.identities = IdentityManager()
    app.state.monitor.start()
    async def expire_contexts():
        while True:
            await asyncio.sleep(30)
            app.state.identities.expire()
    cleanup = asyncio.create_task(expire_contexts())
    try:
        yield
    finally:
        cleanup.cancel()
        await asyncio.gather(cleanup, return_exceptions=True)
        await app.state.monitor.stop()
        # shutdown aspetta la chiusura delle sessioni senza fermare l'event loop.
        await asyncio.to_thread(app.state.devices.close)
        app.state.identities.close()


def _token_snapshot():
    try:
        result = inspect_token()
        if "error" not in result:
            return result
    except Exception:
        pass
    # Non esporre percorsi locali o messaggi del middleware.
    message = ("Configurazione middleware non disponibile: verificare il registro locale o FIRMAAGENT_PKCS11."
               if not MODULE else "Dispositivo o middleware PKCS#11 non disponibile")
    return {"present": False, "tokens": [], "error": message}


async def token_state(req):
    try:
        result = await req.app.state.devices.run(_token_snapshot, idle_only=True)
        req.app.state.token_snapshot = result
        return result
    except DeviceBusy:
        return {**req.app.state.token_snapshot, "busy": True}
    except DeviceClosed:
        raise HTTPException(503, "Servizio in arresto") from None


async def device_operation(req, function, *args):
    operation = asyncio.create_task(req.app.state.devices.run(function, *args))

    async def disconnected():
        # Body già consumato dagli endpoint; non leggere durante il multipart.
        while True:
            if (await req.receive())["type"] == "http.disconnect":
                return

    disconnect = asyncio.create_task(disconnected())
    try:
        done, _ = await asyncio.wait((operation, disconnect), return_when=asyncio.FIRST_COMPLETED)
        if operation in done:
            return await operation
        # Il worker cancella solo lavori ancora in coda, mai una sessione attiva.
        raise HTTPException(499, "Richiesta annullata")
    except DeviceBusy:
        raise HTTPException(429, "Dispositivo occupato; riprovare", headers={"Retry-After": "1"}) from None
    except DeviceClosed:
        raise HTTPException(503, "Servizio in arresto") from None
    except IdentityError:
        raise
    except HTTPException:
        raise
    except Exception:
        raise HTTPException(400, "Operazione sul dispositivo non riuscita") from None
    finally:
        operation.cancel()
        disconnect.cancel()
        await asyncio.gather(operation, disconnect, return_exceptions=True)


class PIN(BaseModel):
    pin: str


def create_app():
    app = FastAPI(title="FirmaAgent", version=__version__, lifespan=lifespan)
    app.add_middleware(APIKeyMiddleware, key=KEY)
    app.add_middleware(CORSMiddleware, allow_origins=ALLOWED_ORIGINS,
                       allow_credentials=False, allow_methods=["GET", "POST"],
                       allow_headers=["Content-Type", "X-FirmaAgent-Key"])
    app.add_middleware(BoundaryMiddleware, allowed_hosts=ALLOWED_HOSTS,
                       allowed_origins=ALLOWED_ORIGINS, local_origins=LOCAL_ORIGINS)

    app.include_router(identity_router(device_operation))

    @app.exception_handler(IdentityError)
    async def identity_error(req, exc):
        return JSONResponse(identity_diagnostic(exc.code), status_code=400,
                            headers={'Cache-Control': 'no-store'})

    @app.exception_handler(RequestValidationError)
    async def invalid_request(req, exc):
        # Gli errori Pydantic possono includere il valore di input (anche il PIN).
        return JSONResponse({"detail": "Richiesta non valida"}, status_code=422)

    @app.get("/")
    async def home():
        return FileResponse(BASE / "web" / "index.html")

    @app.get("/api/status")
    async def status(req: Request):
        observed = await token_state(req)
        public = {key: observed[key] for key in ('present', 'busy', 'error') if key in observed}
        public['tokens'] = []  # I dettagli hardware richiedono la chiave API.
        return {"installed": True, "version": __version__, "token": public}

    @app.get("/api/token")
    async def token(req: Request):
        return await token_state(req)

    @app.post("/api/certificates")
    async def certs(body: PIN, req: Request):
        return {"certificates": await device_operation(req, certificates, body.pin)}

    @app.post("/api/sign")
    async def sign(req: Request, pdf: UploadFile = File(...), pin: str = Form(...),
                   page: int = Form(1), x: float | None = Form(None),
                   y: float | None = Form(None), width: float | None = Form(None),
                   height: float | None = Form(None)):
        try:
            data = await pdf.read(MAX_BYTES + 1)
        finally:
            await pdf.close()
        if len(data) > MAX_BYTES:
            raise HTTPException(413, "PDF troppo grande")
        box = {"x": x, "y": y, "width": width, "height": height} if all(
            value is not None for value in (x, y, width, height)) else None
        result = await device_operation(req, sign_pdf, data, pin, box, page)
        return Response(result, media_type="application/pdf", headers={
            "Content-Disposition": 'attachment; filename="firmato.pdf"',
            "Cache-Control": "no-store"})

    @app.get('/api/middleware/slots')
    async def slots(req: Request):
        data = req.app.state.monitor.snapshot()
        return JSONResponse({k: v for k, v in data.items() if k != 'devices'}, headers={'Cache-Control': 'no-store'})

    @app.get('/api/devices')
    async def devices(req: Request):
        data = req.app.state.monitor.snapshot()
        return JSONResponse({k: v for k, v in data.items() if k not in ('middlewares', 'readers', 'slots')},
                            headers={'Cache-Control': 'no-store'})

    @app.get('/api/devices/{device_id}')
    async def device(device_id: str, req: Request):
        for item in req.app.state.monitor.snapshot()['devices']:
            if item['id'] == device_id:
                return JSONResponse(item, headers={'Cache-Control': 'no-store'})
        raise HTTPException(404, 'Dispositivo non presente nel registro')

    @app.get('/api/device-monitor')
    async def monitor(req: Request):
        return req.app.state.monitor.status()

    @app.post('/api/device-monitor/refresh', status_code=202)
    async def refresh(req: Request):
        return req.app.state.monitor.request_refresh()

    @app.get('/api/device-monitor/diagnostics')
    async def monitor_diagnostics(req: Request):
        current = req.app.state.monitor
        return JSONResponse({'monitor': current.status(), 'diagnostics': current.diagnostics},
                            headers={'Cache-Control': 'no-store'})

    @app.get("/api/session-key")
    async def session_key(req: Request):
        origin = req.headers.get("origin")
        referers = req.headers.getlist("referer")
        if ((origin is not None and origin not in LOCAL_ORIGINS)
                or (referers and (len(referers) != 1 or referers[0] not in {
                    local + "/" for local in LOCAL_ORIGINS}))):
            raise HTTPException(403)
        return JSONResponse({"key": KEY}, headers={"Cache-Control": "no-store"})

    return app


app = create_app()


def run():
    import uvicorn
    uvicorn.run(app, host=HOST, port=PORT, access_log=False, proxy_headers=False, workers=1)


if __name__ == "__main__":
    run()
