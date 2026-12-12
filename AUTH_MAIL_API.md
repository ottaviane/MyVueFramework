<!-- Generato da documentation/Wiki/manual/AUTH_MAIL_API.md; modificare la fonte, poi build-guide.py. -->
# MyAuth LOCAL/LDAP e MyMail

Aggiornamento: 2026-12-06. Implementazione **Unreleased**, destinazione stabile
1.2.0. La beta pubblica 1.2.0-beta.1 rimane immutata e non include queste aggiunte.
Nuovi flussi **Da collaudare**; nessuna attivazione effettuata negli HOST reali.

## Ownership e requisiti

MyAuth gestito è un opt-in distinto dall’adapter Auth originario. Con
`auth.managed.enabled=false` non registra callback/rotte Fortify, non cambia
provider utenti o password broker HOST; login legacy `u/p` e logout restano validi.
Un EXISTING con Fortify proprio può continuare così: non selezionare `auth_managed`.

`auth_managed` dipende da `auth`, `config`, `inertia` e da Laravel Fortify `^1.37`
opzionale. Il pacchetto base non richiede Fortify. `mail` dipende da `config` e dal
Mail nativo Laravel 13. MySession resta indipendente: il login Fortify rigenera la
sessione del guard HOST, logout la invalida; MySession legge la stessa sessione.
Nessun secondo store, autenticatore o database di utenti viene creato.

Prima dell’opt-in concordare la proprietà di login/logout, registrazione,
recupero password e 2FA: non possono essere gestiti contemporaneamente da due
provider. Callback Fortify già presenti o rotte oscurate fermano il bootstrap;
non vengono rimossi automaticamente. Una cache precedente con controller Fortify
privi del middleware gestito è negata prima dell’esecuzione, anche se compilata
con feature diverse; Doctor segnala il bootstrap mancante. Svuotare/rigenerare
la cache rotte dopo l’opt-in. I nomi nativi login/logout sono obbligatori.
La gestione usa lo stack web Laravel, guard stateful e middleware nativi; i vecchi
array `auth.routes.*_middleware` riguardano il solo adapter legacy. Rotte account
native `/register`, `/forgot-password`, `/reset-password`, `/email/verify`,
`/two-factor-challenge`, `/user/*` richiedono namespace URI liberi.

Configurazione privata `config/myvue-framework.php` (estratto da integrare,
non sostituzione del file HOST):

```php
'auth' => [
    'enabled' => true,
    'guard' => null, // guard Laravel predefinito; non deve essere stateless
    'username_column' => 'email',
    'success_redirect' => '/myvue',
    'logout_redirect' => '/login',
    'managed' => [
        'enabled' => true,
        'request_isolated' => true, // solo dopo verifica del lifecycle PHP-FPM
        'page' => 'MyVue/Auth',
    ],
],
```

Occorrono MyConfig attivo/schema pronto e il catalogo aggiornato. Nessuna lettura
DB durante la registrazione delle rotte o del provider. Le policy vengono lette
per richiesta; MyConfig indisponibile impedisce l’uso delle policy di sicurezza.
Lifecycle persistenti/concorrenza Octane non certificati: non dichiarare
`request_isolated=true` per aggirare questa condizione.

## Parametri pubblici MyConfig

Il catalogo JSON rimane unico per PHP, Artisan e interfaccia amministrativa.
Tutte le nuove policy Auth sono amministrative, senza preferenze personali,
props o override temporanei. Titoli, descrizioni, tooltip ed esempi nel catalogo.

| Chiave | Default | Effetto |
| --- | --- | --- |
| auth.mode | LOCAL | Provider generale; in LDAP coesistono identità LDAP e amministratori LOCAL espliciti |
| auth.local_admin_enabled | true | Accesso LOCAL in LDAP riservato ad ADMIN/DEVELOPER effettivi; configurazione protetta |
| auth.registration | false | Registrazione LOCAL, senza ruoli/gruppi iniziali |
| auth.email_verification | false | Notifiche native e middleware opt-in `myvue.verified` |
| auth.password_reset | true | Password broker Laravel, SMTP pronto necessario |
| auth.password_change | true | Password attuale + nuova password confermata |
| auth.two_factor | false | Gestione/enrollment 2FA; un fattore confermato resta richiesto al login anche con false |
| auth.remember | false | Cookie remember Laravel per identità LOCAL anche in modalità generale LDAP; mai per identità LDAP |
| mail.enabled | true | Interruttore operativo, subordinato al flag modulo HOST mail.enabled=false per default |

Le capacità UI provengono dalla risposta Inertia: una pagina di login già aperta
va riletta per mostrare una policy cambiata altrove; il backend usa sempre quella
corrente alla richiesta, senza fidarsi delle capacità client.

Efficacia alla prossima richiesta. Il provider gestito rivalida le sessioni e i
cookie remember: in modalità LDAP un LOCAL che perde le prerogative amministrative
non può continuare l’accesso. Il middleware web elimina la sessione non più valida.
La sola disattivazione delle nuove emissioni remember non ruota tutti i token HOST. Nessuna password LDAP o credenziale
SMTP nel catalogo, in esportazioni MyConfig o props Inertia.

## LOCAL: delega nativa

Controller e pipeline Fortify gestiscono login/logout, throttle, password broker,
token reset, session fixation, TOTP e recovery codes. Il broker dedicato
`myvue-local` decora il provider HOST soltanto per escludere identità LDAP dal
recupero password; provider e broker originali restano disponibili all’HOST.

Le action predefinite supportano il modello Eloquent standard name/email/password;
modelli differenti richiedono action HOST configurate in
`auth.managed.actions.create_user/reset_password/update_password`, implementando
`CreatesNewUsers`, `ResetsUserPasswords`, `UpdatesUserPasswords` Fortify. Non viene
imposto un modello User specifico o creato un account bootstrap. Validazione/hash
password nativi Laravel; registrazione accetta solo name/email/password, senza
mass assignment di ruoli o privilegi.

Verifica email: modello `MustVerifyEmail`, colonna verificata e SMTP configurato.
Proteggere le pagine pertinenti con `auth` e `myvue.verified`; il middleware HOST
`verified` originale non viene sostituito. Le nuove registrazioni con verifica
abilitata sono rifiutate prima del salvataggio se il modello non implementa il
contratto. Il listener Registered esterno mantiene il comportamento HOST. Come nel flusso
nativo, un guasto SMTP dopo la creazione non elimina l’account: l’interfaccia
segnala questo caso; usare login e reinvio verifica dopo aver ripristinato SMTP.

2FA: trait `Laravel\Fortify\TwoFactorAuthenticatable`, schema HOST
`two_factor_secret`, `two_factor_recovery_codes`, `two_factor_confirmed_at` e
APP_KEY sicura. Schema/trait vengono verificati prima delle operazioni 2FA; nessuna
migration viene eseguita automaticamente. Attivazione con QR e conferma codice,
lettura recovery codes e disattivazione protette da conferma password e throttle.
Verificare manualmente gli account 2FA preesistenti (soprattutto setup storici senza
conferma): nessuna conversione o reinterpretazione automatica dei dati HOST.

## LDAP e provisioning approvato

`auth.mode=LDAP` usa il client generico `LdapCoreService` recuperato dal patrimonio
storico. Non importa AuthServer applicativi, domini istituzionali, associazioni
per username/email o salvataggio di password del backend storico.

Configurare privatamente `ldap.enabled`, `gc_host`, `gc_port`, `base_dn`, `bind_dn`,
`bind_password`, `net_timeout` (1–30 s), `timelimit`. URI esplicita `ldaps://` con
`use_tls=false`, oppure `ldap://` con `use_tls=true` (StartTLS); certificato
verificato tramite CA del sistema. Timeout ricerca finito, referrals disabilitati,
filtro escaped e un solo risultato. Un bind servizio privato cerca il DN; il bind
utente verifica la password nella stessa connessione dedicata e poi la chiude.
Errore directory/mapping → 503 comprensibile, credenziali errate → diniego;
**mai fallback LOCAL** e nessuna password LDAP persistita dal framework.

`auth.managed.ldap`:

| Opzione | Contratto |
| --- | --- |
| directory | Identificativo HOST stabile della directory, non il suo indirizzo di rete |
| identity_attribute | Attributo stabile/univoco, default entryUUID; objectGUID per AD se validato dall’HOST |
| filter | Default `(uid={username})`; esattamente un placeholder, sostituito con escape LDAP |
| identity_resolver | Classe che implementa LdapIdentityResolver |
| provisioning | false; opt-in separato alla creazione |
| provisioner | Classe che implementa LdapAccountProvisioner |

`LdapIdentity` contiene solo `directory` ed `externalId` (base64 dei byte dell’ID
LDAP), mai password o attributi personali. Non inviarlo al frontend. Nessuna
normalizzazione distruttiva dell’ID; mapping HOST con confronto esatto/case-sensitive.

```php
interface LdapIdentityResolver {
    public function resolve(LdapIdentity $identity): ?Authenticatable;
    public function isLinked(Authenticatable $user): bool;
}
interface LdapAccountProvisioner {
    public function provision(LdapIdentity $identity): Authenticatable;
}
```

Sequenza automatica: verifica LDAP → resolver → se mapping assente e opt-in,
provisioner HOST → rilettura del mapping → confronto ID utente → rilettura tramite
provider del guard → login Laravel. Senza opt-in un mapping assente nega l’accesso;
mapping non confermato o collisione interrompono il login.

Il provisioner HOST realizza una **transazione unica** utente+mapping con vincolo
univoco directory+ID stabile, idempotenza concorrente e rollback completo. Non
assegna gruppi, ruoli o privilegi; nessuna password LDAP, password fissa, fusione
con account LOCAL per email/nome o bootstrap amministrativo. Per campi personali
obbligatori applicare una policy HOST verificata; non inventare email, non
contrassegnare email come verificate. Collisioni/collegamenti preesistenti richiedono
una procedura manuale. Queste garanzie dell’adapter devono essere collaudate dall’HOST:
il Package verifica contratto e rilettura, non può attestare lo schema applicativo.
Conservare il resolver anche tornando a LOCAL, affinché identità LDAP non diventino
account LOCAL per mancanza del mapping. Nessuna tabella utenti/gruppi imposta.
Registrazione, reset/cambio password, verifica email e 2FA LOCAL sono esclusi per
LDAP; sessione e autorizzazioni continuano a essere Laravel.

## Frontend e API

`Auth/MyAuthPage.vue` riceve `authScreen`, `myvueAuth`, `passwordResetToken`, `email`
e un `httpClient` Axios opzionale (fallback client HOST globale, poi Axios);
compone **lo stesso MyLogin** per LOCAL e LDAP. Le altre schermate invocano gli
endpoint Fortify, senza replica di password broker/TOTP o persistenza client.
Lo stub HOST `Auth.vue.stub` è pubblicabile con tag `myvue-auth-page`.
`MyLogin` aggiunge `capabilities` opzionale e `v-model:remember=false`; vecchie
props/eventi restano validi. In email/both non tronca il dominio,
neppure con cleanUsernameDomain=true. La prop storica vale soltanto se esplicita
in modalità username. Link registrazione/reset e remember
seguono le capacità pubbliche. UI a tema MyTheme e messaggi italiani.

MyAuth/useMyAuth conservano tutte le API precedenti e aggiungono:

| API | Significato |
| --- | --- |
| capabilities | computed sulle props Inertia myvueAuth, nessuna copia dell’identità |
| completeTwoFactor({code?, recovery_code?}, options?) | Stesso lock/trasporto del login, endpoint two-factor.login.store; nessun retry CSRF |
| onLoginChallenge(callback) | Evento my-auth:login-challenge: solo fattore aggiuntivo richiesto |

La prima risposta `{two_factor:true}` ritorna `{esito:'CHALLENGE',redirect}`,
senza login-success. Il successo si emette solo dopo autenticazione conclusa.
Gli eventi contengono esclusivamente operationId/entryPoint/outcome/reason/httpStatus/
retried, mai credenziali, codici o QR. Registered/Login/Verified/PasswordReset e
notifiche native continuano a essere gestiti da Laravel; non equivalgono a eventi
DOM. Le registrazioni non simulano un evento DOM login.

ShareInertiaData condivide myvueAuth solo nel flusso gestito; endpoint e campi
usernameInput/passwordInput sono forniti dal backend. Il recupero 419 conserva
il solo replay dopo rifiuto CSRF marcato **prima** del controller, senza Sanctum.
Password/codici rimangono in RAM, vengono ripuliti al completamento/smontaggio e
sono esclusi dal flash degli input Laravel. Non registrare richieste Axios,
notifiche di reset, QR o eventi Laravel Failed integrali nei log HOST: possono
contenere dati riservati nativi. Nessuna libreria aggiunta per telemetria/storage.

## MyMail: SMTP Laravel e autorizzazioni

Configurare `config/mail.php`/ambiente privato nativi: MAIL_MAILER=smtp,
MAIL_HOST, MAIL_PORT, MAIL_SCHEME, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS.
Non inserire segreti in MyConfig. Flag HOST `mail.enabled=false` per default,
`mail.mailer=null` usa mail.default; `require_tls=true`, `timeout=15` (1–60 s).
MyMail impone TLS e verifica certificato; MAIL_URL non può disabilitarli.
Trasporti log/array non attestano un invio e non sono considerati pronti SMTP.
Disabilitazione TLS ammessa solo per infrastruttura locale/testing esplicita.

Laravel usa Symfony Mailer: richiedere versioni con correzioni TLS
`^7.4.24 || ^8.1.12`; nessun aggiornamento automatico effettuato in questa fase.
Riferimenti primari: [Mailer TLS](https://symfony.com/doc/current/mailer.html),
[correzione require_tls](https://symfony.com/blog/cve-2026-133751-mailer-s-require-tls-can-be-bypassed-by-a-man-in-the-middle).

| API | Garanzie |
| --- | --- |
| MyMailService::check() | Configurazione sanitizzata, ready/issues/mailer/tlsRequired/credentialsConfigured/deliveryVerified=false; sola lettura, nessuna connessione SMTP |
| assertReady($nativeNotifications=false) | Ferma invio non pronto; per auth il profilo deve coincidere con mail.default |
| sendTest($recipient,$actor='console') | Mail Laravel sincrono, max 3 tentativi/ora per actor, errori generici; accepted non significa consegnato |
| myvue:mail | Controllo statico; exit 0 soltanto se pronto |
| myvue:mail --send-test --to=… | Invio solo con mail.console_send=true e conferma interattiva o --yes |
| GET /myvue/mail | Diagnostica HTTP con web/auth/throttle e Gate mail.ability obbligatorio |
| POST /myvue/mail/test | Prova esplicita con recipient; stessa protezione più CSRF |

Rotte disattivabili/prefix configurabile. Il Gate è HOST, nessun admin implicito.
`Mail/MyMail.vue` riceve endpoints {checkUrl,testUrl}, httpClient opzionale,
emette checked/sent/error senza destinatari; conferma esplicita prima della prova.
MyConfig.vue aggiunge `mailEndpoints`: pannello Mail visibile solo quando l’HOST
condivide endpoint autorizzati; Gate riesaminato a ogni richiesta.
Lo stub Config.vue 0.2.0 passa `myvueMail`, aggiornabile attraverso hash/backup/CAS
esistenti senza modificare wrapper personalizzati.

Template test `myvue::mail.test` pubblicabile con `myvue-mail-views`; notifiche di
verifica/reset rimangono native Laravel, personalizzabili con Notification/MailMessage
HOST e viste vendor Laravel. Nessun motore di template o coda parallelo. I controlli
non verificano raggiungibilità, certificato remoto o consegna: serve la prova invio.

## Chiusura implementazione iniziale — 2026-12-06

Conferma utente di completamento del perimetro iniziale. Ripetuta su richiesta la
compilazione di produzione tramite lo script build di Tester, includendo i nuovi
componenti mediante alias Composer: esito positivo, nessun errore o avviso.
Configurazione/output temporanei rimossi; nessuna modifica funzionale HOST.

Controllo mirato SMTP: lock e installato Tester riportano symfony/mailer v7.4.24
(e symfony/mime v7.4.24); Composer InstalledVersions conferma Mailer v7.4.24.
L’API setRequireTls è presente e il vincolo del catalogo ^7.4.24 || ^8.1.12 è
soddisfatto. Sono le soglie correttive dei due avvisi segnalati:
[require_tls / HELO](https://symfony.com/blog/cve-2026-133751-mailer-s-require-tls-can-be-bypassed-by-a-man-in-the-middle),
[risposte dopo STARTTLS](https://symfony.com/blog/cve-2026-133755-mailer-trusts-replies-that-a-man-in-the-middle-injects-right-after-starttls).
Nessun aggiornamento dipendenze necessario o eseguito. Questo controllo non è un
audit generale delle dipendenze e non attesta TLS remoto o consegna email.

Le verifiche funzionali restano in BACKLOG, nessuna nuova campagna avviata.
Versioni sorgenti invariate: nessuna correzione funzionale necessaria per la build.
Questo riscontro appartiene alla fase precedente a MyGroups; nel sorgente corrente
MyGroups è implementato. Contratti e limiti attuali in [GROUPS_API](GROUPS_API.md).

## Attivazione e collaudo manuale essenziale

Solo su un HOST di collaudo autorizzato; non eseguito sugli applicativi reali.

1. Conservare auth propria per un EXISTING non opt-in e verificare che nulla cambi.
   Per opt-in nuovo, installare Fortify opzionale soltanto con consenso dedicato;
   predisporre moduli config/inertia, schema MyConfig e Gate già previsti. Non
   lanciare fortify:install: creerebbe scaffolding HOST non richiesto.
2. Pubblicare il wrapper senza --force e predisporre un entry/resolver Inertia con
   alias @MyVueFramework. Richiedere i requisiti auth_managed/mail con il normale
   piano dry-run installer; non abilitare flag gestiti prima di ownership/lifecycle.

```bash
clear
php artisan vendor:publish --tag=myvue-auth-page
php artisan vendor:publish --tag=myvue-mail-views
php artisan myvue:config --list
```

3. Per un archivio esistente aggiornare il catalogo dopo aver drenato i vecchi
   writer. Usare la revisione mostrata da --list (non il solo numero) e il consenso
   console HOST; questo attiva il catalogo, **non esegue migration**.

```bash
clear
read -r -p 'Revisione MyConfig completa: ' MYVUE_REVISION
php artisan myvue:config --activate-catalog --revision="$MYVUE_REVISION" --dry-run
php artisan myvue:config --activate-catalog --revision="$MYVUE_REVISION" --yes
php artisan myvue:config --customize
```

4. Configurare managed.page/request_isolated e ownership; default LOCAL.
   Scegliere MyConfig policy email/reset false finché SMTP non è pronto. Per 2FA
   esaminare le migration native Fortify e predisporre **solo** schema autorizzato
   con il modello HOST; non pubblicare/eseguire indiscriminatamente migration
   Fortify/passkeys o migration pendenti. Nessuna migration MyMail richiesta.
5. Configurare SMTP privato, flag mail, Gate e consenso console. Poi:

```bash
clear
php artisan myvue:mail
php artisan myvue:doctor
php artisan route:list --path=two-factor
```

6. Se autorizzato all’invio reale, inviare a una propria casella di collaudo:

```bash
clear
read -r -p 'Destinatario prova: ' MYVUE_MAIL_RECIPIENT
php artisan myvue:mail --send-test --to="$MYVUE_MAIL_RECIPIENT"
```

Doctor ordinario considera incompleta la disponibilità LDAP in LDAP/HYBRID
quando mancano directory, mapping o configurazione protetta. AuthReadiness
0.4.0 distingue l'assenza di configurazione da errori bloccanti: nella sola
verifica di installazione HYBRID (`myvue:doctor --installation-check`) l'assenza
può essere PENDING (exit 3 in assenza di altri ERROR). Non cambia la policy
runtime, l'esito rigoroso di Doctor ordinario o il requisito di TLS verificabile.
La disponibilità LOCAL deve comunque essere verificata nel browser.

7. LOCAL: login/logout, sessione condivisa, remember negato/consentito; registrazione
   off/on senza privilegi, verifica email/link firmato, reset token monouso/scaduto,
   cambio password con verifica attuale, QR+conferma TOTP/recovery code monouso,
   challenge obbligatorio dopo disabilitazione enrollment. Conferma password prima
   delle modifiche 2FA. Provare 419 marcato, un solo replay e 419 non marcato negato.
8. LDAP: configurare directory di collaudo e adapter HOST; login valido/errato,
   directory irraggiungibile/certificato invalido, filtro senza risultato/ambiguo,
   nessun mapping senza provisioning, provisioning opt-in ripetuto/concorrente,
   collisione con LOCAL senza fusione. Verificare assenza password e privilegi
   nei dati persistiti. Nessuna funzione LOCAL o fallback disponibile in LDAP.
9. Negare Gate mail/MyConfig e provare endpoint diretti; assicurarsi che segreti
   non compaiano in Inertia/log/export. Provare MyConfig indisponibile: policy
   gestite negate. Ripetere solo i casi necessari ai difetti effettivamente emersi.

Verifiche di sviluppo eseguite: lint puntuale PHP; parser SFC/JS; provider/contratti/
rotte serializzabili e opt-out in applicazione temporanea, mapping/provisioning simulati in
RAM e trasporto login simulato senza HTTP. Successivamente, su autorizzazione
utente del 2026-12-06, compilazione di produzione **positiva** tramite lo script
`npm run build` di Tester (Vite 8.4.1): entry app/CSS e ingresso temporaneo che
importa MyAuthPage/MyMail mediante l’alias Composer @MyVueFramework già presente.
Il controllo mantiene entrambi i componenti nel bundle, senza modificarne l’HOST
per renderli raggiungibili. Output/configurazione di verifica temporanei rimossi;
nessuna modifica a pagine, autenticazione, Vite o database di Tester.
Nessun HOST avviato, invio SMTP, LDAP reale, migration, installazione o suite.
Collaudo end-to-end residuo: la compilazione non attesta i flussi funzionali.


## Infrastruttura amministrativa — aggiornamento 2026-12-06

MyUsers, bootstrap guidato e dashboard modulari MyAdmin/MyDeveloper sono implementati
inizialmente in Unreleased, **Da collaudare**. Contratti, migration separata,
configurazione HOST, procedure console, transizione LDAP e limiti in
[ADMINISTRATION_API.md](ADMINISTRATION_API.md). Nessun cambiamento alla beta pubblica
1.2.0-beta.1 o ad applicativi reali; target stabile 1.2.0. MyGroups rimane l’autorità
per le prerogative, MyConfig l’unico motore delle configurazioni.


## Decisione definitiva: amministratori LOCAL e utenti LDAP — 2026-12-06

Autenticazione e autorizzazione sono separate. La modalità generale LDAP non
trasforma l’origine degli account e non esclude gli amministratori LOCAL.
Un account di origine LOCAL può utilizzare il provider nativo Laravel in LDAP
soltanto se abilitato e dotato di prerogativa ADMIN oppure DEVELOPER effettiva.
MyGroups resta l’unica autorità delle prerogative; nessun ruolo implicito ricavato
dal nome, dall’origine o dalla creazione dell’account.

Unico MyLogin, senza selettori o sintassi speciale: l’utente inserisce sempre
username e password abituali. La selezione è interamente backend.

| Modalità generale | Decisione backend |
| --- | --- |
| LOCAL | Autenticazione LOCAL secondo il contratto nativo |
| LDAP, identità registrata LOCAL corrispondente | Solo LOCAL; verificare poi password, abilitazione e prerogative |
| LDAP, nessuna identità LOCAL corrispondente | Solo LDAP con mapping stabile verificato |

Prima della selezione LoginIdentifiers applica trim e normalizzazione per campo:
email e identificativi contenenti @ non vengono troncati o convertiti in minuscolo.
Lo username semplice può seguire auth.identifiers.lowercase_username, oppure il
precedente fortify.lowercase_usernames quando il primo è null. Ricerca e salvataggio
MyUsers/registrazione usano la stessa forma. Nessuna scelta basata sulla password.

La decisione LOCAL non dipende dalla password, dallo stato o dai gruppi. Un LOCAL
disabilitato, non amministrativo, eliminato logicamente o con password errata
continua a impedire qualsiasi tentativo LDAP per lo stesso username. Un eventuale
omonimo nella directory rimane intenzionalmente oscurato: risolvere la collisione
rinominando o configurando esplicitamente le identità, senza fonderle.
Errore/ambiguità della ricerca non equivalgono ad assenza e non abilitano LDAP.
I messaggi pubblici restano generici, senza confermare origine o esistenza.

Il server conserva nella singola richiesta username normalizzato, origine scelta
e ID LOCAL atteso, senza password. Fortify può invocare più volte il resolver:
la scelta resta la stessa e il risultato è memorizzato soltanto per la richiesta.
La verifica nativa deve restituire lo stesso ID; una divergenza rifiuta il login.
Non sono accettati parametri client che richiedano un provider alternativo.

### Lookup delle identità LOCAL

`Contracts\LocalIdentityLookup::find(username, field): ?Authenticatable` riceve
solo username normalizzato e campo HOST. Restituisce una sola identità registrata
LOCAL o null se assente; password, abilitazione e privilegi sono verificati dopo.
Il lookup non deve interrogare il server LDAP né utilizzare la validazione delle
credenziali per selezionare il provider.

Default `Auth\Managed\EloquentLocalIdentityLookup`, configurabile privatamente
in auth.managed.local_identity_lookup. Usa il modello User del guard HOST e
IdentityOrigins.registeredOrigin, senza filtri di abilitazione. Include soft delete;
username duplicati e origini non determinabili falliscono in sicurezza. Un record
HOST con origine UNKNOWN richiede adozione esplicita, non viene trattato come
assenza di identità LOCAL. Gli account disabilitati tramite
metadati MyUsers sono riconosciuti prima della successiva esclusione del provider.

Scope HOST personalizzati, ad esempio tenant o filtri automatici active, richiedono
un adapter esplicito: il default si ferma invece di rimuovere alla cieca vincoli
HOST o concludere erroneamente che il LOCAL non esista. L’adapter deve preservare
il tenant, includere i disabilitati, gestire unicità/ambiguità e consultare una
fonte locale autorevole dell’origine. Errori devono propagarsi, mai diventare null.
Le callback di origine restano contratti locali, senza dipendenza dalla directory.

### Origini e compatibilità HOST

`IdentityOrigins.origin(user)` legge prima l’origine immutabile registrata nel
ciclo account, poi il contratto HOST `auth.managed.origin_resolver(user)` oppure
`users.mode_resolver(user)`. Le callback devono leggere dati locali autorevoli,
restituire LOCAL/LDAP/UNKNOWN e non interrogare il server LDAP. Un mapping LDAP
positivo tramite il resolver stabile dichiara origine LDAP; l’assenza di mapping
**non** dichiara LOCAL nel contesto misto LDAP.

Per compatibilità dello stack esclusivamente LOCAL, `auth.managed.default_origin`
è LOCAL per default: questa policy non viene usata per ammettere account LOCAL
in modalità generale LDAP o per valutarne la futura attivazione. Prima del
passaggio, adottare le origini esistenti con un contratto HOST o da console.
Non eliminare il mapping delle identità LDAP tornando alla modalità LOCAL.

Nuova migration incrementale `2026_12_06_000004_add_myvue_auth_origin.php`:
aggiunge auth_origin nullable LOCAL/LDAP a myvue_account_lifecycle. Le migration
precedenti rimangono inalterate. Backfill soltanto per i bootstrap già creati,
la cui origine LOCAL è certa; nessuna deduzione sugli altri utenti o privilegio
aggiunto. MyUsers e bootstrap registrano LOCAL; il login/provisioning LDAP
registra LDAP solo dopo il mapping positivo. Una conversione tra origini è
rifiutata, richiede una procedura HOST esplicita, non un campo editabile dal web.

Adottare un utente esistente da terminale, con consenso console e conferma:

```bash
clear
php artisan myvue:setup origin --user=ID_HOST --origin=LOCAL --dry-run
php artisan myvue:setup origin --user=ID_HOST --origin=LOCAL
```

Sostituire ID_HOST; usare LDAP soltanto per identità già collegate stabilmente.
Il comando non modifica password, mapping o appartenenze. Utenti sconosciuti o
con origine incoerente non vengono ammessi al percorso amministrativo LOCAL.
Per provider/custom adapter HOST, mantenere la stessa origine autorevole nelle
operazioni MyUsers e nell’autenticazione. Gli HOST con autenticazione propria
non vengono convertiti: il comportamento misto richiede l’integrazione esplicita
del relativo adapter o l’ownership MyAuth gestita.

### Password, 2FA e sessioni

Cambio/reset password, verifica email, conferma password e 2FA dipendono
**dall’origine LOCAL**, non dalla modalità generale. Registrazione pubblica
LOCAL rimane disattivata in LDAP; MyUsers può creare LOCAL senza gruppi automatici,
poi un DEVELOPER assegna esplicitamente le prerogative riservate. Un LOCAL ordinario
può usare il recupero configurato, ma non ottiene per questo accesso in LDAP.
Nessuna funzione password LOCAL viene applicata alle identità LDAP.

Fortify mantiene la pipeline e il challenge per i LOCAL, anche con auth.mode=LDAP.
Il fattore già confermato continua a essere richiesto quando nuove attivazioni
sono disabilitate; un fattore presente senza supporto HOST è rifiutato, non ignorato.
Il challenge in attesa viene rifiutato e cancellato se il LOCAL perde le prerogative.
Rotazione remember del reset completo e consumo dei recovery code usano le guardie
transazionali MyGroups, delegando le operazioni native. Riferimenti verificati:
[challenge Fortify](https://github.com/laravel/fortify/blob/1.x/src/Actions/RedirectIfTwoFactorAuthenticatable.php),
[controller 2FA](https://github.com/laravel/fortify/blob/1.x/src/Http/Controllers/TwoFactorAuthenticatedSessionController.php),
[completamento reset](https://github.com/laravel/fortify/blob/1.x/src/Actions/CompletePasswordReset.php).
Questi riferimenti non certificano la versione Fortify HOST o un collaudo end-to-end.

ManagedUserProvider decora esclusivamente il guard gestito; il broker LOCAL resta
separato e non interroga LDAP per un account LOCAL registrato. A ogni recupero
sessione/remember si verificano origine, abilitazione e prerogative correnti.
EnsureIdentityAccess elimina la sessione revocata con token CSRF nuovo; le API
rispondono 401. I controlli MyGroups restano backend anche con frontend obsoleto.

Raccomandati password uniche robuste (almeno 12 caratteri) e 2FA sugli account
amministrativi; regole password native Laravel/HOST, nessuna password predefinita.
LOCAL amministrativo funziona con directory non raggiungibile: usa registro locale,
MyGroups e database Laravel, senza tentare LDAP. Database/configurazione locali
devono naturalmente rimanere disponibili. Nessuna credenziale master.

### Collaudo essenziale da effettuare nell’HOST isolato

1. Pubblicare la migration incrementale; revisionare il DB di destinazione ed
   eseguire **solo** il file autorizzato. Attivare il catalogo aggiornato MyConfig
   con il comando esistente --activate-catalog e la revisione corrente.
2. Verificare utenti ordinari, ADMIN e DEVELOPER LDAP; poi amministratori LOCAL
   con username e password abituali. I bootstrap LOCAL devono rimanere utilizzabili.
3. Provare username omonimi fra registro locale e directory, password errata e directory offline:
   nessun cambio automatico del provider e nessuna associazione di identità.
4. Creare un LOCAL da MyUsers in LDAP: accesso negato prima dell’assegnazione
   esplicita dei gruppi riservati, consentito dopo; l’ADMIN non assegna DEVELOPER.
5. LOCAL: cambio/reset password, verifica email, 2FA e recovery code con SMTP/
   schema HOST predisposti; LDAP: le stesse operazioni devono essere negate.
6. Rimuovere tutte le prerogative del LOCAL con sessione, remember e challenge
   attivi: nuova richiesta negata, challenge cancellato, impossibile ripristinare
   l’accesso col cookie. L’ultima identità utilizzabile deve rimanere protetta.
7. Solo dopo accessi reali dei sostituti LOCAL/LDAP, provare il ritiro bootstrap.
   La sostituzione è raccomandata e separata dall’attivazione della modalità LDAP.

Simulazione tecnica SQLite in memoria con directory controllata positiva: origini,
precedenza LOCAL e normalizzazione, assenza di fallback, manutenzione LOCAL offline, LOCAL ordinari negati,
creazione sotto LDAP, revoca sessione/remember/challenge, broker isolato e ultime
prerogative. Nessuna directory o credenziale reale impiegata. Fortify end-to-end,
TOTP/email reali e concorrenza multiprocesso restano Da collaudare.


Le letture di policy durante una transazione CAS non leggono né pubblicano cache
condivisa; dopo un errore il servizio invalida anche la propria snapshot in memoria.
Questo preserva revisione e valori effettivi nei controlli LOCAL/LDAP concorrenti.
La verifica isolata conferma assenza di pubblicazioni cache dalla transazione e
rilettura della revisione effettiva dopo rollback.


La disponibilità UI del recupero/verifica email richiede anche MyMail pronto,
indipendentemente dalla modalità generale. SMTP assente per il recupero opzionale
produce un avviso diagnostico, non blocca il login; una verifica email obbligatoria
ma non configurata resta un errore esplicito, senza disattivare la protezione.


### Verifica della correzione di selezione trasparente — 2026-12-06

Provare specificamente un LOCAL esistente con password LDAP valida dell’omonimo:
il tentativo deve rimanere LOCAL e fallire. Ripetere con LOCAL disabilitato,
ordinario, revocato e soft-deleted; nessuna chiamata alla directory. Soltanto
l’assenza di identità LOCAL registrata consente LDAP. Verificare maiuscole con
fortify.lowercase_usernames, dati duplicati, errore del lookup e adapter con tenant.
La matrice isolata è positiva e conserva i precedenti controlli su sessioni,
remember, challenge, ultime prerogative e broker. Fortify/TOTP/LDAP reali restano
Da collaudare. Nessuna nuova migration o attivazione del catalogo richiesta da
questa correzione: rimangono i prerequisiti auth_origin del lotto precedente.

## Distribuzione MyInertia — 2026-12-07

createMyAuth 0.4.1 usa il contesto condiviso per user/capabilities e un bridge unico.
Null auth.user è autorevole anche se esiste un props.user precedente. API/eventi
login/logout e selezione backend LOCAL/LDAP invariati. MyMail condivide solo URL
con Gate autorizzata, mai credenziali SMTP. [API MyInertia](INERTIA_API.md).

## Prerogative consolidate — 2026-12-07

DEVELOPER possiede sempre le prerogative amministrative del framework, senza
appartenenza ADMIN implicita; ADMIN può non avere membri. Il controllo degli accessi
LOCAL/LDAP e delle transizioni protegge almeno un DEVELOPER utilizzabile. Nessuno
switch può limitarne l’autorità. LOCAL privilegiato, selezione trasparente per username,
2FA/remember/sessioni e divieto di fallback mantengono i contratti precedenti.
Configurazioni di identità e SMTP restano riservate, senza esposizione dei segreti.
Matrice e limitazioni delle deleghe in ADMINISTRATION_API.md.

## Identificativo unico email / username / both — 2026-12-07

`auth.login_identifier` è un enum MyConfig pubblico per la presentazione, sicurezza
non sovrascrivibile per utente/istanza/temporaneo: `email`, `username`, **`both` default**.
Solo DEVELOPER può modificarlo, da MyDeveloper → Autenticazione oppure dal motore
MyConfig con attore console DEVELOPER configurato. La sezione appartiene al modulo
`auth`, non richiede Fortify gestito. Efficacia dal prossimo tentativo di accesso;
nessuna conversione degli account e nessun cambio delle appartenenze.

MyLogin **1.3.0** mantiene un campo v-model:username: etichetta e placeholder Email,
Username, Username o email; input email solo nel primo caso, text negli altri.
Nessun selettore LOCAL/LDAP o scelta email/username. Un placeholder HOST esplicito
resta supportato; gli stub e Tester non impongono più Email. MyConfig reattivo
riallinea l’etichetta; MyAuth espone anche loginIdentifier/identifierLabel/type e
usernameAvailable/usernameColumn tra le capacità pubbliche. Il nome visualizzato
resta distinto dallo username. `createMyAuth.username` preferisce username reale,
poi email; non usa più il nome visualizzato come identificativo.

### Risoluzione e sicurezza

LoginIdentifiers 0.1.0, adapter Eloquent e contratto LoginIdentityLookup 0.1.0 sono
l’unica risoluzione nativa per il login semplice e per il callback Fortify gestito.
Default colonne reali `username` ed `email`; HOST può mapparle in
`auth.identifiers.username_column/email_column`. username_column precedente resta
compatibile come nome di trasporto Fortify e mapping legacy per colonne diverse
 da email. Nessuna ricerca nel campo name.

In both si esegue un’unica query OR, con valori parametrizzati. Un solo utente
corrispondente a entrambi i campi è valido; due utenti distinti producono diniego
generico prima della password e senza LDAP. Disabilitati e soft-delete partecipano
alla decisione del provider, poi il provider Laravel applica abilitazione e password.
Nessun tentativo LDAP per un LOCAL individuato, neanche se disabilitato, ordinario
in LDAP o con password errata. Duplicati e ambiguità non diventano “utente assente”.

Contratto HOST `LoginIdentityLookup::find(array $colonneValori): array` restituisce
candidati dello stesso provider/guard, includendo disabilitati e soft-delete,
conservando tenant e filtri HOST pertinenti; non filtra per password o abilitazione.
Il default rifiuta scope globali personalizzati non dimostrati equivalenti. Configurare
`auth.identifiers.lookup` per gli HOST personalizzati. Il precedente LocalIdentityLookup
esplicito rimane supportato nel lookup LOCAL/LDAP, interrogato per ciascun campo;
non deve nascondere collisioni o trasformare errori in assenza. Un mapper credenziali
HOST esplicito conserva la propria ownership: per adottare tutte le garanzie native
usare il nuovo lookup, senza sovrascrivere silenziosamente l’integrazione esistente.

Il guard nativo autentica la chiave primaria già selezionata; Fortify conserva lo
stesso ID nella richiesta prima di 2FA e valida sul proprio UserProvider. Nessuna
seconda scelta tramite password. Timebox, rehash, remember, session regeneration,
protezione CSRF, throttle ed eventi esistenti restano nei meccanismi Laravel.
Il broker reset continua a usare email e solo identità LOCAL; nessun reset LDAP.
Le sessioni esistenti non vengono cancellate per il solo cambio dell’identificativo.
La protezione dell’ultimo DEVELOPER verifica che almeno un suo identificativo resti
utilizzabile anche sotto la modalità proposta.

### Schema, MyUsers e bootstrap

Username reale e indice univoco sono verificati nel default Eloquent. In both, un
HOST storico privo della colonna conserva l’accesso email, con avviso Doctor e UI;
non si dichiara il supporto username pronto e non si alterano automaticamente le
tabelle. username-only richiede il campo o un adapter HOST valido. Il nome visualizzato
non è un fallback. Colonne e unicità di adapter personalizzati sono responsabilità HOST.

MyUsers aggiunge il campo username quando lo schema lo supporta; validazione,
unicità e collisioni incrociate username/email sono controllate prima delle scritture.
Gli account privilegiati restano modificabili solo dal DEVELOPER sotto lock/CAS.
Registrazione Fortify e bootstrap chiedono username separatamente dal nome; nessun
backfill automatico derivato da name/email. Le colonne username personalizzate entrano
nelle scritture sensibili protette da UserObserver.

Migration opzionale **0.1.0** `2026_12_07_000005_add_myvue_username_to_users.php`:
`users.username_migration=true` è un consenso HOST separato. Pubblicazione ufficiale:

```bash
clear
php artisan vendor:publish --tag=myvue-users-username-migration
php artisan migrate --path=database/migrations/2026_12_07_000005_add_myvue_username_to_users.php
```

Eseguire soltanto dopo autorizzazione e backup. Nel NEW nativo con MyUsers e
configurazione iniziale ancora da pubblicare, l'installer riusa questa migration e
predispone il consenso nella configurazione generata. Pubblicazione ed esecuzione
rimangono distinte. Per EXISTING/LEGACY e HOST già configurati senza opt-in, resta
la procedura manuale appena descritta. Aggiunge string nullable univoca,
nessun account/username assegnato automaticamente. Se la colonna esiste già interrompe
senza trasformarla. Down richiede piano manuale: non cancella identificativi HOST.

### LDAP

Gli attributi privati HOST `auth.managed.ldap.username_attribute` (uid default) ed
`email_attribute` (mail default) governano il filtro nativo. both usa un OR di due
ricerche con valori ldap_escape/LDAP_ESCAPE_FILTER; nomi attributo con whitelist.
Un’unica entry è ammessa, anche se coincide su entrambi gli attributi; zero o più
entry rifiutano l’accesso prima del bind utente. ID directory stabile, TLS verificato,
timeout e nessuna password persistita restano invariati.

Un filtro HOST personalizzato `filter` conserva la propria espressione con il solo
placeholder `{username}`. Per email/both occorre anche un `email_filter` esplicito
con `{email}` e le medesime restrizioni HOST: nessuna deduzione che allarghi il filtro.
ldap_escape neutralizza i valori, non autorizza modelli di filtro web arbitrari.
Le funzionalità LOCAL restano escluse dagli utenti LDAP e non viene creato un legame
implicito per email/username: mapping e provisioning richiedono l’ID LDAP stabile.

### Verifiche e collaudo

Positive le verifiche isolate su tre modalità, stesso utente su entrambi i campi,
collisione tra utenti differenti, callback ResolveIdentity usato da Fortify,
LOCAL errato/disabilitato/ordinario/ambiguo senza fallback, assenza LOCAL verso LDAP,
email non alterate e protezione dell’ultimo DEVELOPER senza username.
Filtro LDAP verificato come contratto con encoder simulato: l’estensione LDAP non
è installata in Tester. Nessun server LDAP/TLS né ciclo completo Fortify/2FA è stato
collaudato; queste verifiche rimangono nel backlog. Produzione frontend Tester positiva.

In Tester: username admin → ID 3, developer → ID 4, email originali rispettivamente
admin@local.it/developer@local.it. Backup verificato, sola migration autorizzata,
assegnazioni tramite MyUsers; password, ID, email, nomi, remember token e gruppi
confrontati col backup e preservati. Si aggiornano timestamp e prove di accesso
secondo il normale lifecycle delle modifiche all’identità. Stato MyConfig ready/both.

Manuale: aprire /login, controllare il campo Username o email; provare separatamente
admin e admin@local.it con la medesima password, logout, poi developer e la sua email.
Da DEVELOPER → Autenticazione cambiare email/username/both, controllando input e
nuovi tentativi, poi ripristinare both. ADMIN non può modificare il parametro.
Collisioni solo in ambiente isolato: MyUsers ne impedisce la creazione volontaria.
Verificare remember, scadenza/CSRF e 2FA nello stack HOST quando attivato.

## Feedback MyBusy — 2026-12-07

MyLogin 1.4.0 usa logging o lo scope auth; login.js 0.3.0 coordina login/rinnovo
CSRF/retry con un token logico e mantiene il rifiuto degli invii concorrenti.
createMyAuth 0.6.0 correla il logout Inertia. Nessuna modifica alle credenziali,
alle prove CSRF o alle regole LOCAL/LDAP/2FA. API operative in BUSY_API.md.

## Logout canonico condiviso — createMyAuth 0.7.0

useMyAuth().logout(options) conserva i callback Inertia e aggiunge
onComplete(detail), eseguito una sola volta con il riepilogo canonico sicuro
{operationId,entryPoint,outcome,reason,httpStatus}. Restituisce true se l’operazione
è partita (anche se poi annullata), false se già occupata; le eccezioni sincrone
restano propagate dopo cleanup. Firma helper MyAuth.logout(url) conservata.
Il guard in memoria è condiviso fra entry point e impedisce invii concorrenti anche
con MyBusy disattivo. Gli eventi legacy mantengono il loro timing storico.

MyLayout 1.10.0 usa questo protocollo verso la rotta logout HOST; non richiede
abilitazione del modulo auth backend, ownership Fortify o modifica dei provider.
Successo solo se la risposta condivide esplicitamente identità guest; senza prova
l’esito è unverified. Errori sicuri e rilascio del feedback distinti da conferma
dell’avvenuto logout. Nessuna modifica ai flussi LOCAL/LDAP, CSRF, login o 2FA.

## Interfacce amministrative — 2026-12-07

La sezione amministrativa Autenticazione riusa MyConfig.vue 0.4.0; MyLogin, MyAuthPage, LOCAL/LDAP, CSRF, Fortify e broker invariati. MyMail.vue 0.2.0 apre il destinatario in MyModal soltanto su richiesta, dopo verifica statica positiva; l’invio reale resta confermato, senza nuovi segreti o persistenza.

Dettagli, versioni, verifiche e collaudi residui in ADMINISTRATION_API.md. Nuove interfacce Da collaudare.
