<!-- Generato da documentation/Wiki/manual/THEME_API.md; modificare la fonte, poi build-guide.py. -->
# MyTheme — Design System, API e integrazione

Aggiornamento 2026-12-07. Target stabile **1.2.0**; beta pubblicata
**v1.2.0-beta.1 immutata**. MyTheme/useMyTheme/catalog/ThemeBootstrap **0.2.0**,
MyThemeSelector **0.2.0**, CSS **0.5.0**, profili **0.1.0**.
Nuovo consolidamento **Da collaudare**; i precedenti riscontri utente restano acquisiti.

## Responsabilità e fonti autorevoli

- MyConfig governa configurazione generale, lock HOST e consenso alle preferenze.
  Conserva validazioni, revisioni, transazioni, Gate, import/export e console originali.
- MyDataApp conserva soltanto le preferenze personali nel namespace app/utente HOST.
- MyTheme risolve e applica tema/profilo, senza polling, nuove richieste pubbliche,
  rimontaggi o duplicazione dei singleton.
- `resources/js/Theme/themes.json` rimane l’unica fonte dei **63 token cromatici**
  e dei **20 temi**. Nessuna palette o identificativo modificato in questo intervento.
- `resources/js/Theme/profiles.json` è l’unica fonte dei valori ergonomici approvati:
  tre profili indipendenti, non 60 temi. Nessun nuovo token cromatico o dipendenza.

Temi conservati: classic, ocean, sky, sage, forest, mint, sand, ivory, terracotta,
bordeaux, lavender, plum, rose, peach, steel, nordic, graphite, midnight,
dark-forest, dark-lavender. Classic è il fallback. Ocean/Sky e Steel/Nordic
restano distinti ma vicini: ulteriori revisioni estetiche richiedono anteprime e consenso.

## Due modalità di applicazione

| Modalità | Effetto | Default |
| --- | --- | --- |
| `document` | Token/color-scheme su html; sfondo/testo del documento tramite gli stili framework | Retrocompatibile se il target manca; configurazioni NEW nuove |
| `scoped` | Token/color-scheme soltanto sulle radici `data-myvue-root` e sul portale | Configurazioni EXISTING nuove generate dall’installer; raccomandata per LEGACY |

Configurazione HOST: `myvue-framework.theme.target`. Il passaggio di un applicativo
già configurato resta esplicito: install/update non cambiano automaticamente questo
valore in file HOST esistenti. LEGACY non riscrive il bootstrap per imporre un target.

Prima di Vite, nel head Blade:

```blade
@myvueTheme
@vite(['resources/css/app.css', 'resources/js/app.js'])
```

La direttiva legge il target HOST; `@myvueTheme($nonce, 'scoped')` consente un target
esplicito e nonce CSP. Il JSON inerte espone solo catalogo pubblico, tema, profilo e
target; non legge preferenze browser, non apre sessioni e non aggiunge richieste.

```js
import MyTheme from '@MyVueFramework/Theme/MyTheme.js'
MyTheme.init({ target: 'scoped', config: props.initialPage.props.myvueConfig })
```

Con una direttiva Blade coerente non serve ripetere `target` nel JavaScript.
MyLayout/MyLogin mantengono il bootstrap idempotente esistente. Per evitare un
passaggio documentale iniziale, predisporre il target nel bootstrap Blade prima
che questi moduli vengano importati. Il cambio esplicito document→scoped ripristina
le proprietà inline HTML precedenti e rimuove soltanto il CSS anticipato di nostra proprietà.

Le radici dei componenti integrati delimitano le variabili; una radice annidata
non reimposta la palette della miniatura che la contiene. Un HOST con layout proprio
può delimitare una zona con `<section data-myvue-root>…</section>`, senza MyLayout.
Le variabili CSS inline dell’HOST continuano a prevalere secondo la cascata nativa.

`themePortal()` esportato da `Theme/catalog.js` restituisce un unico contenitore
DOM `#myvue-theme-portal`, senza listener, overlay o stacking context aggiuntivi.
MyModalContainer, MyAlertContainer, MyContextMenu, MyDocumentViewer e il portale
MyGroups lo utilizzano. MyModal diretto conserva il proprio nodo, gli attributi
HOST e il contesto dei wrapper; il container globale teletrasporta l’intero gruppo,
preservando transizioni, ID e focus. Non montare più container globali.
Il progress nativo Inertia riceve i token solo quando MyBusy ne dichiara l’ownership;
nessuna modifica al progress HOST non posseduto. I dialoghi Wiki non sono consolidati qui.

## CSS HOST e Tailwind

```css
@import 'tailwindcss';
@import '../../vendor/myvue/framework/resources/css/mytheme.css';
@source '../../vendor/myvue/framework/resources/js';
```

`@theme inline` espone gli alias `bg-my-*`, `text-my-*`, `border-my-*` senza costruire
classi da ID. Il foglio necessita della compilazione Tailwind 4 già prevista dai
componenti; il servizio di variabili MyTheme non richiede Tailwind per funzionare.
Con CSS proprietario si può compilare un foglio framework usando gli import
Tailwind `theme.css` e `utilities.css`, omettendo `preflight.css`: nessun reset globale
imposto da MyTheme. Non modificare indiscriminatamente il Preflight HOST.

In modalità scoped MyTheme non cambia body/html, tipografia HOST, color-scheme
HOST, selezione o focus estranei. Il Preflight eventualmente importato dal CSS
HOST può invece modificare margini, titoli e font indipendentemente da MyTheme.
La delimitazione è una responsabilità di tema, **non una barriera contro qualsiasi
CSS HOST**: regole generiche unlayered/`!important` possono prevalere sulle utility
Tailwind dei componenti. Organizzare la cascata o gli override HOST espliciti;
non è introdotto Shadow DOM né un reset globale per neutralizzarli.

## Profili ergonomici

| Token CSS | Compatto | Normale | Confortevole | Responsabilità |
| --- | --- | --- | --- | --- |
| `--my-control-height` | 28px | 36px | 44px | Minimo dei controlli standard |
| `--my-control-padding-x` | 8px | 12px | 16px | Padding orizzontale |
| `--my-control-padding-y` | 4px | 8px | 10px | Padding verticale |
| `--my-ui-font-size` | 14px | 14px | 16px | Testo dei controlli |
| `--my-ui-gap` | 4px | 8px | 12px | Gruppi toolbar/microguide |
| `--my-row-height` | 28px | 36px | 44px | Righe interattive MyTree |
| `--my-icon-size` | 14px | 16px | 18px | Icone dei controlli standard |

Normale pubblica i token ma **non riscrive la geometria corrente**: preserva MyGroups,
MySplit e i controlli con dimensioni consolidate. Compatto/Confortevole adattano
MyButton, MyInput e MySmartSelect standard; toolbar, microguide e righe MyTree
consumano i token pertinenti. Nessuna modifica globale a font-size o spaziatura Tailwind.
Una size esplicita, preferenza di size o configurazione generale del componente
prevale sul profilo: `hasMyConfigPropOverride()` legge la stessa provenienza del resolver,
non introduce una seconda precedenza. Gli stili inline/override HOST restano disponibili.
Su pointer coarse i controlli standard conservano target minimi di 44px; dimensioni
HOST intenzionalmente forzate richiedono verifica autonoma dell’area interattiva.
`prefers-reduced-motion` disattiva le transizioni nelle sole radici framework.

## Configurazione e preferenze

| Chiave MyConfig | Default | Contratto |
| --- | --- | --- |
| `theme.active` | `classic` | Tema generale; enumerazione dai temi validati PHP |
| `theme.profile` | `normal` | `compact`, `normal`, `comfortable`; generale |
| `theme.personal_enabled` | `false` | Consenso generale alle preferenze personali |
| `theme.button_variant` | `secondary` | Contratto precedente invariato |
| `theme.badge_color` | `secondary` | Contratto precedente invariato |

Le prime tre chiavi non sono preferenze/temporanei MyConfig ordinari: il valore
generale resta separato. Per le preferenze MyTheme serve un contesto MyDataApp HOST
inizializzato, appName stabile e userKey autenticata diversa da `guest`.
Lo schema additivo registra `mytheme.appearance`: `{theme,profile}` oppure null,
scope user, lifetime permanent, storage local. Nessuno storage parallelo.

Precedenza: **policy/lock HOST → anteprima autorizzata → preferenza personale
consentita → generale MyConfig → default**. Un lock HOST di theme.active o
 theme.profile disabilita conservativamente tutta la personalizzazione personale.
Una policy disabilitata ignora le preferenze conservate, senza cancellarle.
Le anteprime amministrative continuano a richiedere MyConfig.loadAdmin e capacità manage;
le anteprime personali non effettuano chiamate amministrative.

Una preferenza personale non viene inclusa nell’export generale MyConfig.
Cambio utente/app e guest annullano l’anteprima e cambiano il namespace MyDataApp;
resetContext annulla anche richieste pendenti tramite l’evento additivo
`my-config:context-reset`. Smontare il composable cancella solo l’anteprima posseduta.
Revoca della policy/degrado MyConfig annullano le anteprime pertinenti; il focus
ricontrolla le autorizzazioni amministrative come prima. Una revoca remota è
osservabile alla normale rilettura MyConfig/focus, non tramite notifiche push.
In indisponibilità si conserva l’ultimo generale valido, ignorando le preferenze non
più autorizzabili. Se lo storage browser fallisce, usare il generale e segnalare l’errore.

## API frontend

| API | Contratto |
| --- | --- |
| `MyTheme.init({target?,config?})` | Singleton idempotente; target document/scoped |
| `state` | Readonly: saved/active/preview/tokens/loading/configLoading/configStatus/error; profile/savedProfile/previewProfile/target/personalAllowed/provenance |
| `catalog`, `profiles`, `get(id?)` | Cataloghi readonly; get sconosciuto restituisce Classic |
| `preview(id, {profile?,personal?})` | Promise; default amministrativa, personal=true solo con policy/contesto validi; nessuna persistenza |
| `cancelPreview()` | Invalida richieste pendenti e ripristina il valore effettivo risolto |
| `savePreference(id,profile?)` | Salva tema/profilo personali via MyDataApp; nessuna scrittura generale |
| `resetPreference()` | Ripristina la configurazione generale nel contesto corrente |

Il composable `useMyTheme()` restituisce gli stessi state/catalog/profiles,
computed activeTheme/savedTheme/previewTheme/tokens/loading/error, preview,
cancelPreview, savePreference e resetPreference. Lo scope dell’anteprima è automatico;
la variante interna con proprietario rimane compatibile.

Eventi MyEvents `my-theme:changed/preview/cancelled/error`:
`{active,saved,preview,profile,reason}`, mai risposte amministrative o credenziali.
`provenance`: general/personal/preview. `saved` resta sempre il tema generale,
anche se la preferenza personale determina `active`.

```js
const theme = useMyTheme()
await theme.preview('midnight', { personal:true, profile:'comfortable' })
// Annulla non persiste; Conferma è un’operazione separata:
theme.savePreference('midnight', 'comfortable')
theme.cancelPreview()
```

## Selettore originale

`MyThemeSelector.vue` conserva props definition, modelValue, savedValue, defaultValue,
readonly, busy, mode, endpoints, httpClient, eventi update:modelValue/reset/apply/
cancel/saved/error/conflict. La nuova prop `purpose` vale `general` per default.

- general + mode=draft: integrazione originale con il form MyConfig e relativo CAS.
- general + standalone: lettura/salvataggio MyConfig autorizzati con revisione.
- personal: scelte con anteprima immediata, profilo, Conferma, Annulla, Ripristina
  impostazioni generali; nessuna lettura/scrittura amministrativa. Il salvataggio
  emette `saved` con `{personal:true}`. La policy disabilitata mostra il motivo.

```vue
<MyThemeSelector purpose="personal" />
```

## Contrasto, verifiche e limiti

Palette inalterate. ThemeCatalog mantiene le 102 coppie di controllo per tema,
colori esadecimali e overlay alfa, estensioni HOST additive senza collisioni.
Ogni superficie usa la coppia background/foreground, incluse le attenuate.
I colori oro folder e viola developer rimangono semantici, non ruoli attribuiti dal colore.

MySmartSelect 1.3.0 usa input-background/input-text, placeholder, surface-hover,
selection/on-selection e stati disabilitati senza opacità globale. MyDocumentViewer
adotta la palette per la cornice; il bianco di PDF/immagini resta un colore del contenuto.

| Tema scuro | Riepilogo prima → dopo | Valore selezionato prima → dopo |
| --- | --- | --- |
| Graphite | 2,909 → 10,933:1 | 1,338 → 12,564:1 |
| Midnight | 3,032 → 10,984:1 | 1,395 → 13,095:1 |
| Dark Forest | 2,776 → 11,038:1 | 1,277 → 11,987:1 |
| Dark Lavender | 2,842 → 10,879:1 | 1,307 → 12,272:1 |

Valori da colori effettivi nel browser, testo di riepilogo su surface. Testo normale
≥4,5:1, grande e grafica significativa ≥3:1 nei casi applicabili; disabled e bordi
decorativi hanno criteri distinti. Non è una certificazione WCAG generale.

Verifiche tecniche e build non sostituiscono il collaudo visivo dell’utente. In Tester
`/core/my-theme` offre personalizzazione autorizzata e galleria di 20 miniature con
3 controlli originali per i profili, senza modificare il tema generale. Restano da
valutare manualmente browser differenti, forced-colors, CSS HOST arbitrari,
contenuti documentali reali, CSP effettiva e giudizio estetico sulle palette.

## Collaudo manuale essenziale

1. In Tester rileggere il catalogo con `myvue:config --list`. Dopo aver fermato i
   vecchi writer, attivare il nuovo catalogo con la revisione corrente attraverso
   `--activate-catalog --revision=… --dry-run` e poi la stessa operazione senza dry-run,
   con conferma esplicita. Non occorre alcuna migration.
2. In Configurazione → Tema abilitare theme.personal_enabled e scegliere il profilo
   generale; MyConfig console/web devono restare coerenti. Nessuna attivazione è stata
   eseguita automaticamente durante questo lavoro.
3. Aprire `/core/my-theme`, provare tema/profilo, Annulla e Conferma. Conservare una bozza
   nel campo dimostrativo; cambiare tema non deve perdere il contenuto o rimontarlo.
4. Ricaricare: preferenza conservata; cambiare utente/app: isolamento; disabilitare
   policy/lock HOST: ritorno al generale; Ripristina rimuove la preferenza corrente.
5. Provare Classic/Midnight, poi la galleria completa, MyGroups Normale, Split,
   microguide, focus delle modali, menu, toast e viewer, desktop/mobile/touch.
6. In un HOST di sviluppo scegliere scoped nel bootstrap coerente: body, font,
   controlli e focus esterni devono restare HOST. Distinguere l’effetto del Preflight.
7. Provare resetContext, uscita dalla pagina con anteprima, revoca permessi e backend
   temporaneamente indisponibile. Nessuna anteprima deve riapparire da una risposta tardiva.
