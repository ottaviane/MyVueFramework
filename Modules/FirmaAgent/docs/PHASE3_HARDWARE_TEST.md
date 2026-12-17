# FirmaAgent 0.2 — collaudo hardware Linux, Fase 3B

> Resoconto storico: versioni, percorsi relativi e autorizzazioni descrivono quella fase.
> Per la collocazione ufficiale e i comandi correnti vedere [DEVELOPMENT_SETUP.md](DEVELOPMENT_SETUP.md).

Versione: **0.2.0.dev3**, preparata nella Fase 3A il 2026-12-17.
**Procedura eseguita parzialmente dall’utente il 17/12/2026; 3B sospesa.**
Esiti riferiti e anomalie: [PHASE3_HARDWARE_REPORT.md](PHASE3_HARDWARE_REPORT.md).
La deroga esplicita nella richiesta 4A consente il laboratorio virtuale senza
attendere la smart card; non sostituisce il collaudo fisico prima del rilascio. La Fase 3 si conclude solo
con il superamento di questo collaudo e l'approvazione dell'utente. Non avviare
la Fase 4. Questo collaudo verifica rilevamento/hotplug, non la firma o il PIN.

## Preparazione

Servono due terminali sullo stesso desktop/utente, ambiente `.venv` già presente,
lettore e smart card supportati dal middleware, eventuale secondo dispositivo.
Non installare pacchetti, driver o attivare servizi con sudo durante questa
procedura. Se manca un prerequisito, registrarlo e richiedere l'autorizzazione
specifica prima dell'eventuale intervento. Chiudere le altre applicazioni che
usano la carta. Non eseguire contemporaneamente più agenti o sonde offline.

In **entrambi** i terminali:

```bash
cd /percorso/del/clone/MyVueFramework/Modules/FirmaAgent
export FIRMAAGENT_CONFIG_DIR="${XDG_CONFIG_HOME:-$HOME/.config}/firmaagent-phase3b"
export FIRMAAGENT_PORT=18765
export FIRMAAGENT_DEVICE_MONITOR=1
export FIRMAAGENT_DEVICE_INTERVAL=2
export FIRMAAGENT_DEVICE_TIMEOUT=5
export FIRMAAGENT_PCSC=1
export PYTHONDONTWRITEBYTECODE=1
unset FIRMAAGENT_PKCS11
umask 077
```

Il profilo di collaudo è separato da quello operativo; conservarlo per i riavvii
se si vogliono confrontare gli ID. Il suo JSON contiene metadati locali: non
pubblicarlo integralmente. Le risposte devices includono seriali: redigerli
prima di condividere un verbale.

Con **servizio fermo**, nel terminale A verificare i componenti già presenti:

```bash
uname -a
.venv/bin/python --version
dpkg-query -W opensc opensc-pkcs11 libpcsclite1 pcscd libccid
systemctl status pcscd.socket pcscd.service --no-pager
ss -ltn 'sport = :18765'
.venv/bin/python -m agent.middleware list
```

`dpkg-query` è per Ubuntu/Debian; errori di pacchetto assente sono diagnostica,
non autorizzano installazioni. `pcscd.service` può avviarsi su richiesta tramite
socket: lo stato inattivo da solo non prova un guasto. La porta 18765 deve essere
libera prima di avviare l'agente; non arrestare processi estranei per liberarla.

Dal JSON `list` identificare **il middleware adatto alla carta**: per esempio
OpenSC solo se la carta è supportata. Controllare percorso, fingerprint.sha256,
architettura e disponibilità. Il profilo nuovo non autorizza automaticamente
GNOME Keyring o p11-kit: non sono necessari per la prova hardware. Autorizzare
soltanto il modulo verificato, con questi comandi interattivi eseguibili:

```bash
read -r -p 'ID del middleware verificato: ' FIRMAAGENT_TEST_MIDDLEWARE_ID
read -r -p 'SHA-256 mostrato da list e verificato: ' FIRMAAGENT_TEST_MIDDLEWARE_SHA
.venv/bin/python -m agent.middleware authorize "$FIRMAAGENT_TEST_MIDDLEWARE_ID" --sha256 "$FIRMAAGENT_TEST_MIDDLEWARE_SHA"
.venv/bin/python -m agent.middleware enable "$FIRMAAGENT_TEST_MIDDLEWARE_ID"
.venv/bin/python -m agent.middleware verify "$FIRMAAGENT_TEST_MIDDLEWARE_ID" --timeout 5
```

Per più middleware ripetere localmente queste scelte **prima** dell'avvio.
Il successo `NO_DEVICES` è normale senza carta. Per un modulo non rilevato usare
la procedura Fase 2 `add` con percorso attendibile, poi ripetere `list` e consenso;
non provare percorsi arbitrari o driver sconosciuti. Non usare verify o --offline
mentre il servizio è attivo.

## 1. Avvio senza dispositivi

Scollegare lettori e token USB, estrarre la carta. Nel terminale A:

```bash
.venv/bin/python run.py
```

Lasciare questo terminale aperto. Nel terminale B:

```bash
sleep 3
.venv/bin/python -m agent.middleware refresh --wait --timeout 30
.venv/bin/python -m agent.middleware slots
.venv/bin/python -m agent.middleware devices
.venv/bin/python -m agent.middleware monitor
```

Atteso: servizio su 127.0.0.1:18765, generazione maggiore di zero, nessun token
hardware presente; PC/SC senza lettori (`NO_READERS`). Un middleware può esporre
slot vuoti anche senza lettori. Software/trust eventualmente autorizzati non
contano come dispositivi hardware. Refresh può indicare THROTTLED se coincide
con il timer: attendere un secondo e ripetere; non lanciare cicli di refresh.

Accettazione: nessun crash, nessun PIN, inventario distinto dai token software;
nessun `present=true` attribuito a un dispositivo hardware scollegato.

## 2. Collegamento del lettore senza carta

Collegare il lettore, mantenendo la carta estratta. Nel terminale B:

```bash
sleep 3
.venv/bin/python -m agent.middleware slots
.venv/bin/python -m agent.middleware diagnostics
```

Atteso: `readers` con nome PC/SC, `present=true`, `card_present=false`;
slot del middleware con `token_present=false`, `state=EMPTY` quando esposto.
Alcuni middleware mostrano lo slot solo con carta inserita: annotare tale limite.

Accettazione: lettore riconosciuto senza inventare un token; nessun riavvio del
servizio, nessuna associazione fisica dedotta soltanto dall'indice dello slot.

## 3. Inserimento smart card

Inserire la carta supportata nel lettore. Nel terminale B:

```bash
sleep 3
.venv/bin/python -m agent.middleware slots
.venv/bin/python -m agent.middleware devices
.venv/bin/python -m agent.middleware monitor
```

Atteso: PC/SC `card_present=true`, slot `TOKEN_PRESENT`, nuovo dispositivo
`present=true`, `stale=false`, label/produttore/modello/seriale se forniti.
Con nome esatto e univoco PC/SC la categoria ordinaria è SMART_CARD; senza
correlazione certa può essere UNKNOWN/READER_UNCONFIRMED. Un seriale mancante
produce ID effimero con IDENTITY_EPHEMERAL. Non equivale a firma pronta.

Accettazione: passaggio dinamico carta assente → presente senza PIN e senza
riavvio. Una carta non supportata può essere visibile solo in PC/SC: registrare
il mancato riconoscimento PKCS#11 come esito parziale, non come successo completo.

## 4. Consultazione del singolo dispositivo

Nel terminale B leggere `id` da devices, quindi:

```bash
read -r -p 'ID dispositivo mostrato da devices: ' FIRMAAGENT_TEST_DEVICE_ID
.venv/bin/python -m agent.middleware device "$FIRMAAGENT_TEST_DEVICE_ID"
.venv/bin/python -m agent.middleware devices
```

Atteso: stesso record, middleware_id e slot_id corretti, tempi UTC coerenti,
first_seen invariato fra letture. Annotare ID e qualità dell'identità nel verbale
privato. ID distinti e possible_duplicates se la stessa carta è esposta da più
middleware; non pretendere un unico record fisico.

Accettazione: JSON consultabile e consistente senza nuove operazioni native
provocate dalle GET. Nessuna chiave API stampata dalla CLI.

## 5. Estrazione della carta

Estrarre la carta lasciando collegato il lettore. Nel terminale B:

```bash
sleep 3
.venv/bin/python -m agent.middleware devices
.venv/bin/python -m agent.middleware slots
```

Atteso: record precedente `present=false`, `state=REMOVED` dopo una rilevazione
positiva; lettore presente ma carta assente, slot vuoto se mantenuto dal driver.

Accettazione: rimozione confermata senza crash. Se il driver va in errore,
`present=null`, `stale=true`, `UNAVAILABLE` è l'esito corretto temporaneo, ma la
prova di estrazione resta da completare dopo recupero e rilevazione positiva.

## 6. Scollegamento del lettore

Scollegare il lettore. Nel terminale B:

```bash
sleep 3
.venv/bin/python -m agent.middleware slots
.venv/bin/python -m agent.middleware diagnostics
```

Atteso: lettore precedente REMOVED/present=false, oppure stato incerto se PC/SC
non risponde; slot rimosso o vuoto in base al middleware. Un errore non conferma
l'assenza. Servizio HTTP e CLI monitor ancora disponibili.

Accettazione: nessun crash; rimozione confermata quando PC/SC torna a enumerare
correttamente; distinguere errore di comunicazione da rimozione.

## 7. Ricollegamento senza riavvio

Ricollegare lo stesso lettore e inserire nuovamente la carta. Nel terminale B:

```bash
sleep 3
.venv/bin/python -m agent.middleware slots
.venv/bin/python -m agent.middleware devices
.venv/bin/python -m agent.middleware monitor
```

Atteso: ritorno a presente, nuove generazioni, stesso processo del terminale A.
Stesso ID token se profilo/middleware/slot/metadati con seriale sono rimasti
uguali; ID nuovo se seriale assente o slot cambiato. Questa differenza è un limite
esplicito dell'identità dichiarata, non motivo per fondere arbitrariamente record.
In BACKOFF attendere il ritardo segnalato (massimo 300 s), senza riavviare.

Accettazione: riconoscimento recuperato automaticamente; prima/ultima
rilevazione coerenti con la qualità dell'identità.

## 8. Più dispositivi ed eventuale token USB

Se disponibile, collegare un secondo lettore/carta o un token USB compatibile
con un middleware già autorizzato. Nel terminale B:

```bash
sleep 3
.venv/bin/python -m agent.middleware slots
.venv/bin/python -m agent.middleware devices
```

Rimuovere solo il secondo dispositivo e ripetere gli stessi comandi dopo tre
secondi; infine ricollegarlo e ripetere. Atteso: enumerazione di tutti gli slot
e middleware senza fusione; rimozione del secondo senza falsa rimozione del
primo. Un token USB può restare UNKNOWN o SMART_CARD per interfaccia PC/SC;
USB_TOKEN è assegnato solo al profilo dichiarato YKCS11 riconosciuto, non dalla
parola USB. Verificare evidenze e physical_identity_confirmed=false.

Accettazione: aggiunta/rimozione indipendenti, nessun accesso simultaneo del
monitor durante un'operazione dell'agente. Se manca il secondo dispositivo o un
token USB, segnare queste sotto-prove **non eseguite**, mai simulate come reali.
Non effettuare una firma o inserire PIN nell'ambito di questa procedura.

## 9. Diagnostica del mancato riconoscimento

Nel terminale B (comandi senza installazioni o modifiche privilegiate):

```bash
.venv/bin/python -m agent.middleware monitor
.venv/bin/python -m agent.middleware diagnostics
.venv/bin/python -m agent.middleware slots
.venv/bin/python -m agent.middleware list
systemctl status pcscd.socket pcscd.service --no-pager
journalctl -u pcscd.service --since '-10 minutes' --no-pager
```

La disponibilità del journal dipende dai permessi utente: non ampliarli per il
test. Diagnosi: UNAUTHORIZED/DISABLED/CHANGED richiedono verifica locale del
registro; PCSC_SERVICE_UNAVAILABLE riguarda il servizio; lettore presente senza
token PKCS#11 può indicare carta/driver non supportati; INIT_TIMEOUT/PROBE_CRASH
riguardano la sonda; BUSY/BACKOFF rinviano il tentativo. Per rieseguire verify
fermare prima l'agente come al punto 10, poi usare il comando della preparazione.
Non revocare/riautorizzare automaticamente un modulo cambiato.

Accettazione: codici controllati senza messaggi nativi o segreti, API responsiva;
se un prerequisito manca, esito bloccato/parziale documentato senza inventare
compatibilità. Redigere seriali, label personali e percorsi prima di condividere.

## 10. Arresto

Nel terminale A premere **Ctrl+C** una volta e attendere il completamento.
La sonda corrente può richiedere il suo timeout prima dell'uscita; non uccidere
preventivamente il processo. Nel terminale B:

```bash
ss -ltn 'sport = :18765'
.venv/bin/python -m agent.middleware monitor
```

Atteso: nessun listener FirmaAgent su 18765; CLI con SERVICE_UNAVAILABLE ed
exit code 2. Nessun timer/probe continua dopo lo shutdown. Non arrestare pcscd:
è un servizio del sistema che può servire altre applicazioni.

Accettazione: chiusura ordinata, niente processi figli rimasti attivi o sessioni
mantenute dall'agente. Il riavvio con lo stesso profilo consente una prova
aggiuntiva di stabilità degli ID con seriale entro lo stesso slot.

## Verbale e approvazione

Registrare data, OS/Python, modulo/percorso/versione/impronta, driver/lettore,
carta/token con dati personali redatti, stato iniziale e risultato di ogni punto
(PASS/FAIL/PARZIALE/NON ESEGUITO), tempi di rilevamento, eventuali limiti di
seriale/categoria, errori e recupero. Nessun PIN, password o chiave API nel verbale.
La prova reale 3A ha coperto soltanto un lettore vuoto e i provider software/trust.
La chiusura della Fase 3 richiede il collaudo 3B effettivo e approvazione esplicita;
le voci non eseguite devono essere valutate nell'approvazione, non marcate PASS.
