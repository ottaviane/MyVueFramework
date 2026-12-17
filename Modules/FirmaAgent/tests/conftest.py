"""Il laboratorio SoftHSM2 è sempre opt-in: escluso non significa superato."""
import pytest


def pytest_addoption(parser):
    parser.addoption('--softhsm', action='store_true', default=False,
                     help='Esegue integrazioni native opzionali con SoftHSM2 già installato')


def pytest_configure(config):
    config.addinivalue_line('markers', 'softhsm: integrazione reale opzionale SoftHSM2, nessun dispositivo fisico')


def pytest_collection_modifyitems(config, items):
    if not config.getoption('--softhsm'):
        skip = pytest.mark.skip(reason='Integrazione SoftHSM2 esclusa: abilitare --softhsm dopo installazione autorizzata')
        for item in items:
            if 'softhsm' in item.keywords: item.add_marker(skip)
