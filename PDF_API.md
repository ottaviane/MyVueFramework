<!-- Generato da documentation/Wiki/manual/PDF_API.md; modificare la fonte, poi build-guide.py. -->
# Produzione PDF comune

Aggiornamento: 2026-12-11 · PdfService 0.2.1, beta.2; API iniziali ed evoluzioni documentate sotto. **PDF First**: un solo servizio
editoriale, indipendente dal dominio; WeasyPrint 70.0 è il dettaglio interno.
Servizi e interfaccia nuovi restano **Da collaudare dall’utente**. La beta.1 non
contiene queste API. Nessuna migration o installazione di sistema implicita.

## Esempio PHP: prima il risultato

Registrare una vista Blade fidata in `myvue-pdf.views`, per esempio
`relazione => reports.relazione`. I dati testuali sono escapati dalla vista.

```php
use MyVueFramework\Pdf\PdfService;
$pdf = app(PdfService::class);
$artifact = $pdf->renderView('relazione', ['titolo' => 'Relazione annuale'], [
    'profile' => 'report',
    'overrides' => ['title' => 'Relazione annuale', 'author' => 'Ufficio'],
]);
// Il controller ha già verificato la propria Policy.
return $pdf->response($artifact['id'], true, 'relazione.pdf');
```

Il descriptor è interno al server, non un’autorizzazione: id, MIME, byte, SHA256,
input hash, pagine, engine/version, profilo risolto, metadati, tempi e RSS worker,
creazione/scadenza. Nessun path da accettare dal browser. Anteprima e download
riusano il medesimo ID/SHA finché valido, rivalutando sempre la Policy del consumer.
Non chiamare `release` prima dell’invio HTTP: usare cleanup a scadenza, anche con
X-Sendfile o invii interrotti. `response()` non sostituisce le autorizzazioni HOST.

## API PHP

| Unità e versione | Metodi | Responsabilità |
|---|---|---|
| `PdfService` 0.2.1 | `renderView(id, data=[], options=[])`, `renderHtml(trustedHtml, options=[])` | Generazione senza DB/login/Wiki/Inertia |
| `PdfService` | `catalog()`, `profile(id='technical', overrides=[])`, `validateProfile(values)` | Catalogo unico e validazione |
| `PdfService` | `artifact(id)`, `response(id, download=false, filename='documento.pdf')` | Artefatto verificato e risposta Laravel |
| `PdfService` | `release(descriptor)`, `cleanup()`, `inspect(render=false)` | Rilascio, TTL, diagnostica |
| `PdfProfiles` 0.1.0 | `ready()`, `identity(user)`, `resolve(user,id,revision=null)`, `listing(user)` | Repository opzionale e autorizzazione corrente |
| `PdfProfiles` | `save(user,input,id=null,expected=null)`, `duplicate(user,id,name)` | CAS, revisioni immutabili, nuove copie personali |
| `PdfProfiles` | `grants(user,id,grants,expected)`, `readGrants(user,id)`, `remove(user,id,expected)` | Condivisione/revoca ed eliminazione logica |
| `PdfProfiles` | `export(user,id)`, `import(user,data)`, `recipients(user,query)` | Intercambio validato e directory HOST autorizzata |
| `WikiPdfExport` 0.1.1 | `plan(actor,book,selection,source=[],editorial=[])`, `generate(actor,id)` | Snapshot privato e coordinamento dominio |
| `WikiPdfExport` | `status(actor,id)`, `download(actor,id,download=false,annex=false)` | Stato/anteprima/download con nuova autorizzazione |
| `WikiPdfExport` | `renderGuide(selection=[],editorial=[])` | Solo guida pubblica compilata, senza DB/login |
| `WikiPdfExport` | `cleanup()`, `reconcile(actor,id)`, `executeQueued(...)` | Derivati e raccordo journal/Job Laravel |

`renderHtml` accetta **solo HTML prodotto da codice server fidato**. Nessuna API
HTTP consente HTML, Blade, CSS, path o opzioni WeasyPrint dal client. Le opzioni
ammesse sono `profile`, `overrides`, `resources`, `identity`, `metadata`,
`idempotency_key` UUID; quelle sconosciute sono rifiutate. Stessa chiave con input
invariato riusa il PDF; input differente restituisce conflitto. Staging incompleto
richiede verifica/cleanup, senza retry ciechi.

Le risorse sono una mappa server `id => ['path'=>file privato autorizzato,
'sha256'=>hash atteso]`; nell’HTML usare `src="pdf-resource:id"`.
Immagini PNG/JPEG, MIME/byte/pixel/hash controllati. Un’immagine incorporata in
formato non supportato interrompe l’export con errore esplicito, non viene
sostituita silenziosamente da un riferimento. WebP/GIF richiedono attualmente
una conversione server HOST autorizzata; nessuna conversione implicita dei sorgenti. Font TTF registrati nella
configurazione fidata; logo mediante ID del registro HOST. Nessun URL remoto,
symlink del file, path scelto dal browser o fetch di credenziali. Il consumer deve
prima autorizzare il file; PdfService non interpreta ACL documentali.

## Profili editoriali e precedenza

Fonte unica: `resources/pdf/profiles.json` 1.0.0, importata anche da Vue.
Sei originali immutabili: Libro A5, Manuale tecnico A4, Relazione A4,
Amministrativo A4, Dispensa A4, Essenziale A4. MyTheme governa l’interfaccia,
non modifica implicitamente il PDF.

Carta A4/A5/Letter, orientamento, quattro margini (8–50 mm), font sans/serif
registrati, testo 9–20 pt, interlinea 1,1–2, scala titoli, copertina/logo,
metadati testuali, indice/profondità, numerazione capitoli/pagine, header/footer,
interruzioni e filigrana. Header/footer accettano solo le variabili `{title}`,
`{subtitle}`, `{author}`, `{date}`, `{version}`. Nessun CSS o template eseguibile.
Codice mono; numerazione pagina effettiva, indice con target-counter, outline
nativo gerarchico. Copertina senza numero visibile per default; il conteggio fisico
comprende copertina e indice. Le impostazioni non supportate sono rifiutate.

Precedenza: vincoli del servizio → override del singolo export → default opera
→ profilo/revisione → default applicazione → originale. `myvue-pdf.default_profile`
e `default_overrides` sono default HOST; `host_profiles` contiene configurazioni
readonly con ID distinti, label, base_profile_id, revision e values. I default
MyWiki sono conservati nel `print_profile.pdf` già esistente, solo mediante
`WikiLibrary::metadata` con administer e versione CAS. Nessuna nuova tabella Wiki.
Il ripristino del configuratore annulla gli override editoriali, non i documenti.

## Repository opzionale e autorizzazioni

Migration `2026_12_08_000007_create_myvue_pdf_profiles.php`, tag
`myvue-pdf-profile-migrations`: tre tabelle `myvue_pdf_profiles`,
`myvue_pdf_profile_revisions`, `myvue_pdf_profile_grants`. Connessione opzionale,
UUID, owner_type/key espliciti, CAS, payload revisionale append-only, soft delete.
Nessuna FK verso utenti/gruppi HOST. Gli originali non vengono copiati nel DB.
Generare un PDF con un originale non richiede questo schema.

Opt-in `myvue-pdf.profiles.enabled`. L’adapter `identity(user)` restituisce
`['type'=>'alias HOST stabile','key'=>'ID come stringa']` e deve verificare lo
stato attuale dell’identità. In alternativa MyGroups usa l’adapter utenti effettivo.
`groups(user)` restituisce solo le appartenenze esplicite attuali; il callback
opzionale `authorize(user,action,profile)` può restringere anche i diritti owner.
Nessun privilegio implicito ADMIN/DEVELOPER. Grant distinti `use`, `edit`, `share`:
edit/share non concedono automaticamente use; solo owner può delegare edit/share.
La condivisione non dà accesso ai documenti. Le revoche sono rivalutate anche
prima di consegnare un PDF già generato. Una copia non eredita i grant.

`profiles.recipients(user,query)` è un callback HOST esplicitamente autorizzato
che restituisce massimo 30 elementi `type/key/label`. Senza adapter non si espone
una directory utenti pubblica. Nessuna creazione di identità/gruppi. Export JSON
`myvue-pdf-profile-1` senza owner, grant o logo privato; import con nuova proprietà,
validazione integrale e nessun path/HTML eseguibile. MyConfig resta configurazione
scalare; MyDataApp conserva soltanto profilo scelto e dimensioni tramite MySplit.

## Configuratore riutilizzabile

```vue
<script setup>
import MyPdfConfigurator from '@MyVueFramework/Pdf/MyPdfConfigurator.vue'
// Callback HOST: autorizzazione e trasporto restano nel consumer.
async function preview(editorial, {signal}) {
  const {data} = await http.post(pdfUrl, {editorial}, {signal})
  return data // url, downloadUrl, sha256, bytes, pages, expiresAt (millisecondi)
}
async function download(artifact, {signal, annex}) {
  // Scaricare lo stesso artefatto mediante un endpoint autorizzato.
  await downloadAuthorized(artifact, {signal, annex})
}
</script>
<template>
  <MyPdfConfigurator :generate-preview="preview" :download-artifact="download" />
</template>
```

Props: `catalog` (default JSON originale), `profiles`, `initialProfile`,
`initialOverrides`, `generatePreview` e `downloadArtifact` obbligatorie,
`profileAdapter`, `saveAsDefault`, `logos`, `preferencesKey`, `title`.
Eventi: `generated`, `error`, `profile-saved`, `change`. Slot `preview-notes`
con artifact/stale. Nessun renderer o Policy nel componente. Adapter opzionale:
`save(profile,current)`, `remove`, `export`, `import`, `readGrants`, `grants`,
`recipients`. I DTO includono id/revision/version, valori, owner e abilities.

MySplit affianca impostazioni/anteprima; su mobile schede raggiungibili. Gruppi
avanzati espandibili, unità/origine, ripristino e conferma delle operazioni.
Anteprima esplicita, senza render a ogni battuta. Una modifica o scadenza rende
il PDF da rigenerare. MyPdfViewer visualizza il file e MyDocumentViewer permette
l’apertura nel viewer consolidato: nessun secondo visualizzatore. MyBusy coordina
le operazioni e MyDataApp/MySplit le preferenze; niente contenuti documentali
nello storage browser.

## MyWiki: selezioni, bozze, allegati

Il comando Esporta PDF è distinto da Stampa browser ed Esporta .mywiki, nella
toolbar/menu contestuale e disponibile durante la modifica. Endpoint rilevato dal
DTO backend/Ziggy oppure prop HOST `pdfEndpoint`, anche per la guida readonly.
Nessun recupero automatico del catalogo PDF nei playground documentali.

Selezione: `{scope:'book'}`; `{scope:'section'|'subtree',id:joinUUID}`;
`{scope:'multiple',items:[{id:joinUUID,descendants:true}]}`. Deduplica per join,
ordine dell’albero, nessuna propagazione alle altre opere. I rimandi a sezioni non
incluse conservano il testo e l’indicazione «sezione non inclusa nel PDF»,
invece di collegamenti a pagine inesistenti. I riferimenti locali sono risolti
nel contesto del join, anche quando il contenuto è condiviso. Un contenuto condiviso
può comparire due volte con join diversi. MyTree resta a selezione singola;
i comandi aggiungono posizioni alla lista di export.

Origine `source.kind=saved|published|draft`. In bozza gli override sono per join:
editor corrente `{title,content,base_version}` oppure bozza persistente
`{draft_uuid,draft_version}` del medesimo attore/workspace. Per mescolare bozze e
altre sezioni salvate occorre `mixed_confirmed=true`. Snapshot immutabile privato,
filigrana BOZZA predefinita. Nessun saveNode/saveDraft/publish implicito.
DocumentSchema e WikiReferences validano il JSON e i riferimenti; WikiPolicy
controlla anche gli upload presenti solo in bozza senza fabbricare revisioni.

Read/export, revisioni/edizioni, restrizioni gerarchiche, identità, profili e
asset sono rivalutati in preparazione, generazione, commit e ogni consegna.
Acquisizione aggregata con contesti Policy volatili per singola fase; nessuna
cache autorizzativa persistente. Le modifiche incompatibili restituiscono
conflitto, senza sostituire silenziosamente la sorgente.

Gli allegati sono riferimenti descrittivi per default. Con inclusione esplicita,
PdfMerger genera un **fascicolo separato**, richiedendo il modulo pdf e FPDF/FPDI.
Il manuale principale non attraversa FPDI: conserva outline/link propri.
Non si garantisce la conservazione di firme/annotazioni/outline negli allegati
fusi. Gli originali privati non sono modificati.

## Runtime, isolamento e limiti

Configurazione pubblicabile `myvue-pdf.php`. Runtime Python 3.12 qualificato,
venv WeasyPrint **70.0** con `requirements.lock` e hash delle 13 wheel; runtime non
redistribuito. Linux con Bubblewrap e namespace utente/PID/rete disponibili,
Pango/HarfBuzz/Fontconfig e font TTF autorizzati. Altri deployment sono da verificare.
Niente Python obbligatorio per chi non usa pdf_render; pdf/FPDI resta indipendente.

Symfony Process con vettore di argomenti, percorsi assoluti, ambiente ripulito,
nessuna shell. Namespace senza rete né sorgenti/segreti HOST; bind readonly del
runtime e directory native, staging proprio scrivibile. Fetcher consente solo
risorse del manifest con MIME/hash verificati. Non esegue JS/PHP documentali.
Se isolamento/runtime non funzionano, errore esplicito, nessun fallback permissivo.

Default iniziali prudenziali, da adattare al carico: HTML 4 MiB, risorse 32 MiB,
singolo asset 10 MiB/16 milioni pixel, PDF 32 MiB, timeout 45 s, CPU 40 s,
spazio indirizzi Python 768 MiB, concorrenza 1, quota derivati 256 MiB e TTL 30 min.
La quota riserva anche HTML/risorse del job. RLIMIT_AS non è RSS né un limite
complessivo dell’HOST: aggiungere isolamento OS/cgroup secondo il deployment.
I metadati riportano tempo processo e picco RSS Python; valutare anche PHP,
librerie e concorrenza complessiva, non soltanto memory_get_peak_usage.

Runtime dedicato oppure condiviso readonly (`shared=true`), con pool di lock
separato `shared_pool` e stesso numero `shared_slots` per tutti gli utilizzatori.
Questi lock cooperativi non sostituiscono quota/disciplina amministrativa/cgroup
del server. Ogni HOST conserva storage, identità, profili, journal e budget propri.
Aggiornamenti affiancati e cambio esplicito del path, mai upgrade automatico.
Non concedere scrittura del runtime condiviso agli utilizzatori.

## Queue, journal e cleanup

Oltre 30 sezioni o 256 KiB di snapshot, l’API MyWiki richiede una Queue Laravel
asincrona configurata. Nessun worker/daemon proprietario o migration jobs implicita.
`myvue-pdf.queue` definisce enabled, connection, name. Preparare il driver/worker
HOST; configurato non equivale a worker osservato. Timeout processo inferiore
al timeout Job (120 s), timeout worker e retry_after coerenti. Job con un tentativo,
solo ID/attore/provider, mai credenziali, corpo documento o Policy serializzata.
Le richieste ripetute non accodano Job duplicati; i lock proteggono la generazione.

WikiOperations usa `type=export`, checkpoint `format=pdf`, transizioni esistenti.
I corpi sono in snapshot privati, non nel checkpoint DB. `reconcile` verifica
ricevuta/hash e autorizzazioni prima di completare un commit interrotto. Esiti
uncertain/failed richiedono un nuovo piano e revisione, non retry ciechi.
Cleanup rimuove soltanto derivati firmati/scaduti o staging propri scaduti sotto
lock. Non elimina documenti, allegati, revisioni o preferenze. Programmare il
comando mediante scheduler Laravel HOST; nessun cron installato automaticamente.

## Comandi e attivazione

Da eseguire nell’HOST di sviluppo, con consenso distinto per eventuali migration.
Il runtime-plan stampa istruzioni, non installa né modifica Python di sistema.

```bash
clear
php artisan vendor:publish --tag=myvue-pdf-config
php artisan myvue:pdf runtime-plan --path="$HOME/.local/share/myvue/weasyprint-70.0"
```

Dopo predisposizione del runtime/font/storage e configurazione HOST, esaminare
il piano installer esistente: `--modules` è additivo, preserva i moduli attivi.

```bash
clear
php artisan myvue:install --scenario=existing --modules=pdf_render --frontend=no --no-build --dry-run
```

Applicare soltanto il piano approvato. Per i profili SQL, pubblicare separatamente:

```bash
clear
php artisan vendor:publish --tag=myvue-pdf-profile-migrations
```

Dopo backup e **specifica autorizzazione sul database interessato**, la sola
migration predisposta può essere eseguita indicando il suo path. In questo incarico
è stata eseguita esclusivamente su database temporanei, mai su Tester o altri HOST.

```bash
clear
php artisan myvue:pdf check
php artisan myvue:pdf check --render
php artisan myvue:status
php artisan myvue:doctor
```

`check --render` genera/rilascia un PDF sintetico e verifica l’isolamento effettivo;
Doctor/Status distinguono metadati statici, profili, coda e fusione. Non attestano
un worker o il collaudo browser da sola presenza di file. Nessuna rete o installazione
nei controlli statici. La configurazione infrastrutturale non è esposta in MyConfig.

```bash
clear
php artisan myvue:pdf guide --profile=technical --output=/percorso/privato/nuova-guida.pdf
php artisan myvue:pdf cleanup
```

Guide accetta soltanto un nuovo file assoluto, non sovrascrive destinazioni
esistenti. Usa la guida pubblica compilata, mai documenti DB privati. Il PDF completo
può richiedere budget maggiori rispetto a un export breve; controllare prima il carico.

## Example First e distribuzione

Immagini in `documentation/Wiki/pdf-examples`: componenti originali compilati con
DemoPlayground/fixture readonly, codice effettivo, didascalia, versione/contratto,
props, hash PNG e sorgenti. Nessuna imitazione manuale e nessun browser per export.
Una sorgente cambiata invalida il manifest: rigenerare, non ignorare il controllo.
Stati non catturati sono rifiutati. I poster rappresentano una configurazione
statica e non simulano interazioni nel PDF.

`capture-pdf-examples.mjs` usa Node WebSocket/CDP nativo e un Chrome già installato;
nessuna nuova dipendenza obbligatoria. Compilare la fixture `pdf-capture-entry.js`
con gli strumenti Vite/Vue HOST già presenti, CSS MyTheme/Tailwind/font locali,
servirla solo su loopback, aprire un browser dedicato senza account né segreti e
passare URL fixture/CDP locali. Non esporre CDP alla rete e non usare pagine reali.
Il tool non installa browser e non ne avvia uno per i documenti degli utenti.

## Limiti dichiarati

Non è un editor CSS/Blade, un renderer di codice arbitrario, una firma digitale,
un microservizio o una cache delle Policy. HTML storico solo se fidato/sanificato
dall’HOST. Nessun renderer alternativo o servizio permanente. Windows senza il
profilo Linux/Bubblewrap richiesto è indisponibile, non degradato permissivamente.
Persistenza profili e coda sono opt-in; autorizzazioni applicative restano nel
consumer. Le verifiche sintetiche non sostituiscono il collaudo personale, né
certificano ogni possibile font, tabella o distribuzione di sistema.

## Consolidamento editoriale della guida

PdfService 0.1.1 sopprime intestazione e piè di pagina correnti sulla copertina;
`cover_number=true` continua a consentire esplicitamente il numero. Rientri e pesi
dell’indice sono gerarchici, i link sono discreti anche in stampa e le celle
riducono la spaziatura dei paragrafi senza rimuovere contenuti. Nessun campo nuovo.

Il generatore documentale 0.5.0 dispone la guida in sette parti preservando UUID
e riferimenti. Il tool di cattura 0.2.0 osserva stati significativi dei componenti
originali in una fixture readonly: finestre e menu aperti, gerarchia e selezione,
varianti dei pulsanti e anteprima PDF sintetica. Per i servizi il manifest contiene
codice e risultato, invece di una figura senza interfaccia. Non esegue codice
proveniente dai documenti. Le figure non certificano le API HOST reali.

`toc_depth` configura già l’indice; i segnalibri seguono attualmente tutti i titoli
esportati. Un eventuale limite indipendente dei segnalibri o numerazione completa
delle sezioni richiede la proposta dedicata: non sono nuove API implementate.

MyPdfConfigurator 0.1.1 mantiene una sola istanza MySplit; sotto 1024 px nasconde
il pannello non attivo e il separatore, lasciando tutto lo spazio alla scheda
scelta. Il desktop conserva il ridimensionamento e la persistenza originali.

## Esecuzione infrastrutturale fidata

PdfService 0.2.1 conserva renderView/renderHtml/descriptor/Policy e introduce
`myvue-pdf.launcher`: eseguibile amministrativo root-managed, non setuid. È obbligatorio e
usa esclusivamente `--render UUID`, senza fallback diretto; --check
verifica identità/label, runtime e corrispondenza dei sorgenti installati.
Assenza, permessi errati, versione obsoleta o fallimento interrompono il percorso.

`inspect()` aggiunge `deployment`: modalità, verifica nel contesto corrente e
avvertenze; una lettura statica non certifica il processo o il worker.
DiagnosticsService 0.13.1 e StatusCommand 0.6.1 espongono la distinzione.
Il driver diretto storico è rimosso dalla0.2.1: anche CLI richiede il lanciatore
fidato qualificato. Configurazioni di sistema mai modificate dal framework.

Modello, condizioni, preparazione e rollback in
[PDF_DEPLOYMENT](PDF_DEPLOYMENT.md). Runtime worker Python 0.1.1 richiede, nel
percorso fidato, label runtime enforced, capability effettive zero e NNP=1 prima
di importare WeasyPrint; restituisce evidenza nel risultato interno. Nessun
nuovo renderer, token, componente UI, dipendenza obbligatoria o migration.


### Consolidamento beta.2 — 2026-12-11

PdfService0.2.1 richiede sempre il lanciatore fidato: assenza/null/stringa vuota
rifiutate prima di avviare processi o creare job. Non esiste un fallback diretto.
Le prove storiche del renderer restano evidenze isolate; non qualificano il deployment
Linux per-HOST ancora da applicare. Nessun runtime viene incluso nel Package.
