# FirmaAgent 0.2 — direttive permanenti

Queste direttive valgono per la versione 0.2 e devono essere conservate anche in
tutte le successive versioni. Sono autonome e non richiedono la directory di lavoro storica.
Nel repository MFW rispettare anche le direttive applicabili degli antenati.

- FirmaAgent è un progetto autonomo, indipendente da applicazioni e framework
  esterni.
- Deve restare integrabile in futuro in MyVueFramework (MFW) come modulo
  opzionale, installabile anche successivamente al framework.
- Non implementare prematuramente l'integrazione MFW.
- Garantire la compatibilità architetturale Linux/Windows e dichiarare
  separatamente gli ambienti realmente collaudati.
- Separare motore di firma, gestione dei dispositivi, servizio API e interfaccia
  utente; mantenere il motore indipendente da MFW.
- Separare dipendenze di sviluppo e produzione.
- Garantire riproducibilità mediante versioni controllate delle dipendenze
  dirette e transitive, con lock riferiti a Python e piattaforma verificati.
- Non memorizzare o registrare PIN, password o altri segreti.
- Non esportare chiavi private dai dispositivi di firma.
- Non introdurre fallback che compromettano la sicurezza.
- Non eseguire operazioni privilegiate o installazioni di sistema senza
  esplicita autorizzazione.
- Non alterare funzionalità estranee alla fase autorizzata.
- Aggiornare contestualmente codice, test e documentazione.
- Mantenere aggiornati il versioning e `CHANGELOG.md`.
- Aggiornare obbligatoriamente `MFW_INTEGRATION.md` ogni volta che una modifica
  interessa futura integrazione, installazione, configurazione o distribuzione.
- Contrassegnare le informazioni non accertate e non formulare requisiti
  tecnici privi di verifica o decisione architetturale.

## Perimetro autorizzato — Fase 4C

Le Fasi 0–4B sono approvate. La 3B fisica resta parziale e sospesa, obbligatoria
prima della stabile. La Fase 4C autorizza la copia integrale del progetto nel
repository ufficiale MFW, la portabilità, la ricostruzione della venv dai lock,
tutti i test (incluse integrazioni SoftHSM2) e commit/push dedicati.
Versione applicativa invariata: 0.2.0.dev5. Collocazione: Modules/FirmaAgent/.
La copia pubblicata diventa il riferimento ufficiale delle attività successive.
Conservare integralmente le copie storiche 0.1 e 0.2, ambienti/cache compresi.

Non integrare FirmaAgent in installer, Doctor, Composer, provider, rotte, Vue,
Vite, autenticazione o dipendenze runtime MFW. Non modificare meccanismi di
installazione dei moduli. Il progetto rimane autonomo; installazione opzionale
MFW futura, senza integrazione funzionale già disponibile.

SoftHSM2 resta esclusivamente opzionale di sviluppo/collaudo; nessun fallback
alla firma software, nessun requisito runtime/MFW, nessun nuovo pacchetto OS.
Non toccare profili operativi, dispositivi reali o trust store OS. Dati del
laboratorio fuori repository; nessun PIN in file, log, argv o ambiente.
Mantenere consensi locali, fingerprint, worker seriale e sessioni per operazione.
Non dichiarare trust o qualificazione da sole estensioni, policy o QC Statements.

Ogni pubblicazione richiede revisione integrale dei file, anche storici: niente
segreti, dati personali, identificativi hardware superflui, ambienti o artefatti.
Verificare diritti di redistribuzione e preservare licenze terze. Le preferenze
personali degli strumenti Codex non fanno parte del runtime o della distribuzione.

Completata la Fase 4C, fermarsi. La Fase 5 (firma documentale PAdES) NON è
iniziata e richiede autorizzazione espressa; nessuna attività anticipata.
