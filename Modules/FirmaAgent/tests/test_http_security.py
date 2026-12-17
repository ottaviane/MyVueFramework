"""HTTP reale su loopback: nessun mock del servizio o del trasporto."""

import pytest

from test_baseline import ROOT, request, running_agent


@pytest.fixture(scope="module")
def local_service():
    with running_agent(ROOT, port=18765) as base:
        code, session = request(base, "/api/session-key")
        assert code == 200
        yield base, session["key"]


def test_local_ui_and_origin_on_default_port(local_service):
    base, key = local_service
    assert request(base, "/")[0] == 200
    assert request(base, "/api/token", headers={
        "Origin": base, "X-FirmaAgent-Key": key})[0] == 200


@pytest.mark.parametrize("origin", ["null", "https://untrusted.example", "http://localhost:8000"])
def test_untrusted_origins_rejected_over_http(local_service, origin):
    base, key = local_service
    assert request(base, "/api/token", headers={
        "Origin": origin, "X-FirmaAgent-Key": key})[0] == 403


def test_dns_rebinding_host_rejected_over_http(local_service):
    base, key = local_service
    assert request(base, "/api/token", headers={
        "Host": "rebound.example:18765", "X-Forwarded-Host": "localhost:18765",
        "X-FirmaAgent-Key": key})[0] == 400


@pytest.mark.parametrize("origin,expected", [
    ("http://127.0.0.1:18765", 200), ("https://untrusted.example", 403)])
def test_cors_preflight_over_http(local_service, origin, expected):
    base, _ = local_service
    assert request(base, "/api/sign", method="OPTIONS", headers={
        "Origin": origin, "Access-Control-Request-Method": "POST",
        "Access-Control-Request-Headers": "Content-Type,X-FirmaAgent-Key"})[0] == expected


def test_api_authentication_preserved_over_http(local_service):
    base, _ = local_service
    assert request(base, "/api/token", headers={"Origin": base})[0] == 401
    assert request(base, "/api/token", headers={
        "Origin": base, "X-FirmaAgent-Key": "invalid-test"})[0] == 401
