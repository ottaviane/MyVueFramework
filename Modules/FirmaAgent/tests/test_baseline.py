"""Collaudo HTTP della baseline senza middleware o dispositivi reali.

Gli esiti modificati dalla Fase 1 sono espliciti: Origin locale accettata,
versione di sviluppo corrente ed errori del middleware depurati dai dettagli interni.
"""

from contextlib import contextmanager
from io import BytesIO
import json
import os
from pathlib import Path
import socket
import subprocess
import sys
import tempfile
import time
from urllib.error import HTTPError, URLError
from urllib.request import build_opener, ProxyHandler, Request

import pytest
from pypdf import PdfWriter

from agent import __version__
from agent.signing import validate_pdf


ROOT = Path(__file__).resolve().parents[1]
HTTP = build_opener(ProxyHandler({}))


def request(base, path, *, headers=None, data=None, method=None):
    req = Request(base + path, headers=headers or {}, data=data, method=method)
    try:
        response = HTTP.open(req, timeout=3)
    except HTTPError as exc:
        response = exc
    with response:
        payload = response.read()
        if "application/json" in response.headers.get("Content-Type", ""):
            payload = json.loads(payload)
        return response.status, payload


@contextmanager
def running_agent(root, *, port=None):
    with socket.socket() as sock:
        sock.setsockopt(socket.SOL_SOCKET, socket.SO_REUSEADDR, 1)
        sock.bind(("127.0.0.1", port or 0))
        port = sock.getsockname()[1]
    env = os.environ.copy()
    env.update(
        FIRMAAGENT_PORT=str(port),
        FIRMAAGENT_PKCS11="",
        FIRMAAGENT_ORIGINS="",
        PYTHONDONTWRITEBYTECODE="1",
    )
    base = f"http://127.0.0.1:{port}"
    with tempfile.TemporaryFile() as logs, tempfile.TemporaryDirectory(prefix="firmaagent-http-profile-") as profile:
        env["FIRMAAGENT_CONFIG_DIR"] = profile
        process = subprocess.Popen(
            [sys.executable, "run.py"],
            cwd=root,
            env=env,
            stdout=subprocess.DEVNULL,
            stderr=logs,
        )
        try:
            deadline = time.monotonic() + 15
            while time.monotonic() < deadline:
                if process.poll() is not None:
                    logs.seek(0)
                    pytest.fail(f"Avvio fallito: {logs.read().decode()}")
                try:
                    if request(base, "/api/status")[0] == 200:
                        break
                except (URLError, TimeoutError, ConnectionError):
                    pass
                time.sleep(0.05)
            else:
                pytest.fail("Servizio non disponibile entro 15 secondi")
            yield base
        finally:
            if process.poll() is None:
                process.terminate()
            try:
                process.wait(timeout=5)
            except subprocess.TimeoutExpired:
                process.kill()
                process.wait(timeout=5)


@pytest.fixture(scope="module")
def agent_url():
    with running_agent(ROOT) as base:
        yield base


@pytest.fixture(scope="module")
def reference_contract():
    # Cattura reale 0.1 documentata in fixtures/README.md: nessuna dipendenza
    # dalla disposizione del workspace originario o dalle sue risorse private.
    return json.loads((ROOT / "tests/fixtures/http_baseline_01.json").read_text())["cases"]


def test_rejects_non_pdf():
    with pytest.raises(ValueError, match="non è un PDF"):
        validate_pdf(b"not a PDF")


def test_rejects_encrypted_pdf():
    writer = PdfWriter()
    writer.add_blank_page(width=595, height=842)
    writer.encrypt("test-only")
    data = BytesIO()
    writer.write(data)
    with pytest.raises(ValueError, match="cifrati non supportati"):
        validate_pdf(data.getvalue())


def test_home_and_version(agent_url):
    code, html = request(agent_url, "/")
    assert code == 200
    assert b"FirmaAgent 0.2" in html
    code, state = request(agent_url, "/api/status")
    assert code == 200
    assert state["version"] == __version__ == "0.2.0.dev5"
    assert state["installed"] is True
    assert state["token"]["present"] is False
    assert "FIRMAAGENT_PKCS11" in state["token"]["error"]


def test_openapi_contract(agent_url):
    code, schema = request(agent_url, "/openapi.json")
    assert code == 200
    assert schema["info"]["version"] == __version__
    assert set(schema["paths"]) == {
        "/", "/api/status", "/api/token", "/api/certificates",
        "/api/sign", "/api/session-key", '/api/middleware/slots', '/api/devices',
        '/api/devices/{device_id}', '/api/device-monitor', '/api/device-monitor/refresh',
        '/api/device-monitor/diagnostics',
        '/api/identity-contexts', '/api/devices/{device_id}/certificates',
        '/api/identity-contexts/{context_id}', '/api/identity-contexts/{context_id}/certificates/{certificate_id}',
        '/api/identity-contexts/{context_id}/authenticate', '/api/identity-contexts/{context_id}/verify-key',
        '/api/identity-contexts/{context_id}/select', '/api/identity-contexts/{context_id}/validate',
        '/api/identity-contexts/{context_id}/diagnostics', '/api/identity-contexts/{context_id}/close',
    }


@pytest.mark.parametrize("key", [None, "invalid-test-key"])
def test_token_requires_session_key(agent_url, key):
    headers = {} if key is None else {"X-FirmaAgent-Key": key}
    assert request(agent_url, "/api/token", headers=headers)[0] == 401


def test_token_with_local_session_key(agent_url):
    code, session = request(agent_url, "/api/session-key")
    assert code == 200
    assert isinstance(session["key"], str) and len(session["key"]) >= 32
    code, token = request(
        agent_url, "/api/token", headers={"X-FirmaAgent-Key": session["key"]}
    )
    assert code == 200
    assert token["present"] is False
    assert "FIRMAAGENT_PKCS11" in token["error"]


@pytest.mark.parametrize(
    "headers",
    [
        {"Origin": "https://example.invalid"},
        {"Origin": "http://localhost:8000"},
        {"Referer": "https://example.invalid/"},
    ],
)
def test_session_key_restrictions(agent_url, headers):
    assert request(agent_url, "/api/session-key", headers=headers)[0] == 403


def test_local_origin_accepted(agent_url):
    _, session = request(agent_url, "/api/session-key")
    code, body = request(
        agent_url,
        "/api/token",
        headers={
            "Origin": agent_url,
            "Content-Type": "application/json",
            "X-FirmaAgent-Key": session["key"],
        },
    )
    assert code == 200
    assert body["present"] is False


@pytest.mark.parametrize(
    "path,headers,data",
    [
        ("/api/status", {}, None),
        ("/api/token", {}, None),
        ("/api/session-key", {"Origin": "https://example.invalid"}, None),
        ("/api/certificates", {"Content-Type": "application/json"}, b'{"pin":"test-only"}'),
    ],
)
def test_matches_original_http_baseline(agent_url, reference_contract, path, headers, data):
    candidate_code, candidate = request(agent_url, path, headers=headers, data=data)
    case = next(c for c in reference_contract if c["path"] == path
                and c["headers"] == headers
                and c["data"] == (data.decode() if data is not None else None))
    reference_code = case["status"]
    reference = json.loads(json.dumps(case["body"]))
    assert candidate_code == reference_code
    if path == "/api/session-key":
        # Rifiuto anticipato del confine Origin, prima del routing, in Fase 1.
        assert isinstance(candidate["detail"], str)
        assert isinstance(reference["detail"], str)
        return
    if path == "/api/status":
        assert candidate.pop("version") == __version__
        assert reference.pop("version") == "0.1.0"
        # La Fase 1 conserva lo stato ma non espone messaggi interni del driver.
        assert isinstance(candidate["token"].pop("error"), str)
        assert isinstance(reference["token"].pop("error"), str)
    assert candidate == reference
