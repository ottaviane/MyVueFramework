# Manifesto completo di pubblicazione — Fase 4C

FirmaAgent 0.2.0.dev5, repository MyVueFramework, directory Modules/FirmaAgent.
Percorsi relativi alla radice del modulo. Tutti gli 85 file distribuibili della
sorgente 0.2 sono presenti; nessuna eliminazione. Non sono inclusi venv, cache,
artefatti, log, configurazioni personali o materiale crittografico generato.
Le differenze documentali rimuovono i percorsi personali e precisano il contesto
storico; l'unico adattamento Python riguarda la fixture del confronto HTTP 0.1.

**91 file complessivi: 70 identici, 15 adattati, 6 nuovi.**

| File | Trasferimento |
| --- | --- |
| `.gitignore` | Adattato per pubblicazione/portabilità |
| `AGENTS.md` | Adattato per pubblicazione/portabilità |
| `CHANGELOG.md` | Adattato per pubblicazione/portabilità |
| `LICENSE` | Nuovo |
| `MFW_INTEGRATION.md` | Adattato per pubblicazione/portabilità |
| `README.md` | Adattato per pubblicazione/portabilità |
| `agent/__init__.py` | Identico alla sorgente |
| `agent/config.py` | Identico alla sorgente |
| `agent/device_worker.py` | Identico alla sorgente |
| `agent/devices/__init__.py` | Identico alla sorgente |
| `agent/devices/backend.py` | Identico alla sorgente |
| `agent/devices/cli.py` | Identico alla sorgente |
| `agent/devices/diagnostics.py` | Identico alla sorgente |
| `agent/devices/history.py` | Identico alla sorgente |
| `agent/devices/inventory.py` | Identico alla sorgente |
| `agent/devices/model.py` | Identico alla sorgente |
| `agent/devices/monitor.py` | Identico alla sorgente |
| `agent/devices/pcsc.py` | Identico alla sorgente |
| `agent/identities/__init__.py` | Identico alla sorgente |
| `agent/identities/api.py` | Identico alla sorgente |
| `agent/identities/association.py` | Identico alla sorgente |
| `agent/identities/cli.py` | Identico alla sorgente |
| `agent/identities/diagnostics.py` | Identico alla sorgente |
| `agent/identities/manager.py` | Identico alla sorgente |
| `agent/identities/native.py` | Identico alla sorgente |
| `agent/identities/probe.py` | Identico alla sorgente |
| `agent/identities/x509.py` | Identico alla sorgente |
| `agent/main.py` | Identico alla sorgente |
| `agent/middleware/__init__.py` | Identico alla sorgente |
| `agent/middleware/__main__.py` | Identico alla sorgente |
| `agent/middleware/catalog.json` | Identico alla sorgente |
| `agent/middleware/diagnostics.py` | Identico alla sorgente |
| `agent/middleware/inspection.py` | Identico alla sorgente |
| `agent/middleware/platforms.py` | Identico alla sorgente |
| `agent/middleware/probe.py` | Identico alla sorgente |
| `agent/middleware/registry.py` | Identico alla sorgente |
| `agent/middleware/runtime.py` | Identico alla sorgente |
| `agent/middleware/storage.py` | Identico alla sorgente |
| `agent/security.py` | Identico alla sorgente |
| `agent/signing.py` | Identico alla sorgente |
| `agent/token.py` | Identico alla sorgente |
| `docs/BASELINE_01.sha256` | Identico alla sorgente |
| `docs/BASELINE_PHASE0.md` | Adattato per pubblicazione/portabilità |
| `docs/DEVELOPMENT_SETUP.md` | Nuovo |
| `docs/PHASE1.md` | Adattato per pubblicazione/portabilità |
| `docs/PHASE2.md` | Adattato per pubblicazione/portabilità |
| `docs/PHASE3.md` | Adattato per pubblicazione/portabilità |
| `docs/PHASE3_HARDWARE_REPORT.md` | Adattato per pubblicazione/portabilità |
| `docs/PHASE3_HARDWARE_TEST.md` | Adattato per pubblicazione/portabilità |
| `docs/PHASE4A.md` | Adattato per pubblicazione/portabilità |
| `docs/PHASE4B.md` | Adattato per pubblicazione/portabilità |
| `docs/PHASE4C.md` | Nuovo |
| `docs/PUBLICATION_MANIFEST.md` | Nuovo |
| `docs/SOFTHSM_LAB.md` | Adattato per pubblicazione/portabilità |
| `packaging/build_windows.bat` | Identico alla sorgente |
| `requirements-dev.in` | Identico alla sorgente |
| `requirements-dev.lock` | Identico alla sorgente |
| `requirements-dev.txt` | Identico alla sorgente |
| `requirements.in` | Identico alla sorgente |
| `requirements.lock` | Identico alla sorgente |
| `requirements.txt` | Identico alla sorgente |
| `run.py` | Identico alla sorgente |
| `start_linux.sh` | Identico alla sorgente |
| `start_windows.bat` | Identico alla sorgente |
| `tests/asgi_helpers.py` | Identico alla sorgente |
| `tests/conftest.py` | Identico alla sorgente |
| `tests/fixtures/README.md` | Nuovo |
| `tests/fixtures/http_baseline_01.json` | Nuovo |
| `tests/lab/softhsm/_identity_fixtures.py` | Identico alla sorgente |
| `tests/lab/softhsm/_worker.py` | Identico alla sorgente |
| `tests/lab/softhsm/lab.py` | Identico alla sorgente |
| `tests/test_baseline.py` | Adattato per pubblicazione/portabilità |
| `tests/test_basic.py` | Identico alla sorgente |
| `tests/test_device_worker.py` | Identico alla sorgente |
| `tests/test_devices_api_cli.py` | Identico alla sorgente |
| `tests/test_devices_history_backend.py` | Identico alla sorgente |
| `tests/test_devices_model.py` | Identico alla sorgente |
| `tests/test_devices_monitor.py` | Identico alla sorgente |
| `tests/test_devices_pcsc_probe.py` | Identico alla sorgente |
| `tests/test_http_security.py` | Identico alla sorgente |
| `tests/test_identities.py` | Identico alla sorgente |
| `tests/test_identities_api.py` | Identico alla sorgente |
| `tests/test_identities_softhsm.py` | Identico alla sorgente |
| `tests/test_middleware_cli.py` | Identico alla sorgente |
| `tests/test_middleware_probe.py` | Identico alla sorgente |
| `tests/test_middleware_registry.py` | Identico alla sorgente |
| `tests/test_middleware_runtime.py` | Identico alla sorgente |
| `tests/test_phase4_monitor.py` | Identico alla sorgente |
| `tests/test_security.py` | Identico alla sorgente |
| `tests/test_softhsm_lab.py` | Identico alla sorgente |
| `web/index.html` | Identico alla sorgente |
