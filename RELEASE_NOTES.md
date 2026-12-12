<!-- Generato da documentation/Wiki/manual/RELEASE_NOTES.md; modificare la fonte, poi build-guide.py. -->
# MyVueFramework 1.2.0-beta.3

Terza beta pubblica sperimentale, 12 dicembre 2026. Target stabile: 1.2.0.
I tag beta.1 e beta.2 restano immutati; Composer deriva la versione dal nuovo tag.

## Novità rispetto alla beta.2

Consolidamento di otto patch principali e della correzione 08.1 MariaDB,
realizzati direttamente da ChatGPT e collaudati dall’utente:

- Centro di configurazione interattivo `myvue:setup`.
- Riprogettazione della CLI MyConfig e gestione dell’operatore DEVELOPER da terminale.
- Autenticazione HYBRID e supporto nativo allo username.
- Installer unificato, recupero delle installazioni parziali e diagnostica dei servizi esterni.
- AppLayout e GuestLayout con configurazioni HOST dichiarative.
- Homepage pubblica Inertia Hello.vue.
- Correzioni dell’attivazione incrementale dei moduli.
- Compatibilità MariaDB del lock MyGroups, preservando transazioni e protezioni.

Nessun nuovo motore, dipendenza obbligatoria o indebolimento dei controlli di sicurezza.

## Collaudi confermati e relativo perimetro

| Ambiente | Evidenza |
| --- | --- |
| FinalTest | Collaudo manuale positivo delle patch consolidate, come confermato dall’utente; restano valide le evidenze registrate della guida NEW da Laravel vergine con SQLite, moduli selezionati, migration autorizzate, account, preferenze, build e accesso web LOCAL. |
| Autorimessa_sviluppo | Collaudo manuale positivo del consolidamento e della correzione MariaDB, confermato dall’utente il 12 dicembre 2026. Nessuna attestazione estesa ai moduli opzionali o all’autenticazione LDAP reale. |

Le verifiche non sono state ripetute per questa pubblicazione. Le note progressive
nel changelog conservano lo stato osservato durante lo sviluppo; la conferma
finale prevale soltanto entro il perimetro sopra riportato.

## Limitazioni residue

- Autenticazione LDAP reale ancora da collaudare; HYBRID non attesta una directory LDAP operativa.
- Moduli opzionali ancora da collaudare nei rispettivi contesti HOST.
- Adeguamento incrementale delle configurazioni HOST rinviato alla futura patch 09.
- Uniformazione della diagnostica LDAP nell’installer ordinario ancora da completare.
- Redirect predefinito del logout verso Hello ancora da completare.
- Deployment PDF per-HOST sperimentale: runtime WeasyPrint/Bubblewrap/font e lanciatore
  fidato restano prerequisiti esterni; non sono distribuiti binari, runtime Python o
  configurazioni di sistema applicate. Verifiche kernel/FPM/worker residue secondo
  [PDF Deployment](PDF_DEPLOYMENT.md); nessun fallback permissivo.

Restano validi gli ulteriori limiti documentati: HTML storico fidato o sanificato
dall’HOST, retention prudenziale senza GC automatica, nessuna ACTION o collaborazione
simultanea. Non è una certificazione di idoneità alla produzione per qualsiasi HOST.

## Installazione e aggiornamento

PHP ^8.3 e API Illuminate/Laravel ^13.0; utilizzare dipendenze con patch di sicurezza.
Non sono distribuiti vendor, node_modules o bundle frontend: compila l’applicativo HOST.

Dopo l’indicizzazione su Packagist, per installare la versione esatta:

```bash
clear
composer require myvue/framework:1.2.0-beta.3
```

Per aggiornare un’installazione esistente, dopo backup:

```bash
clear
composer require myvue/framework:1.2.0-beta.3 --with-dependencies
php artisan myvue:update --dry-run
```

Revisionare il piano prima dell’applicazione. Le configurazioni HOST personalizzate,
le credenziali, le migration e i consensi non vengono sostituiti implicitamente.
La patch 09 non è inclusa: non si presume l’allineamento automatico delle configurazioni.

[Installazione](INSTALLATION.md) · [Sicurezza](SECURITY.md) · [Changelog](CHANGELOG.md).
