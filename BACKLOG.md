# Backlog architetturale ed evolutivo

Aggiornamento: 2026-12-06. Prima beta **1.2.0-beta.1**, target stabile **1.2.0**.
Le voci seguenti sono **requisiti futuri, non implementati né prerequisiti automatici
della beta o della stabile**. Perimetro e versionamento saranno definiti
progressivamente. Ordine operativo in [ROADMAP](ROADMAP.md).

## Principi vincolanti

Manifesto e Native First nel README: usare Laravel nativo, moduli opt-in, sorgenti
leggibili/versionabili e punti di estensione HOST; JSON per interscambio, database
solo quando serve dinamica operativa. Nessuna dipendenza runtime dall’editor visuale.
Standard UX dei due anni: titoli e descrizioni chiari, tooltip, esempi/unità,
default, valore e origine attuali, effetti e momento di efficacia, ripristino,
errori comprensibili e assistenza contestuale. Non appesantire ogni richiesta con
caricamenti, query o autorizzazioni non pertinenti.

## Autenticazione, identità e amministrazione

| Evoluzione | Requisiti registrati e decisioni aperte |
| --- | --- |
| MyAuth LOCAL/LDAP | Unica scelta amministrativa backend, MyLogin adattivo; nessuna scelta del provider da parte dell’utente nel login. Riutilizzare guard/servizi Laravel e patrimonio generico Legacy, senza imporre User/database HOST |
| LOCAL | Login/logout/sessioni, registrazione opzionale, verifica email configurabile, recupero/cambio password, 2FA opzionale, remember me configurabile; usare la sicurezza nativa Laravel |
| LDAP | Verifica credenziali sul server; Laravel mantiene identità applicativa, sessioni, gruppi, permessi e preferenze. Mai salvare password LDAP. Escludere registrazione/reset/cambio password e 2FA locale per gli utenti LDAP. Associazione identità LDAP/utente applicativo ancora da progettare |
| MyMail | Infrastruttura Mail Laravel: SMTP, verifica e invio di prova, template, registrazione/verifica email, reset password, notifiche ed errori. Segreti mai esposti in Inertia o configurazioni frontend |
| MyUsers/MyGroups | Gruppi gerarchici/annidabili, albero visuale e associazioni semplici, path e identificativi simbolici. **Progettazione condivisa obbligatoria** prima di schema o API |
| Enum gruppi | Valutare enum PHP e costanti/tipi JS/TS generati. Definire ID immutabili, path vs enum, rinomina/spostamento e conseguenze sul codice. Gli esempi di membership restano concettuali, non contratti pubblici |
| Autorizzazioni / MyPermissions indicativo | Backend autorità effettiva; distinguere gruppi/ruoli/permessi. Ancora da concordare ereditarietà delle appartenenze e autorizzazioni, appartenenze multiple, compatibilità strutture HOST |
| ADMIN / DEVELOPER | Prerogative distinguibili e potenzialmente indipendenti. ADMIN operativo: utenti, associazioni gruppi, configurazioni, tema, sessioni, notifiche, attività. DEVELOPER strutturale: gruppi/permessi/enum, pagine/rotte/menu/middleware, auth/mail, moduli, diagnostica e versioni. Ripartizione definitiva condivisa |
| Bootstrap NEW | Procedura guidata per nome app, auth, account, tema, mail, moduli e infrastruttura. Account iniziali admin/developer con password richieste in modo riservato, mai fisse né in argomenti CLI/log/frontend. Assegnare prerogative a utenti reali e suggerire disattivazione bootstrap solo dopo verifica degli account sostitutivi. Proteggere l’ultimo account abilitato; bootstrap LDAP senza bypass permanente da progettare |
| EXISTING / LEGACY | Conservare identità, autorizzazioni e strutture HOST. Nessun account privilegiato automatico senza consenso esplicito |
| MyAdmin / MyDeveloper | Dashboard protette backend, indipendenti dal layout HOST e dalla navigazione ordinaria, coerenti e autoesplicative. MyAdmin operativo, MyDeveloper strutturale. DEVELOPER non abilita automaticamente scritture sorgenti in produzione |

## Rotte, pagine e menu — progettazione condivisa prima del codice

**MyRoutes** sarà un editor del routing Laravel, non un router o un registro DB
necessario durante le richieste. Lettura sorgenti PHP e rotte effettive → JSON →
CRUD visuale → servizio backend condiviso con Artisan → validazione/diff/backup →
scrittura controllata di sorgenti nativi. Nessuna esecuzione di PHP arbitrario
ricevuto dal frontend e nessun parsing/generazione ad ogni richiesta ordinaria.

Distinguere RouteCollection/route:list --json dal sorgente originale: non
ricostruiscono automaticamente commenti, macro, condizioni, inclusioni, gruppi e
ordine. Valutare un parser PHP, senza aggiungere dipendenze ora. Cataloghi di
controller/metodi, alias e gruppi middleware; distinguere rotte Laravel, Composer,
MyVueFramework, HOST manuali e gestite. Tutte leggibili, modificabili automaticamente
solo quelle gestite, con acquisizione HOST compatibile controllata. Non riconosciute
intatte e in sola lettura. File tematici con inclusioni esplicite e deterministiche;
struttura directory da concordare, separazione web/API e ordine preservati.

Editor ad albero: file/gruppi/rotte, metodi HTTP, URI/parametri, nomi, prefissi,
controller/metodo, middleware, vincoli, domini, associazioni pagine/autorizzazioni,
spostamento e ordinamento. CLI equivalente da raggruppare senza proliferazione:
list/scan/export/import/preview/apply/validate/restore sono operazioni indicative,
**nessun comando myvue:routes:* è attualmente disponibile**.

Riutilizzare le protezioni installer/LEGACY/dev: preview/diff, backup/hash/CAS,
ripristino, sintassi PHP, collisioni, RouteCollection risultante, route:cache e
conservazione semantica. Scritture solo in ambienti autorizzati; nessun privilegio
web generalizzato, valutare runner esterno. Nessun commit/push automatico.

**MyPages/MyMenu**: ridurre gli interventi ripetitivi per creare una pagina, con
scaffolding Vue/controller/rotte nativi e logica applicativa libera. Valutare moduli
distinti o infrastruttura unica: i nomi sono indicativi. Il componente UI MyPages
attuale non è già questo futuro gestore strutturale.

Definizioni candidate: ID, titolo, rotta, componente, controller, layout, icona,
gerarchia/menu/ordine, visibilità/auth, gruppi/permessi/middleware, attivazione,
metadati e breadcrumb. Fonte di verità, relazioni, generazione, Git/import-export,
integrazione MyGroups/HOST e sicurezza da concordare; evitare duplicazioni fra
MyPages/Routes/Menu. Visibilità menu coerente con la sicurezza backend, senza
sostituirla. Albero/drag-and-drop valutabili; niente page builder o linguaggio
proprietario obbligatorio. DB solo per associazioni/preferenze realmente dinamiche.

## Contesto, componenti e documentazione

| Evoluzione | Requisiti e confini |
| --- | --- |
| Contesto Inertia | Identità/modalità auth, gruppi/permessi, ADMIN/DEVELOPER, sessione, config pubblica, capacità, pagina e navigazione secondo necessità. Struttura page.props.myvue indicativa, non nuova API. Riutilizzare MyAuth/MySession/MyDataApp/MyConfig; niente singleton/stato/richieste duplicati o segreti. Condivisione selettiva/lazy/cache senza caricare tutto per ogni pagina |
| Componenti | Riprendere dai contratti/versioni effettivi e dai collaudi registrati, senza ricertificazioni globali |
| MyConfig UX | Migliorie già segnalate nei collaudi; applicare lo standard UX dei due anni senza riscrittura del motore |
| MyTheme | Consolidamento e isolamento grafico HOST esplicitamente rinviati, non blocchi aggiunti alla prima beta |
| MyWiki | Futuro portale unico per API/componenti/backend/esempi, installer/dashboard e assistenza contestuale dalle impostazioni. Nessun MyDocs parallelo. Completamento e perimetro di release saranno pianificati; documentazione essenziale corrente mantenuta nel frattempo |

Nessuna di queste evoluzioni viene iniziata con la preparazione GitHub/Packagist.
Una soluzione che aumenta complessità più della produttività va ripensata.
