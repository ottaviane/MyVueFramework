# MyVueFramework

**Non sostituire Laravel. Potenziarlo.**

Automatizzare ciò che è ripetitivo, semplificare ciò che è complesso e lasciare allo
sviluppatore la massima libertà su ciò che conta.

Offrire un’infrastruttura applicativa modulare, leggera, intuitiva e immediatamente
utilizzabile, senza compromettere la potenza e la flessibilità di Laravel.

MyVueFramework integra Laravel, Vue e Inertia con servizi e componenti opt-in.
L’applicazione HOST conserva utenti, database, autorizzazioni, rotte e logica
applicativa; può personalizzare il framework attraverso le API pubbliche.

**Prima beta in preparazione: 1.2.0-beta.1. Target stabile: 1.2.0.** Il codice corrente
è `dev-main`: la beta non è disponibile finché non viene pubblicato il relativo tag.
Implementazione, verifica tecnica e collaudo funzionale sono stati distinti.

## Disponibile nel perimetro beta

- Installer NEW ed EXISTING con integrazione additiva, piano/dry-run, gestione
  autorizzata delle dipendenze, backup, hash e ripresa. I percorsi principali hanno
  riscontri manuali; non è promessa compatibilità universale con ogni HOST.
- LEGACY A/B: analisi delle copie storiche e migrazione progressiva dei soli import
  dimostrati compatibili. Personalizzazioni e conversioni backend restano manuali.
  Verifiche tecniche su raccolte storiche; collaudo su applicativo storico reale aperto.
- Development Mode: RELEASE, DEVELOPMENT e SNAPSHOT tramite runner esterno in due
  passi, manifest locali e journal. Implementato e verificato tecnicamente con
  simulazioni; ciclo remoto reale, HMR e Windows ancora da collaudare.
- MyAuth/MyLogin e MySession integrati con guard e servizi Laravel HOST; recupero
  CSRF del login, sessioni configurabili e nessun modello User imposto.
- MyLayout, componenti grafici, MyConfig amministrativo CLI/web e MyTheme con 20 temi.
  Le props esplicite mantengono la precedenza prevista sulle configurazioni.
- Servizi opzionali Audit, LDAP, DigitalSign, storage e PDF; maturità e dipendenze
  variano per modulo. Non sono richiesti agli HOST che non li usano.

Tutti i moduli sono disattivati per default. L’installer propone i servizi da
attivare; migrazioni e operazioni ulteriori richiedono consensi distinti.

## Requisiti

| Ambito | Compatibilità dichiarata |
| --- | --- |
| PHP / Laravel | PHP `^8.3`, Laravel/Illuminate `^13.0`; nessun supporto promesso per Laravel precedenti |
| Frontend generato | Vue `^3.4`, Inertia Vue `^3`, Tailwind `^4`, Vite `^8`, plugin Vue `^6`, plugin Laravel `^3` |
| Node | `^20.19.0 || >=22.12.0` per il tooling dichiarato |
| Capacità frontend | Font Awesome Free `^6 || ^7`; Axios `^1` e Heroicons `^2` secondo il profilo |
| Development Mode | Composer `2.9.x`, Git, processi PHP nativi e symlink; transizioni solo in local/development/testing |

Le dipendenze opzionali sono nel catalogo `config/myvue-dependencies.php` e nei
suggerimenti Composer. Pinia può essere usato dall’HOST, ma non è importato dal
framework. Le menzioni di altre librerie negli esempi non sono dipendenze runtime.
Il pacchetto è distribuito con Composer: include sorgenti Vue/CSS, non un bundle NPM
precompilato. La compilazione frontend appartiene all’HOST.

## Installazione e aggiornamento

Dopo la pubblicazione effettiva della beta, dalla directory di un HOST compatibile:

```bash
clear
composer require myvue/framework:1.2.0-beta.1
php artisan myvue:install --dry-run
php artisan myvue:install
php artisan myvue:status
php artisan myvue:doctor
```

L’installer non crea automaticamente utenti o Gate amministrativi. Configurazioni,
policy, storage e database restano responsabilità HOST. Prima di applicare un piano
su un progetto esistente, effettuare un backup e revisionare le operazioni proposte.
Per versioni successive: aggiornamento Composer mirato, poi `myvue:update --dry-run`
e `myvue:update`, in un nuovo processo PHP. [Procedura completa](INSTALLATION.md).

Alias frontend `@MyVueFramework` sulla directory del pacchetto
`vendor/myvue/framework/resources/js` (adeguare un eventuale vendor custom), con
scansione Tailwind dei sorgenti e dipendenze del profilo scelto:

```vue
<script setup>
import MyButton from '@MyVueFramework/UI/MyButton.vue'
</script>

<template>
    <MyButton>Salva</MyButton>
</template>
```

Per MyTheme importare il CSS del pacchetto, inizializzare MyTheme ed eseguire
`@myvueTheme` prima di `@vite`, come descritto nelle [API tema](THEME_API.md).

## Limiti sperimentali

Build di produzione, scadenza effettiva delle sessioni, matrice completa degli
endpoint amministrativi, temi e guasti non sono certificati globalmente.
Development Mode conserva i manifest e il checkout; non garantisce rollback atomico
di vendor né ripristina database. LEGACY non include sorgenti storici privati.

Il backend MyWiki non è disponibile: non usare il frontend Wiki con HTML non
fidato senza backend, sanitizzazione e policy HOST. Documentazione resta opzionale
ed esclusa dal profilo beta raccomandato: l’aggiornamento di un allegato presenta
un rischio noto di perdita del precedente file in caso di guasto. DigitalSign
riconosce strutture PDF, **non verifica crittograficamente** firme o certificati.
LDAP richiede verifica HOST di connessione/TLS; lo storage non è un’API pubblica
per percorsi arbitrari. Isolamento grafico MyTheme rispetto all’HOST rinviato.

## Principi e obiettivi evolutivi

**Native First: configurazione visuale → generazione di codice nativo → esecuzione
nativa.** Valorizzare gli strumenti Laravel, generare codice leggibile e versionabile,
usare JSON per interscambio e database per dati realmente dinamici. L’editor visuale
non deve essere necessario durante l’esecuzione ordinaria.

Lo standard UX richiede funzioni comprensibili anche dopo due anni di inattività:
default, valore/origine attuali, effetti e momento di applicazione, esempi, ripristino
ed errori chiari, con assistenza contestuale.

LOCAL/LDAP unificati, MyMail, MyUsers/MyGroups, autorizzazioni centralizzate,
ADMIN/DEVELOPER, account di bootstrap, MyAdmin/MyDeveloper e gestione visuale di
rotte/pagine/menu sono **obiettivi futuri, non funzionalità della beta**. Richiedono
progettazione dedicata; non sono automaticamente prerequisiti della stabile 1.2.0.
MyWiki sarà l’infrastruttura documentale e contestuale, senza un secondo motore MyDocs.
[Roadmap](ROADMAP.md) e [backlog](BACKLOG.md).

## Documentazione e licenza

- [Installazione, aggiornamento e pubblicazione](INSTALLATION.md).
- [Development Mode](DEVELOPMENT_MODE.md) e [LEGACY](LEGACY_INSTALLER_API.md).
- [API Core](CORE_API.md), [componenti base](BASIC_COMPONENTS_API.md), [layout](LAYOUT_COMPONENTS_API.md), [tema](THEME_API.md).
- [Modali](MODAL_API.md), [document viewer](DOCUMENT_VIEWER_API.md), [icone](ICONS_API.md).
- [Changelog e note beta](CHANGELOG.md), [segnalazioni di sicurezza](SECURITY.md).

[MIT](LICENSE), copyright 2026 ottaviane. I materiali di terzi mantengono le proprie
licenze e attribuzioni: [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md).
Nessuna disponibilità su GitHub/Packagist è implicita nella preparazione locale.
