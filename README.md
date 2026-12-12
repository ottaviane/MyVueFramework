<!-- Generato da documentation/Wiki/manual/README.md; modificare la fonte, poi build-guide.py. -->
# MyVueFramework

**Non sostituire Laravel. Potenziarlo.**

Infrastruttura modulare per Laravel, Vue e Inertia: configurazione, autenticazione,
interfacce, amministrazione, progettazione visuale e documentazione condividono
servizi riutilizzabili. L’HOST conserva utenti, database, autorizzazioni, rotte e
codice nativo. Nessun servizio viene attivato automaticamente all’installazione.

**Versione descritta: 1.2.0-beta.3, pre-release sperimentale. Target stabile: 1.2.0.**
I tag beta.1 e beta.2 rimangono immutati. La disponibilità Composer della beta.3
richiede l’indicizzazione del tag su Packagist.
Questa documentazione non certifica la compatibilità di ogni applicativo HOST.

[Note della release](RELEASE_NOTES.md).

## Cosa include la beta.3

| Area | Capacità e confini |
| --- | --- |
| Core | MyConfig, MyDataApp, MyEvents, MyBusy, MySession e MyInertia: singleton e contesto condivisi, operazioni silenziose/bloccanti distinte |
| Interfaccia | MyLayout, componenti grafici, MyTheme con 20 temi e tre profili ergonomici; props HOST esplicite prioritarie |
| Autenticazione | MyAuth LOCAL/LDAP/HYBRID, username/email/entrambi, unico MyLogin, integrazione Fortify opzionale, MyMail nativo Laravel |
| Identità e amministrazione | MyGroups/MyUsers, separazione ADMIN/DEVELOPER, bootstrap esplicito, MyAdmin/MyDeveloper, protezioni dell’ultima identità utilizzabile |
| Applicazione nativa | MyRoutes, MyPages/MyMenu e ApplicationDesign: analisi e generazione di codice Laravel/Vue, preview/diff/hash/backup; nessun interprete proprietario obbligatorio |
| Documentazione | MyWiki JSON con opere/posizioni, revisioni, Policy, pubblicazioni e asset; guida ufficiale compilata e dimostrazioni riutilizzabili |
| PDF opzionale | PdfService, MyPdfConfigurator e consumer MyWiki; renderer WeasyPrint esterno, lanciatore fidato obbligatorio; deployment non ancora qualificato sotto FPM/worker |
| Installer | NEW/EXISTING additivi, myvue:setup interattivo e ripresa delle installazioni parziali; LEGACY A/B limitato agli import dimostrati compatibili, mai conversioni backend automatiche |
| Sviluppo | RELEASE/DEVELOPMENT/SNAPSHOT, runner esterno, manifest locali, backup/checkpoint/ripresa; RELEASE usa --release-version |

La beta.3 consolida otto patch principali e la correzione MariaDB, collaudate
dall’utente su FinalTest e Autorimessa_sviluppo. Include il centro myvue:setup,
la CLI MyConfig e l’operatore DEVELOPER, AppLayout/GuestLayout dichiarativi,
Hello.vue pubblica e le correzioni dell’attivazione incrementale.

Restano da collaudare LDAP reale e moduli opzionali. Sono rinviati l’adeguamento
incrementale delle configurazioni HOST (patch 09), l’uniformazione della diagnostica
LDAP nell’installer ordinario e il redirect predefinito del logout verso Hello.
Il deployment PDF conserva le limitazioni indicate nelle note di rilascio.

Le verifiche tecniche isolate non equivalgono al collaudo funzionale di un HOST.
I cicli principali NEW/EXISTING e diversi flussi Tester sono stati confermati
manualmente; restano da collaudare LDAP reale, SMTP/2FA, tutte le mutazioni
amministrative, Windows/HMR e gli ulteriori casi descritti nelle API.

## Requisiti

| Ambito | Contratto |
| --- | --- |
| PHP / Laravel | PHP ^8.3, Illuminate/Laravel ^13.0 come compatibilità API; usare versioni con patch di sicurezza, almeno Laravel13.46 per gli avvisi del 9 dicembre2026 |
| Frontend | Vue ^3.4, Inertia Vue ^3, Tailwind ^4, Vite ^8, plugin Vue ^6 e Laravel ^3 |
| Node | ^20.19.0 oppure >=22.12.0, secondo il tooling dichiarato |
| Moduli | Dipendenze Composer/NPM soltanto per le capacità selezionate; catalogo config/myvue-dependencies.php |
| Development Mode | Composer2.9, Git, processi PHP e symlink; transizioni consentite solo in local/development/testing |

Non sono distribuiti vendor, node_modules o bundle frontend: l’HOST compila i
sorgenti Vue/CSS. Composer deriva la versione dal tag, non da una proprietà fissa.
Per Guzzle7 usare almeno7.17.4 se presente nell’HOST. Nessun aggiornamento implicito
viene effettuato da queste indicazioni; verificare il proprio lock prima dell’uso.

## Installazione e aggiornamento

Dalla directory di un HOST compatibile, dopo l’indicizzazione del tag:

```bash
clear
composer require myvue/framework:1.2.0-beta.3
php artisan myvue:install --dry-run
```

Revisionare il piano e i consensi prima di applicarlo; autenticazione, Gate,
backup e migration restano responsabilità HOST. [Procedura completa](INSTALLATION.md).
Per aggiornare un’installazione esistente:

```bash
clear
composer require myvue/framework:1.2.0-beta.3 --with-dependencies
php artisan myvue:update --dry-run
```

Dopo approvazione del piano eseguire myvue:update, poi status e doctor in un nuovo
processo PHP. Nessuna migration è autorizzata implicitamente da un aggiornamento
Composer. Conservare il backup dell’applicativo prima del passaggio.

## Primo componente

```vue
<script setup>
import MyButton from '@MyVueFramework/UI/MyButton.vue'
</script>
<template><MyButton>Salva</MyButton></template>
```

Configurare l’alias @MyVueFramework verso resources/js del pacchetto. Il tema usa
il CSS del pacchetto, MyTheme.init e @myvueTheme prima di @vite: [API](THEME_API.md).
La guida MyWiki contiene esempi reali; non esegue codice arbitrario dai documenti.

## PDF: opzionale e non pronto per un deployment generico

L’uso dei componenti o della guida non richiede Python, WeasyPrint, Bubblewrap,
font server o worker. pdf_render è false per default. PdfService0.2.1 rifiuta la
configurazione senza lanciatore fidato; non esegue un renderer diretto alternativo.
Nessun runtime o binario viene distribuito/installato automaticamente.

WeasyPrint70.0 è stato qualificato in ambiente isolato. L’infrastruttura per-HOST
richiede identità/policy/staging privati e Bubblewrap corretto e qualificato.
Il riferimento indipendente0.13.1 ha sorgenti autenticati; la build è sospesa per
Meson/libcap development mancanti. Generazione sotto le nuove policy FPM/worker,
separazione e rollback amministrativo rimangono da verificare. I tool deployment
sono modelli sperimentali da revisionare e qualificare prima dell’applicazione,
non configuratori di sistema invocati dall’installer. [PDF Deployment](PDF_DEPLOYMENT.md).

## Sicurezza e limiti

- Backend sempre autorità: nessun privilegio viene attribuito mostrando una voce di menu.
- LDAP mantiene origini esplicite, precedenza LOCAL deterministica e provisioning HOST opt-in; niente password LDAP persistite o fusioni implicite.
- HTML storico richiede contenuti fidati o sanificati dall’HOST. MyWiki JSON non rende sicuro un renderer HTML esterno arbitrario.
- Nessuna ACTION, collaborazione simultanea, Garbage Collection automatica o nuovo renderer PDF alternativo.
- DigitalSign riconosce strutture PDF: non verifica crittograficamente firme/certificati.
- Development Mode non promette atomicità dell’intero vendor e non ripristina database.
- Le personalizzazioni dell’HOST richiedono collaudo sul proprio ambiente; la beta non è una certificazione di produzione.

## Riferimenti

[Core](CORE_API.md) · [Autenticazione e Mail](AUTH_MAIL_API.md) ·
[Gruppi](GROUPS_API.md) · [Amministrazione](ADMINISTRATION_API.md) ·
[MyTheme](THEME_API.md) · [ApplicationDesign](APPLICATION_DESIGN_API.md) ·
[MyWiki](WIKI_API.md) · [PDF](PDF_API.md) · [Development Mode](DEVELOPMENT_MODE.md) ·
[Changelog](CHANGELOG.md) · [Sicurezza](SECURITY.md) · [Attribuzioni](THIRD_PARTY_NOTICES.md).

Codice originale MIT. Le risorse terze mantengono le proprie licenze.
