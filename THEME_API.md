# MyTheme — API, integrazione e collaudo

Target **MyVueFramework 1.2.0**, nuovi moduli **0.1.0**, aggiornamento 2026-12-04.
Collaudo funzionale MyConfig/MyTheme positivo comunicato dall’utente; revisione
dei contrasti da collaudare visivamente. Nessuna migration nuova.

## Architettura e responsabilità

`resources/js/Theme/themes.json` è l’unica fonte delle palette e dei token obbligatori.
PHP ThemeCatalog e JS Theme/catalog.js leggono quel catalogo. Non esistono copie
PHP/CSS delle palette. Il backend risolve l’enumerazione theme.active dal catalogo,
il frontend applica i valori alle variabili --my-* sulla radice html; @theme inline
espone utility Tailwind 4 statiche. Cambiare un tema non richiede una nuova build.

MyConfig rimane l’unico motore di validazione/persistenza, revisioni, conflitti,
transazioni, audit senza valori, import/export/reset e autorizzazioni. theme.active
è pubblico, generale e amministrabile; non ammette preferenze personali, override
MyConfig temporanei o props che cambino il tema generale. Le API locali MyTheme
per anteprima richiedono un’autorizzazione server e non scrivono nel database.
I parametri theme.button_variant e theme.badge_color mantengono le API esistenti.

Dipendenze: Vue e MyEvents/MyConfig già presenti; Axios HOST soltanto per operazioni
amministrative. Nessuna dipendenza grafica aggiunta, nessuna nuova tabella.

## Catalogo e correzioni cromatiche

Gli identificativi sono stabili; il nome visualizzato può cambiare. Classic è il
default. Gli sfondi iniziali sono conservati. I primari sono stati scuriti nei temi
chiari quando necessario per testo bianco e link leggibili; i temi scuri usano
primari chiari con testo scuro. Hover/active e stati semantici sono derivati con
contrasti appropriati. La colonna riferimento documenta la proposta iniziale, non
una seconda sorgente usata dal codice.

| ID | Nome | Modalità | Primario di riferimento | Primario effettivo | Sfondo |
| --- | --- | --- | --- | --- | --- |
| classic | Classic | light | #64748B | #576579 | #F8FAFC |
| ocean | Ocean | light | #527D9B | #43667F | #F0F6FA |
| sky | Sky | light | #6096BA | #446A84 | #F2F8FC |
| sage | Sage | light | #708B75 | #546858 | #F3F7F2 |
| forest | Forest | light | #52796F | #47685F | #F0F5F2 |
| mint | Mint | light | #58988B | #3F6D64 | #F0FAF7 |
| sand | Sand | light | #A68A64 | #766247 | #FAF7F0 |
| ivory | Ivory | light | #9C9278 | #6D6654 | #FCFAF4 |
| terracotta | Terracotta | light | #B47864 | #875A4B | #FCF5F1 |
| bordeaux | Bordeaux | light | #945A65 | #87525C | #FAF4F5 |
| lavender | Lavender | light | #8B80AD | #675F80 | #F7F4FC |
| plum | Plum | light | #89708E | #6F5B73 | #F8F3F8 |
| rose | Rose | light | #B58291 | #7F5B66 | #FCF4F6 |
| peach | Peach | light | #BE9077 | #7F6050 | #FFF7F2 |
| steel | Steel | light | #607D8B | #4E6571 | #F2F5F7 |
| nordic | Nordic | light | #7895A0 | #556A72 | #F5F8F9 |
| graphite | Graphite | dark | #94A3B8 | #AFBACA | #20252D |
| midnight | Midnight | dark | #819CC4 | #A3B7D4 | #182233 |
| dark-forest | Dark Forest | dark | #83AD96 | #A7C5B4 | #1C2C26 |
| dark-lavender | Dark Lavender | dark | #AA9AC8 | #C1B5D7 | #282435 |

## Design Tokens e accessibilità

`primary`, `on-primary`, `primary-hover`, `primary-active`, `secondary`, `on-secondary`, `secondary-hover`, `accent`, `on-accent`, `background`, `surface`, `surface-alt`, `surface-hover`, `surface-active`, `overlay`, `text`, `text-muted`, `text-disabled`, `text-inverse`, `link`, `link-hover`, `border`, `border-strong`, `focus`, `selection`, `on-selection`, `disabled`, `header`, `header-text`, `footer`, `footer-text`, `sidebar`, `sidebar-text`, `navigation-hover`, `navigation-active`, `input-background`, `input-text`, `input-border`, `input-placeholder`, `input-focus`, `input-disabled`, `success`, `on-success`, `success-surface`, `warning`, `on-warning`, `warning-surface`, `danger`, `on-danger`, `danger-surface`, `info`, `on-info`, `info-surface`, `on-success-surface`, `on-warning-surface`, `on-danger-surface`, `on-info-surface`.

Ogni tema contiene tutti i 57 token. Colori espressi in #RRGGBB; solo overlay
ammette #RRGGBBAA. MyTheme non accetta URL o CSS arbitrario dalle palette.
Text/muted/link sono verificati sulle superfici previste; i testi su primary,
secondary e stati semantici richiedono almeno 4.5:1. Focus, input-border e
border-strong richiedono almeno 3:1. I bordi decorativi sono distinti dai controlli.
Il catalogo PHP rifiuta estensioni che non rispettino queste coppie.

Le verifiche statiche dei token non certificano la conformità WCAG dell’intera
applicazione: immagini, slot, colori HOST espliciti, contenuti, focus/tastiera e
composizioni reali richiedono collaudo browser. I riferimenti sono
[contrasto del testo WCAG AA](https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum.html)
e [contrasto non testuale](https://www.w3.org/WAI/WCAG22/Understanding/non-text-contrast).

## Bootstrap e Tailwind 4

Nel CSS HOST, immediatamente dopo l’import Tailwind (esempio per struttura Composer
standard; con vendor personalizzato usare il percorso effettivo):

```css
@import 'tailwindcss';
@import '../../vendor/myvue/framework/resources/css/mytheme.css';
@source '../../vendor/myvue/framework/resources/js';
```

Il mapping usa [@theme inline](https://tailwindcss.com/docs/theme#referencing-other-variables).
Esempi: bg-my-background, bg-my-surface, bg-my-primary, text-my-text,
text-my-on-primary, text-my-muted, border-my-border, focus-visible:outline-my-focus.
Non costruire nomi di classi concatenando gli ID dei temi. Le miniature isolano
le variabili sul proprio contenitore; non alterano html e non montano layout reali.

Nel head Blade, prima di @vite:

```blade
@myvueTheme
@vite(['resources/css/app.css', 'resources/js/app.js'])
```

Con nonce CSP HOST: `@myvueTheme($nonce)`. La direttiva emette CSS del tema pubblico
risolto lato server e JSON inerte con il catalogo pubblico. Non legge cookie o
preferenze, non avvia sessioni, non introduce nuove richieste HTTP. Il renderer
usa la snapshot scoped MyConfig; non rivela Gate, percorsi o configurazioni riservate.
CSS anticipato e color-scheme riducono il lampeggiamento, anche nel login.

MyLayout/MyLogin importano Theme/bootstrap.js, che inizializza il singleton una
sola volta. Un HOST con layout autonomo può importarlo direttamente:

```js
import '@MyVueFramework/Theme/bootstrap.js'
// Oppure, nel bootstrap Inertia già esistente:
import MyTheme from '@MyVueFramework/Theme/MyTheme.js'
MyTheme.init({ config: props.initialPage.props.myvueConfig })
```

Gli eventi/props MyConfig successivi aggiornano lo stesso singleton. Il salvataggio
amministrativo rilegge la configurazione pubblica nel browser corrente; altre
sessioni si riallineano al focus, ritorno alla visibilità o alle normali props
Inertia. Nessun WebSocket, timer o polling tema aggiuntivo. Durante un’anteprima
attiva il focus verifica di nuovo l’autorizzazione amministrativa.

## API MyTheme.js

| API | Contratto |
| --- | --- |
| default export MyTheme | Singleton, non costruttore |
| init({config?}={}) | Idempotente; configura facoltativamente MyConfig con l’oggetto condiviso HOST, osserva i valori generali e applica i token |
| catalog | Catalogo pubblico readonly dei temi disponibili |
| state | Readonly: saved/active (ID), preview (ID/null), tokens, loading (anteprima), configLoading, configStatus, error |
| get(id=state.active) | Tema readonly; ID sconosciuto restituisce Classic |
| preview(id) | Promise; verifica le capacità amministrative con loadAdmin, applica solo nel documento. Richieste simultanee rifiutate; nessuna persistenza |
| cancelPreview() | Ripristina il tema effettivamente osservato in MyConfig e invalida risposte di anteprima pendenti |

Eventi sul bus MyEvents: my-theme:changed, my-theme:preview, my-theme:cancelled,
my-theme:error. Payload {active,saved,preview,reason}: ID e motivo sintetico, mai
risposte amministrative o credenziali. Il contatore interno di generazione e lo
scope impediscono che una risposta tardiva riapplichi anteprime dopo l’uscita.

## API useMyTheme.js

```js
import { useMyTheme } from '@MyVueFramework/Theme/useMyTheme.js'
const theme = useMyTheme()
// theme.activeTheme.value.name
// theme.tokens.value.primary
// In una pagina amministrativa autorizzata:
await theme.preview('ocean')
theme.cancelPreview()
```

Il composable espone state/catalog originali, computed activeTheme/savedTheme/
previewTheme/tokens/loading/error e metodi preview/cancelPreview. loading include
anche la lettura MyConfig. Non duplica lo stato. L’osservazione del singleton usa uno scope Vue separato
dalla pagina che lo inizializza e resta attiva tra navigazioni. Alla fine dello scope del composable invalida
le richieste pendenti e rimuove solo la propria anteprima. Le chiamate dirette al
singleton richiedono invece cleanup esplicito da parte dell’HOST.

Una revoca di permessi remota viene osservata alla prossima richiesta amministrativa,
al focus durante anteprima o alla navigazione che aggiorna i permessi HOST.
Non è promessa una notifica istantanea a una pagina inattiva. Tutte le scritture
continuano comunque a verificare le autorizzazioni backend.

## MyThemeSelector.vue e gli editor MyConfig

Il componente standalone accetta endpoints {publicUrl,adminUrl}, httpClient Axios,
readonly/busy. Legge capacità, valori, default e revisione con MyConfig.loadAdmin;
Applica valida, conferma e salva tramite MyConfig.apply. Il ripristino viene messo
in attesa di conferma come operazione reset, non come valore hardcoded. Rileggi
abbandona le scelte locali; Annulla ripristina il salvato e chiude l’anteprima.

```vue
<MyThemeSelector :endpoints="myvueConfig" :http-client="axios" />
```

MyConfig.vue registra l’editor per theme.active e conserva nel proprio draft tutti
i parametri. La categoria visualizzata Tema contiene il selettore grafico, mentre
button_variant e badge_color restano editor generici. Applica tema e modifiche in
attesa usa il salvataggio atomico del form intero; il riepilogo/conferma riguarda
anche gli altri parametri. Annulla del selettore agisce soltanto sul tema.
Rifiutare la conferma o abbandonare l’editor ripristina il tema salvato nel documento.
Le guardie dopo gli await impediscono nuove conferme/scritture dopo lo smontaggio;
un salvataggio già confermato e inviato conserva le garanzie transazionali backend.

Punto di estensione: prop `editors` di MyConfig.vue, mappa key → componente (null
per tornare al generico). Contratto editor: modelValue/update:modelValue, definition,
savedValue, defaultValue, readonly, busy e mode=draft; eventi reset, cancel, apply.
Il parent gestisce reset/draft/salvataggio e autorizzazioni. Non creare endpoint
alternativi o una seconda persistenza nell’editor. Il selettore distingue sempre
salvato, selezionato e anteprima, e gestisce 403/409/errori senza replay automatici.

Props del selettore: mode='standalone' (oppure draft), modelValue/savedValue/
defaultValue con default classic, definition per il contratto editor, readonly/busy
booleani, endpoints={} e httpClient=null. Il tema salvato visualizzato proviene dal
singleton sincronizzato; il contesto dell’editor resta nel draft parent.
Eventi: update:modelValue, reset/cancel/apply per il draft; saved {keys,revision}
dopo successo standalone; error/conflict {reason} per gli errori gestiti.
Le operazioni locali non emettono artificialmente un salvataggio backend.

## Estensioni HOST

Registrare file JSON pubblici tramite `myvue-framework.theme.catalogs`, array di
percorsi forniti dall’HOST. Ogni file contiene {themes:[{id,name,mode,tokens}]}.
Gli ID rispettano [a-z][a-z0-9]*(?:-[a-z0-9]+)* (massimo 64 caratteri); name è testo
non vuoto fino a 80 caratteri, mode light/dark. I token obbligatori sono quelli di
themes.json, senza chiavi estranee; colori/contrasti sono validati da ThemeCatalog.
Gli identificativi builtin sono riservati: collisioni e cataloghi incompleti sono
rifiutati, senza sovrascritture silenziose. I file sono sorgenti pubblici, senza segreti.

Il bootstrap Blade trasporta i cataloghi HOST validati anche a JS e alla validazione
enum MyConfig. Nessuna seconda registrazione client o palette CSS duplicata. Dopo
l’aggiunta/rimozione di ID occorrono riavvio/drain dei processi secondo lifecycle
HOST, attivazione del catalogo MyConfig e refresh completo dei browser. Il cambio
tra temi già registrati non richiede build. Un ID attivo rimosso non viene applicato:
il runtime torna al default e le configurazioni obsolete richiedono revisione amministrativa.

## Componenti integrati e versioni

| File | Versione precedente | Versione attuale |
| --- | --- | --- |
| resources/js/Layout/MyLayout.vue | 1.4.0 | 1.5.1 |
| resources/js/Layout/NavLink.vue | 0.1.0 | 0.2.1 |
| resources/js/Layout/ResponsiveNavLink.vue | 0.1.0 | 0.2.1 |
| resources/js/Layout/Dropdown.vue | 0.1.0 | 0.2.1 |
| resources/js/Layout/DropdownLink.vue | 0.1.0 | 0.2.1 |
| resources/js/Auth/MyLogin.vue | 1.0.2 | 1.1.1 |
| resources/js/UI/MyButton.vue | 1.1.0 | 1.2.1 |
| resources/js/UI/MyBadge.vue | 1.1.0 | 1.2.1 |
| resources/js/UI/MyCard.vue | 0.2.0 | 0.3.1 |
| resources/js/UI/MyPanel.vue | 1.1.0 | 1.2.0 |
| resources/js/UI/MyInput.vue | 1.1.0 | 1.2.1 |
| resources/js/Label/MyLabel.vue | 1.1.0 | 1.2.1 |
| resources/js/Alert/MyAlert.vue | 1.1.0 | 1.2.1 |
| resources/js/Modal/MyModal.vue | 1.2.0 | 1.3.1 |
| resources/js/Config/MyConfig.vue | 0.1.0 | 0.2.2 |
| resources/js/Session/MySessionIndicator.vue | 1.1.0 | 1.2.1 |

MyLogin mantiene i model/eventi e la logica di autenticazione; MyLayout mantiene
rotte, slot, gestione menu/touch/sessione. Props variant/color conservano il loro
significato; le personalizzazioni HOST tramite classi/slot/stili restano esplicite.
Non vengono riscritte classi fornite dall’HOST a runtime. I badge di navigazione
con badgeColor HOST conservano il testo bianco storico; il default semantico usa
on-danger. Header/footer/sidebar/form/stati mantengono ruoli distinti.

Nuove risorse 0.1.0:

- `resources/js/Theme/bootstrap.js`
- `resources/js/Theme/themes.json`
- `resources/js/Theme/useMyTheme.js`
- `resources/js/Theme/MyThemeSelector.vue`
- `resources/js/Theme/MyTheme.js`
- `resources/js/Theme/catalog.js`
- `src/Theme/ThemeCatalog.php`
- `src/Theme/ThemeBootstrap.php`
- `resources/css/mytheme.css`

MyConfig.js 0.2.0 riallinea lo snapshot pubblico anche dopo loadAdmin, usando solo
i campi pubblici e la protezione dalle revisioni obsolete già esistente: il ripristino
delle anteprime osserva così l’ultimo valore verificato senza un GET aggiuntivo.
ConfigCatalog e Config/catalog.js 0.2.0 risolvono enum_from=mytheme; definizioni
Theme 0.2.0 aggiungono theme.active. Provider 0.6.0 registra catalogo scoped e Blade;
config framework/dependencies 0.4.0 includono estensioni e capacità theme. Nessuna
modifica ai servizi Auth/Session, ConfigService/Repository o alle migration.

## Componenti non ancora migrati ai token

Sono fuori dalla prima integrazione le risorse seguenti (eventuali colori ereditati
non costituiscono una migrazione completa). I componenti HOST dentro gli slot
mantengono le proprie responsabilità grafiche.

- `resources/js/DocumentViewer/MyDocumentViewer.vue`
- `resources/js/DocumentViewer/MyDocumentViewerContainer.vue`
- `resources/js/DragDrop/MyDnD.vue`
- `resources/js/File/MyFileDropField.vue`
- `resources/js/File/MyFilePicker.vue`
- `resources/js/File/MyFileUploader.vue`
- `resources/js/Form/MyForm.vue`
- `resources/js/Form/MyModalForm.vue`
- `resources/js/HeroIcons/HeroIcon.vue`
- `resources/js/Icon/MyIcon.vue`
- `resources/js/Icons/CheckIcon.vue`
- `resources/js/Icons/CloseIcon.vue`
- `resources/js/Icons/DownloadIcon.vue`
- `resources/js/Icons/EyeIcon.vue`
- `resources/js/Icons/PencilIcon.vue`
- `resources/js/Icons/TrashIcon.vue`
- `resources/js/Icons/UploadIcon.vue`
- `resources/js/Input/MySmartSelect.vue`
- `resources/js/Layout/ApplicationLogo.vue`
- `resources/js/MyTest.vue`
- `resources/js/Navigation/MyPages.vue`
- `resources/js/Pdf/MyPdfDropViewer.vue`
- `resources/js/Pdf/MyPdfViewer.vue`
- `resources/js/Session/MySessionProvider.vue`
- `resources/js/Table/MyTable.vue`
- `resources/js/UI/MyInputAutocomplete.vue`
- `resources/js/UI/MySplit.vue`
- `resources/js/UI/MyToolbar.vue`
- `resources/js/Wiki/Components/MyWikiBreadcrumb.vue`
- `resources/js/Wiki/Components/MyWikiEmptyState.vue`
- `resources/js/Wiki/Components/MyWikiExtractedBooksContent.vue`
- `resources/js/Wiki/Components/MyWikiHtmlEditor.vue`
- `resources/js/Wiki/Components/MyWikiInspector.vue`
- `resources/js/Wiki/Components/MyWikiNodeContextMenu.vue`
- `resources/js/Wiki/Components/MyWikiNodeFormModal.vue`
- `resources/js/Wiki/Components/MyWikiSidebar.vue`
- `resources/js/Wiki/Components/MyWikiToolbar.vue`
- `resources/js/Wiki/Components/MyWikiTreeNode.vue`
- `resources/js/Wiki/Components/MyWikiVersionCloneModal.vue`
- `resources/js/Wiki/Components/MyWikiVersionContextMenu.vue`
- `resources/js/Wiki/Components/MyWikiViewer.vue`
- `resources/js/Wiki/Components/MyWikiVisualEditor.vue`
- `resources/js/Wiki/Components/MyWikiWorkspace.vue`
- `resources/js/Wiki/MyWiki.vue`
- `resources/js/Wiki/MyWikiExtractedBooks.vue`

MyAlertContainer/MyModalContainer gestiscono posizione/Teleport e non hanno palette
proprie da sostituire. Il resto del catalogo (in particolare Forms, tabelle, file,
Documentazione e Wiki) richiede successive integrazioni mirate; non è promessa
copertura cromatica completa di componenti non elencati come integrati.

## Installer, aggiornamenti e diagnostica

Il piano frontend aggiunge import mytheme.css accanto all’import Tailwind e mantiene
scansione @source, percorsi Composer effettivi e CSS HOST. Modifiche sono operazioni
SafeFileWriter, senza scritture in plan/dry-run e con protezioni esistenti. In caso
di import non standard/ambiguo l’installer indica integrazione manuale, senza forzare.
La capacità frontend theme dipende da config; i temi sono automaticamente disponibili
al configuratore setup tramite la nuova enumerazione. Nessuna nuova dipendenza.

Il root view e il bootstrap JS HOST non vengono riscritti dall’installer: il piano
riporta @myvueTheme e import/init; MyLayout/MyLogin includono già il bootstrap.
Doctor segnala CSS, direttiva anticipata e bootstrap JS esplicito; sono controlli
statici e non attestano un collaudo. Entry/root view HOST con nomi diversi o import
indiretti vanno verificati manualmente. myvue:update usa lo stesso piano conservativo;
ripeterlo non aggiunge nuovamente import già riconosciuti e non elimina impostazioni.

## Versioni HOST Tester aggiornate

| File | Versione precedente | Nuova versione |
| --- | --- | --- |
| resources/js/Components/Demo/DemoPanel.vue | 0.1.0 | 0.2.0 |
| resources/js/Components/Demo/DemoCode.vue | 0.1.0 | 0.2.1 |
| resources/js/Components/Demo/DemoEventLog.vue | 0.2.0 | 0.3.0 |
| resources/js/Components/Demo/DemoPage.vue | 0.1.0 | 0.2.1 |
| resources/js/Components/Demo/Data/DataProbe.vue | 0.1.0 | 0.2.0 |
| resources/js/Components/Demo/Events/EventReceiver.vue | 0.1.0 | 0.2.0 |
| resources/js/Components/Demo/Events/EventPublisher.vue | 0.1.0 | 0.2.0 |
| resources/js/Pages/Dashboard.vue | 0.1.0 | 0.2.1 |
| resources/js/Pages/Section.vue | 0.1.0 | 0.2.0 |
| resources/js/Pages/Profile.vue | 0.1.0 | 0.2.0 |
| resources/js/Pages/Core/MyAuthDemo.vue | 0.3.0 | 0.4.1 |
| resources/js/Pages/Core/MyDataAppDemo.vue | 0.2.0 | 0.3.1 |
| resources/js/Pages/Core/MyEventsDemo.vue | 0.1.0 | 0.2.1 |
| resources/js/Pages/Core/MyLayoutDemo.vue | 0.1.0 | 0.2.0 |
| resources/js/Pages/Core/MySessionDemo.vue | 0.3.0 | 0.4.1 |
| resources/js/Pages/Core/MyConfigDemo.vue | 0.1.0 | 0.2.0 |
| resources/js/Pages/Auth/Login.vue | 0.2.0 | 0.3.0 |
| resources/js/Layouts/TesterLayout.vue | 0.3.0 | 0.4.1 |
| config/tester.php | 0.2.0 | 0.3.0 |
| app/Support/DemoMetadata.php | 0.4.0 | 0.5.0 |
| app/Http/Controllers/ShowcaseController.php | 0.4.0 | 0.5.0 |
| resources/js/app.js | 0.2.0 | 0.3.0 |

Core/MyThemeDemo è nuovo 0.1.0; CSS HOST e root view hanno header iniziali 0.1.0.

## Tester e procedura manuale

Tester importa il CSS Package, include @myvueTheme nel head, inizializza MyTheme
nel bootstrap Inertia e usa i token nei contenitori dimostrativi. Configurazione
resta protetta dai Gate MyConfig; Core/MyTheme è autenticata e in sola lettura,
con componenti reali, token, API ed eventi. Nessuna palette o persistenza HOST duplicata.

1. Mantenere il database MyConfig esistente e Vite dev. Nessuna nuova migration,
   installazione, seeder o build. Se Vite non è attivo, avviarlo manualmente come
   di consueto. Cancellare cache HOST se presenti e rileggere il catalogo:

```sh
clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan myvue:config --list
```

2. Con MyConfig già popolato, il nuovo parametro cambia il fingerprint: copiare
   la revisione appena elencata e attivare esplicitamente il catalogo dopo aver
   verificato assenza di vecchi worker applicativi:

```sh
clear
php artisan myvue:config --activate-catalog --revision='REVISIONE_COPIATA' --dry-run
php artisan myvue:config --activate-catalog --revision='REVISIONE_COPIATA' --yes
php artisan myvue:config --customize
```

   Se vi sono impostazioni obsolete/invalidità il motore può richiedere correzioni
   contestuali secondo MYCONFIG_ROADMAP; non aggirare validazioni o revisioni.
   Nuovi archivi con catalog_hash nullo non richiedono questa transizione.
3. In console scegliere Tema → theme.active e uno dei 20 ID; salvare con conferma.
   Verificare anche enum non valido (rifiuto), reset, export/import e conflitto.
4. Aprire /configurazione → Tema come admin. Selezionare schede senza anteprima:
   il documento non deve cambiare. Premere Anteprima: cambia solo questo browser.
   Controllare miniature isolate, etichette salvato/selezionato/anteprima e tastiera.
5. Annullare, cambiare categoria o pagina, rifiutare la conferma: il documento torna
   al salvato, mentre le altre modifiche del draft rimangono. Cambiare anche un altro
   parametro e confermare: il salvataggio deve includere l’intero insieme atomico.
6. In due schede leggere la stessa revisione e salvare modifiche diverse: seconda
   richiesta 409 senza sovrascrivere. Rileggere esplicitamente. Ripetere revocando
   l’autorizzazione da un altro operatore durante anteprima: al focus o alla successiva
   operazione l’anteprima deve essere annullata e ogni scrittura negata.
7. Refresh e nuovo login conservano il tema globale. Un utente ordinario vede
   /core/my-theme ma non Configurazione; API admin 403. setPreference/setTemporary
   MyConfig su theme.active devono essere rifiutati; nessuna preferenza tema salvata.
8. Percorrere tutti i temi e osservare login, layout desktop/mobile, sottomenu,
   pulsanti/varianti, badge, card/panel/input, MyLabel, modali/notifiche teletrasportate,
   overlay, stati focus/hover/disabled. Provare props/classi HOST esplicite.
9. Verificare CLI ↔ web, import/export/reset, persistenza utenti e aggiornamento di
   altre sessioni al focus. A pagina ferma senza focus non è previsto un push immediato.
10. Simulare indisponibilità come da DEMO_STANDARD MyConfig: ultimo tema valido o
    Classic, stato degradato, nessuna scrittura offline o falso successo. Un ID
    sconosciuto usa Classic. Provare annullamento/navigazione mentre una richiesta
    di anteprima è ancora pendente: nessuna riapplicazione tardiva.
11. Ispezionare contrasto reale, zoom, focus e navigazione tastiera nelle composizioni
    finali. Le verifiche numeriche di palette non sostituiscono questo collaudo.
12. Esaminare i piani install/update dry-run secondo INSTALLATION (senza autorizzare
    dipendenze/build/migration) e doctor; verificare che file e dati non cambino in
    dry-run e che import CSS esistenti non siano duplicati.

## Limiti e verifiche eseguite

Controlli statici: catalogo, completezza token, contrasti previsti, parsing/import
JS/Vue, sintassi PHP e CSS. Non sono stati avviati browser, Artisan, installer,
build, migration, seeder, suite o gestori di dipendenze. Conformità grafica,
integrazione runtime, CSP HOST e comportamento effettivo dei piani install/update
restano da collaudare manualmente. Nessuna operazione Git effettuata.

Riscontri storici dell’integrazione iniziale: 20 temi × 53 token completi;
1820 coppie di contrasto alle soglie previste, 43 sorgenti JS/Vue
analizzati sintatticamente/con import locali e 12 file PHP con sintassi valida;
CSS analizzato senza compilazione Tailwind/Vite. La revisione corrente a 57 token
è documentata in THEME_CONTRAST_AUDIT.md. Nessun esito funzionale dedotto
da questi controlli.

## Correzione della categoria Tema — MyConfig.vue 0.2.1

Il selettore conserva l’identificativo interno Theme tramite :value="item", mentre
l’etichetta visualizzata è Tema. Il filtro dei parametri confronta l’identificativo
con definitions[].category; usare il testo tradotto come valore rendeva vuota la
categoria. Non erano coinvolti autorizzazioni, catalogo dei temi o backend.

Collaudo manuale: ricaricare Configurazione, scegliere Tema e verificare le 20
schede MyThemeSelector, theme.badge_color e theme.button_variant. Cambiare categoria
e tornare a Tema: i tre editor devono ricomparire e le modifiche pendenti restare
nel draft originale. Il readonly disabilita le operazioni, senza nascondere le schede.
Nessuna nuova attivazione del catalogo, migration o build necessaria per la correzione
nel collaudo con Vite dev già attivo. Verifiche svolte solo statiche/sintattiche.


## Revisione sistematica dei contrasti — 2026-12-04

Coppie background/foreground corrette nei componenti, contesti ereditati, stati,
opacità e contenitori HOST. Aggiunti on-success-surface, on-warning-surface,
on-danger-surface e on-info-surface, con foreground almeno 7:1 sui venti temi.
MyBadge primary usa surface-active/text; secondary usa secondary/on-secondary;
i riempimenti semantici usano sempre il relativo on-*. Placeholder, link e testi
secondari sono rafforzati. Nessuno sfondo delle palette è modificato.

Le palette HOST a 53 token sono normalizzate da ThemeCatalog ai quattro foreground
semantici precedenti quando i nuovi token non sono forniti; gli override espliciti
restano autorevoli. Nei badge di navigazione surfaceForeground rispetta foreground
HOST espliciti e associa i token noti ai relativi on-*. Sfondi sconosciuti/trasparenti
mantengono il comportamento storico e richiedono verifica HOST.

Il controllo considera i sorgenti reali e l’eredità del testo, non soltanto le
coppie teoriche. Risultati prima/dopo, matrice per tema, versioni, limiti e procedura
manuale in THEME_CONTRAST_AUDIT.md (registro interno, non distribuito).

## Barra MySplit 0.3.0

Token esistenti: surface-alt/surface-active, text-muted per la linea, primary
per hover/drag e focus per outline. Nessuna palette o token aggiunto. Sui 20 temi
le coppie effettive hanno minimi statici rispettivamente 7,86:1 (normale),
4,50:1 (attivo) e 5,04:1 (focus su surface-alt). Gli sfondi HOST arbitrari e la
resa reale restano da verificare manualmente. API completa in LAYOUT_COMPONENTS_API.
