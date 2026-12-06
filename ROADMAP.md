# Roadmap MyVueFramework — prima beta e utilizzo reale

Aggiornamento: 2026-12-06. Target **1.2.0-beta.1**, stabile **1.2.0**. Macro-obiettivi,
verifiche essenziali, preservazione HOST e nessuna pubblicazione implicita.

## Implementazione acquisita

Package consolidato; installer NEW/EXISTING; LEGACY A/B e Development Mode
implementati per il perimetro beta. Non ripetere queste attività. Conservare i
riscontri manuali specifici, distinguendoli da sintassi e simulazioni tecniche.
LEGACY reale e transizioni remote/HMR/Windows del Development Mode restano aperti.
Development Mode attuale: Composer 2.9.x, solo local/development/testing.

## Priorità immediate

| Ordine | Macro-obiettivo | Stato / prossimo risultato |
| --- | --- | --- |
| 1 | GitHub e Packagist | Preparazione locale: MIT, metadati, README pubblico, note beta, selezione baseline pulita e verifica archivio. Nessun repository remoto o pubblicazione creato. Identità e permessi reali da confermare |
| 2 | Pubblicazione 1.2.0-beta.1 | Solo dopo autorizzazione esplicita a commit/push/tag/release/Packagist; nessuna cronologia privata esposta automaticamente |
| 3 | Primo HOST reale | ProfQuinte come EXISTING, senza MyFramework storico; integrazione del Package pubblico successiva e autorizzata, mai produzione implicitamente |
| 4 | Development Mode reale | Collaudo dei passaggi RELEASE/DEVELOPMENT/SNAPSHOT da remoto; HMR, vendor custom, checkout condivisi e Windows non certificati |
| 5 | LEGACY reale | Applicativo storico effettivamente compatibile quando disponibile; ProfQuinte non è un caso LEGACY |
| 6 | Correzioni d’uso | Priorità ai problemi realmente emersi, senza campagne ridondanti o riapertura delle implementazioni acquisite |

## Evoluzioni successive, ordine da affinare

1. MyAuth LOCAL/LDAP e MyMail.
2. MyUsers/MyGroups e sistema autorizzativo, con progettazione condivisa.
3. Bootstrap account e distinzione indipendente ADMIN/DEVELOPER.
4. Dashboard MyAdmin/MyDeveloper.
5. MyRoutes: lettura/editor/generazione routing Laravel nativo.
6. MyPages/MyMenu, scaffolding e integrazione middleware/autorizzazioni, con progettazione condivisa.
7. Contesto applicativo Inertia selettivo e centralizzato.
8. Consolidamento componenti.
9. Consolidamento MyTheme e isolamento grafico HOST, rinviato.
10. MyWiki e documentazione/assistenza contestuale, senza MyDocs parallelo.
11. Consolidamento generale e definizione del perimetro stabile.

I nomi dei moduli non sono vincolanti: preferire una soluzione unificata quando
più semplice. Queste evoluzioni **non diventano automaticamente prerequisiti della
stabile 1.2.0**. Pianificazione/versionamento seguiranno le dipendenze reali e SemVer.
Il dettaglio architetturale è nel solo [BACKLOG](BACKLOG.md). Nessuna nuova
implementazione evolutiva è autorizzata in questa fase di distribuzione.

## Evidenze conservate e limiti

COMPONENTS_STATUS e registro Sandbox, conservati separatamente nell’ambiente privato,
restano autorevoli per i singoli casi. NEW principale positivo; EXISTING: preservazione
HOST/auth, area dedicata, configurazioni CLI/web, timer Home 0.1.1 false→true→false,
idempotenza su 70 file e revisione 6 preservata. Recheck post-migration positivo per
install/EXISTING; varianti update/NEW e guasti non certificati. Timer NEW dopo patch aperto.

MyConfig/MyTheme e gruppo base hanno riscontri positivi nei limiti del registro;
MySplit 0.3.0 ha conferma generale, non di ogni scenario. Altre unità e nuove varianti
non diventano collaudate per presenza di demo o sintassi valida. Sette SVG e guide
storiche bonificati nel tree corrente, audit finale/distribuzione ancora aperti.

LEGACY: fixture tecnica privata con sorgenti generici delle raccolte disponibili,
nessun DB o applicativo reale copiato. Verificati piano/conversione import, ripresa,
idempotenza, preservazione storici/personalizzati, CAS di ripristino e rischio Core;
nessun gestore o build eseguito. [API/limiti](LEGACY_INSTALLER_API.md).
ProfQuinte locale è stato analizzato soltanto in lettura; non è il pilota positivo LEGACY.

## Limiti conservati

Rifiniture UX MyConfig e isolamento MyTheme rinviati. Restano non certificati build
produzione, scadenza reale sessione, tutte le combinazioni temi/componenti, endpoint
amministrativi di scrittura, ogni guasto/driver/storage o distribuzione remota.
I riscontri precedenti non vengono cancellati né estesi ai casi non verificati.
Messaggio informativo post-migration obsoleto noto e rinviato.

Manifesto, Native First e UX dei due anni nel README guidano le scelte future.
Chiedere intervento solo per decisioni architetturali sostanziali, blocchi reali,
operazioni potenzialmente distruttive e pubblicazioni/rilasci. Non modificare la
produzione; non trasformare ogni caso marginale in un nuovo blocco della beta.
