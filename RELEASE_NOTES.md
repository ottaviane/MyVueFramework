<!-- Generato da documentation/Wiki/manual/RELEASE_NOTES.md; modificare la fonte, poi build-guide.py. -->
# MyVueFramework 1.2.0-beta.2

Seconda beta pubblica sperimentale, 11 dicembre 2026. Target stabile: 1.2.0.
Queste note sono predisposte per la pubblicazione del tag; la disponibilità Composer
richiede l’indicizzazione su Packagist. La beta.1 rimane immutata.

## Principali novità rispetto alla beta.1

- Autenticazione LOCAL/LDAP con unico MyLogin, identificativo username/email/entrambi,
  integrazione Fortify opzionale, MyMail e gestione esplicita dell’origine delle identità.
- MyGroups, MyUsers e centro amministrativo MyAdmin/MyDeveloper, con controlli backend,
  separazione ADMIN/DEVELOPER e protezioni delle ultime identità utilizzabili.
- MyRoutes, MyPages/MyMenu e ApplicationDesign per analizzare e progettare l’applicativo
  producendo sorgenti nativi Laravel/Vue, con anteprima, consensi, hash, backup e journal.
- MyBusy e consolidamento delle infrastrutture condivise, componenti grafici, MyTheme
  con venti temi e profili ergonomici, MyConfig e preferenze personali.
- MyWiki con contenuti JSON, revisioni, Policy, pubblicazioni e asset; guida ufficiale
  con esempi compilati dai componenti originali. Ottimizzata la costruzione dell’albero
  senza cache autorizzative persistenti o riduzione delle restrizioni.
- PdfService e MyPdfConfigurator opzionali: profili editoriali e consumer MyWiki;
  generazione subordinata a un deployment del renderer sicuro e qualificato.
- Correzioni dell’installer, rivalutazione post-migration in un processo nuovo e
  consolidamento del Development Mode RELEASE/DEVELOPMENT/SNAPSHOT.

## Aggiornamento

PHP ^8.3 e API Illuminate/Laravel ^13.0; utilizzare versioni con patch di sicurezza,
almeno Laravel 13.46 e, se presente, Guzzle 7.17.4 nella linea 7.
Il framework non distribuisce né aggiorna implicitamente le dipendenze degli HOST.

Dopo il backup e l’indicizzazione della beta.2:

```bash
clear
composer require myvue/framework:1.2.0-beta.2 --with-dependencies
php artisan myvue:update --dry-run
```

Revisionare il piano prima di applicarlo. Moduli, Gate, account bootstrap e migration
richiedono scelte esplicite; l’autenticazione HOST esistente rimane di proprietà HOST.

**Modifica CLI:** il vincolo RELEASE dei comandi Development Mode si specifica con
`--release-version`, sostituendo l’opzione in conflitto con Symfony Console.
Non esiste un alias della precedente `--version`; l’opzione globale Symfony resta nativa.

**PDF:** PdfService 0.2.1 richiede sempre il lanciatore fidato; il vecchio percorso
renderer diretto delle prove isolate è rimosso. Nessun fallback permissivo.

## Maturità e limiti

I cicli principali NEW/EXISTING e diversi flussi Tester sono stati collaudati
manualmente; le prove tecniche su fixture isolate non certificano un HOST reale.
LDAP/SMTP/2FA, tutte le mutazioni amministrative e ulteriori scenari HMR/Windows
richiedono collaudo nel contesto dell’applicativo.

La generazione PDF è opzionale e disattivata per default. Non sono inclusi Python,
WeasyPrint, Bubblewrap, font server o binari compilati. Il deployment per-HOST
rimane sperimentale: build del Bubblewrap indipendente e prove kernel/FPM/worker
sono pendenti. Gli applicativi che non usano il renderer non richiedono tali prerequisiti.

HTML storico solo fidato o sanificato dall’HOST. Nessuna ACTION, collaborazione
simultanea o Garbage Collection automatica. Development Mode non promette
atomicità dell’intero vendor o ripristino dei database. Non usare questa beta
come attestazione di idoneità alla produzione.

[Installazione](INSTALLATION.md) · [Sicurezza](SECURITY.md) ·
[PDF Deployment](PDF_DEPLOYMENT.md) · [Changelog](CHANGELOG.md).
