# FirmaAgent 0.2 — verbale del collaudo hardware parziale 3B

> Resoconto storico: versioni, percorsi relativi e autorizzazioni descrivono quella fase.
> Per la collocazione ufficiale e i comandi correnti vedere [DEVELOPMENT_SETUP.md](DEVELOPMENT_SETUP.md).

Data del collaudo: **17/12/2026**. Esecutore: **utente**.
Fonte: risultati e osservazioni forniti dall'utente nella richiesta Fase 4A;
non sono nuovi collaudi eseguiti da Codex e non vengono attribuiti log aggiuntivi.
Versione interessata: 0.2.0.dev3. Ambiente: Linux, OpenSC 0.25,
lettore bit4id miniLector-EVO, smart card temporaneamente indisponibile.

| ID | Prova | Esito |
| --- | --- | --- |
| T00 | Verifica prerequisiti Linux | SUPERATO |
| T00B | Autorizzazione e inizializzazione OpenSC 0.25 | SUPERATO |
| T01 | Avvio senza lettore | NON COMPLETATO |
| T02 | Rilevamento lettore bit4id miniLector-EVO senza carta | SUPERATO |
| T03 | Inserimento smart card | SOSPESO |
| T04 | Identificazione token | SOSPESO |
| T05 | Estrazione smart card | SOSPESO |
| T06 | Scollegamento fisico lettore | SUPERATO |
| T07A | Ricollegamento lettore senza riavvio | SUPERATO |
| T07B | Reinserimento smart card | SOSPESO |
| T08 | Dispositivi multipli | SOSPESO |
| T09 | Diagnostica | PARZIALE |
| T10 | Arresto e riavvio | PARZIALE |

## Osservazioni reali riferite dall'utente

Verificati riconoscimento del lettore e associazione nome PC/SC–slot OpenSC;
slot EMPTY → REMOVED → EMPTY, lettore AVAILABLE → REMOVED → AVAILABLE senza
riavviare il servizio. ID del lettore e dello slot conservati nel ricollegamento,
così come first_seen. Monitor operativo fino ad almeno **422 generazioni**.

Verificato l'arresto: servizio fermo, porta 18765 libera e CLI con
SERVICE_UNAVAILABLE. **Non verificati** eventuali processi figli residui e il
successivo riavvio; T10 resta pertanto parziale. T01 non viene assimilato a una
prova di scollegamento durante esecuzione. Nessuna prova sulla carta è superata
per inferenza dal corretto riconoscimento del lettore.

## Anomalie osservate e seguito in Fase 4A

1. Monitor costantemente DEGRADED/last_reason=NOT_UPDATED pur con OpenSC e
   PC/SC operativi. GNOME Keyring e p11-kit Trust erano abilitati ma non
   autorizzati. Causa nel codice 3A: ogni esito `ok=false`, comprese esclusioni
   intenzionali dal caricamento, incrementava il degrado aggregato; NOT_UPDATED
   nascondeva il motivo concreto. Correzione 4A: middleware disabilitati/non
   approvati esclusi dal calcolo dei guasti, mantenendo diagnostica e divieto
   di caricamento; guasti dei provider approvati e problemi PC/SC restano
   espliciti. BUSY è rinvio, non prova di guasto.
2. Lettore rimosso con present=false, available=true, state=REMOVED,
   stale=false. `available` indica disponibilità operativa corrente; il ramo di
   rimozione non ne azzerava il valore. Correzione 4A: available=false alla
   rimozione, senza rinominare/eliminare il campo. Alla riconnessione torna true
   solo con osservazione positiva, conservando identità e first_seen.

Le regressioni sono automatizzate con provider simulati; la verifica fisica
post-correzione resta da annotare nel futuro seguito del collaudo 3B.

## Stato della fase e decisione autorizzativa

**3A approvata. 3B parzialmente completata e sospesa** per indisponibilità della
smart card. L'utente autorizza espressamente la prosecuzione con il laboratorio
virtuale Fase 4A, in deroga al precedente blocco. Le prove SoftHSM2 non chiudono
la 3B e non attestano carta, lettore, driver o firma reale.

Il **collaudo con smart card fisica resta obbligatorio prima del rilascio
stabile**. Riprendere le prove sospese/non completate e completare T09/T10 usando
[PHASE3_HARDWARE_TEST.md](PHASE3_HARDWARE_TEST.md), senza installazioni di sistema
implicite. Alla fine della 4A lo sviluppo si ferma; 4B richiede nuova
espressa autorizzazione.
