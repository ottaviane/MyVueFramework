<!-- Generato da documentation/Wiki/manual/THIRD_PARTY_NOTICES.md; modificare la fonte, poi build-guide.py. -->
# Materiali di terzi e attribuzioni

Aggiornamento: 2026-12-06. La licenza MIT dei sorgenti del progetto è predisposta
in LICENSE, secondo l’autorizzazione alla preparazione pubblica.
Le licenze dei terzi continuano ad applicarsi ai rispettivi materiali.

| Materiale / integrazione | Evidenza e condizioni da conservare |
| --- | --- |
| Heroicons, importato dai wrapper opzionali | MIT, Tailwind Labs: conservare copyright e testo di licenza con copie/porzioni sostanziali redistribuite. [Licenza originale](https://github.com/tailwindlabs/heroicons/blob/master/LICENSE) |
| Font Awesome Free, import CSS e classi utilizzate dai componenti | Licenze distinte per codice, font e icone; mantenere notice e attribuzioni nell’eventuale bundle HOST. Nessun asset Pro incluso. [Licenza ufficiale](https://fontawesome.com/license/free) |
| Figtree | OFL-1.1 nel lock Tester: asset dell’applicazione dimostrativa, non un font incorporato in Package. Conservare notice se redistribuito |
| Laravel/Illuminate, Vue, Inertia, Ziggy e strumenti di integrazione | Dipendenze esterne, non ricopiate in Package; preservare licenze delle versioni effettivamente installate e degli eventuali adattamenti distribuiti |
| Lightning CSS e binari del tooling | MPL-2.0 nei metadati locali; non attribuire loro la licenza generale del framework. Verificare obblighi sulle copie/modifiche effettivamente distribuite |
| Nette schema/utils (transitivi nell’ambiente dimostrativo) | I file di licenza locali prevedono alternative BSD/GPL: nessun obbligo GPL generale dedotto dal solo elenco nel lock |
| FPDI/FPDF | Opzionali, non inclusi nei lock esaminati. Verificare versioni/licenze selezionate dall’HOST. [Licenza FPDF](https://raw.githubusercontent.com/Setasign/FPDF/master/license.txt) |

## Sostituzioni completate — 2026-12-05

I sette wrapper inline resources/js/Icons sono versione **0.1.1** e incorporano
tracciati verificati da **@heroicons/vue 2.2.0**, serie 24 outline, copyright
Tailwind Labs, Inc., MIT. La licenza completa è distribuita in
licenses/heroicons-MIT.txt. La provenienza è fissata alla versione NPM 2.2.0 e al
[tag upstream v2.2.0](https://github.com/tailwindlabs/heroicons/tree/v2.2.0), non a
master. Il manifest resources/js/Icons/HEROICONS_PROVENANCE.json registra integrità
NPM, hash dei file sorgenti e dei tracciati. Non introduce una dipendenza runtime.

| Wrapper pubblico | Risorsa upstream |
| --- | --- |
| CheckIcon.vue | CheckIcon |
| CloseIcon.vue | XMarkIcon |
| DownloadIcon.vue | ArrowDownTrayIcon |
| EyeIcon.vue | EyeIcon |
| PencilIcon.vue | PencilIcon |
| TrashIcon.vue | TrashIcon |
| UploadIcon.vue | ArrowUpTrayIcon |

Nomi, prop class, dimensioni h-5 w-5, currentColor, viewBox e attributi HOST
conservati; i tracciati sono identici ai sorgenti identificati. Lo stroke resta
2 come nei wrapper preesistenti, anziché 1.5 upstream: adattamento dichiarato.
Il disegno equivalente è cambiato; il collaudo visivo resta da effettuare.
Conservare copyright e testo MIT nelle copie/porzioni sostanziali redistribuite.
La licenza MIT del progetto non sostituisce il copyright/notice upstream.

Le tre guide PDF storiche e Label/guida.txt sono state ritirate dal Package e
conservate privatamente nell’audit esterno ai repository pubblici, con hash e
mappa dei percorsi. Gli originali Legacy non sono stati toccati. I documenti
sostitutivi sono testi originali ricavati esclusivamente dai sorgenti correnti:

| Materiale ritirato | Documentazione corrente |
| --- | --- |
| Guida MyModal PDF | MODAL_API.md |
| Guida MyDocumentViewer PDF | DOCUMENT_VIEWER_API.md |
| Guida Icons PDF | ICONS_API.md |
| Esempi Label/guida.txt | Sezione MyLabel in BASIC_COMPONENTS_API.md |

Il README del viewer è ora un rimando originale alla guida unica. Nessun testo,
immagine o impaginazione delle guide ritirate è stato riutilizzato. I riferimenti
export-ignore/archive ai vecchi percorsi rimangono esclusioni difensive, non
segnalano file ancora presenti.

**Chiuse le criticità di provenienza relative ai sette SVG e alle quattro guide
ritirate dall’albero corrente.** Non è una certificazione dell’intero framework:
restano la verifica finale di baseline/dist/cronologia e gli eventuali altri
materiali/adattamenti da classificare nell’audit. MyIcon e i wrapper opzionali
non sono stati sostituiti né promossi automaticamente a collaudati.

L’inventario privato delle dipendenze resta esterno al pacchetto. Le licenze dei
materiali esterni e i loro notice devono essere conservati nelle redistribuzioni
pertinenti; non viene cambiata o estesa automaticamente la loro licenza a MIT.


## Componenti di navigazione e scaffold Laravel

NavLink/ResponsiveNavLink e wrapper Dropdown/DropdownLink presentano contratti e
strutture confrontabili con gli scaffold Laravel Breeze. Per conservare gli avvisi
applicabili anche agli adattamenti storici, viene inclusa la licenza MIT con
copyright **Taylor Otwell** in `licenses/laravel-breeze-MIT.txt`.
Fonte di confronto fissata: [Laravel Breeze v2.3.8](https://github.com/laravel/breeze/tree/v2.3.8),
[licenza](https://github.com/laravel/breeze/blob/v2.3.8/LICENSE.md).
Questo riferimento documenta il confronto e l’attribuzione conservativa, non prova
che ogni wrapper derivi esattamente da quella release. Nessun codice upstream è
stato sostituito, nessuna dipendenza obbligatoria aggiunta.

La preparazione pubblica riutilizza la bonifica già documentata: i materiali
storici ritirati non tornano nella baseline né negli archivi. I riferimenti a
lock/metadati dell’ambiente di sviluppo sono evidenze storiche, non dipendenze da
redistribuire o una certificazione legale di ogni possibile utilizzo HOST.

## MyWiki — dipendenze verificate e installate, 2026-12-07

Undici pacchetti Tiptap **3.35.1** e **@floating-ui/dom 1.7.4**, esattamente le
dodici dipendenze autorizzate in WIKI_FOUNDATIONS, sono installati in Tester e
dichiarati nel catalogo opzionale del modulo `wiki`. Nessun servizio cloud o
pacchetto premium obbligatorio. Package non incorpora node_modules.

Prima dell’installazione: risoluzione isolata, peer dependency, disponibilità,
integrità SHA-512 e licenze del grafo. Il lock Tester aggiunge 56 pacchetti senza
cambiare le versioni preesistenti. Le copie effettive di LICENSE/COPYING/NOTICE dei
56 pacchetti sono conservate in [licenses/wiki-dependencies.txt](licenses/wiki-dependencies.txt),
inclusi Tiptap, ProseMirror, Floating UI, uuid e le rispettive dipendenze. Non
attribuire loro la sola licenza generale del framework. Conservare queste notice
anche nei bundle redistribuiti. Le licenze rilevate comprendono MIT, ISC, BSD-2-Clause
e BSD-3-Clause; nessuna licenza transitiva mancante nel controllo effettuato.

Audit NPM completo del lock Tester: zero vulnerabilità segnalate il 2026-12-07.
TLS verificato con CA di sistema e strict-ssl=true; nessun bypass o certificato
modificato. Il precedente impedimento TLS è risolto nell’ambiente corrente.
La licenza generale MIT e tutte le attribuzioni pregresse rimangono inalterate.


## Runtime PDF opzionale — 2026-12-08

WeasyPrint 70.0 e dipendenze Python sono installati separatamente con lock/hash; nessuna wheel, venv o binario incorporato nel Package. Testi di licenza delle wheel qualificate in [licenses/pdf-runtime-dependencies.txt](licenses/pdf-runtime-dependencies.txt). Conservare le licenze del runtime, delle librerie native e dei font nei deployment: non sono sostituite dalla MIT del framework. Il tooling documentale riutilizza Chrome già disponibile, non lo redistribuisce né lo rende una dipendenza del renderer.
