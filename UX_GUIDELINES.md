<!-- Generato da documentation/Wiki/manual/UX_GUIDELINES.md; modificare la fonte, poi build-guide.py. -->
# Interfacce per le persone

Decisione permanente, 2026-12-07. Non sostituire Laravel: potenziarlo. Nascondere
la complessità tecnica senza ridurre potenza e sicurezza. L’usabilità è un requisito
architetturale, non una decorazione finale. Massima potenza funzionale con minima
complessità percepita: la complessità interna è responsabilità del framework.

- Dopo due anni deve essere chiaro dove ci si trova, cosa si osserva, cosa si può
  fare, come e con quali conseguenze. Usare nomi comprensibili, esempi e aiuto contestuale.
- Ricavare identificativi, parentela e posizione dal contesto; chiedere solo le decisioni
  umane. Le proprietà avanzate restano consultabili, normalmente compresse.
- Privilegiare una toolbar compatta, albero navigabile, scheda descrittiva e modali
  contestuali. Evitare grandi contenitori annidati e form sempre aperti.
- Condividere le operazioni tra toolbar, menu, touch, tastiera e trascinamento.
  Le azioni disabilitate spiegano il motivo. Confermare conseguenze privilegiate o distruttive.
- Proporzioni, allineamenti, densità, gerarchia, icone, spaziature, contrasto e responsive
  fanno parte del progetto; usare coppie semantiche MyTheme e componenti originali.
- Il backend autorizza e valida, conserva UUID/Enum e controlla transazioni/revisioni.
  Nessuna semplificazione visuale consente escalation o privilegi impliciti.
- Separare esito della modifica e aggiornamento della vista. Un refresh fallito dopo
  salvataggio non deve suggerire di ripetere la scrittura. Nessun errore SQL grezzo in UI.
- Recuperare e confrontare prima i componenti disponibili. MyDnD, MyToolbar, MyButton,
  MySplit e MyModal vengono riutilizzati. Gli alberi Wiki e Routes dipendono dai rispettivi
  contratti: MyTree/MyContextMenu/actionCatalog isolano le sole interazioni generiche.

MyGroups è la prima applicazione dello standard. Riesaminare MyRoutes, MyPages,
MyMenu, MyUsers e MyConfig secondo il consolidamento amministrativo ora autorizzato.
Compilazione e verifiche isolate non certificano bellezza o facilità d’uso: decisione
finale dell’utente nel browser; stato **Da collaudare**.

## Evoluzione dei componenti e approvazione preventiva

Riutilizzare prima le funzionalità disponibili, senza adattamenti forzati che
peggiorino l’architettura o l’esperienza d’uso. Non duplicare funzionalità e non
creare componenti inutilmente specializzati: preferire soluzioni generiche.
Il riutilizzo non costituisce un limite all’evoluzione qualitativa.

Prima di creare un nuovo componente generico o introdurre un’evoluzione sostanziale
in uno esistente, presentare all’utente una proposta che indichi:

1. Nome del componente.
2. Problema concreto da risolvere.
3. Motivazione dell’introduzione o dell’evoluzione.
4. Funzionalità principali.
5. Possibilità di riutilizzo nel framework e negli HOST.
6. Eventuali sovrapposizioni con componenti esistenti.
7. Benefici in semplicità, prestazioni e usabilità.

Attendere l’autorizzazione prima di implementare la proposta. Le evoluzioni
sostanziali seguono lo stesso passaggio preventivo dei nuovi componenti.

## Obiettivi simultanei, per tutti gli utenti

Semplificazione, massimizzazione delle funzionalità, ottimizzazione delle risorse,
riduzione delle duplicazioni, modularità, manutenibilità, sicurezza, eleganza,
intuitività e qualità dell’esperienza utente sono obiettivi da perseguire insieme.
Valgono per utenti ordinari, amministratori, sviluppatori, operatori e ogni altro
profilo. Essere uno sviluppatore non giustifica un’interfaccia ostica: MyDeveloper
deve essere semplice, intuitivo, elegante e piacevole quanto gli altri strumenti.

Non sacrificare l’usabilità alla velocità di implementazione, la qualità
architetturale al riutilizzo, l’eleganza alla funzionalità o la sicurezza alla
semplicità. L’obiettivo è conseguire contemporaneamente questi risultati.

**Massima potenza sotto il cofano. Massima semplicità al posto di guida.**
Non sostituire Laravel. Potenziarlo. Non complicare il lavoro dell’utente. Semplificarlo.

## Qualità estetica funzionale e semantica cromatica — 2026-12-07

Il colore comunica navigazione, azioni, stato e prerogative; non è decorazione.
Creazione/conferma/stato attivo usano la famiglia success, eliminazione/errori/stato
non attivo danger, attenzione warning, navigazione/informazioni info o primary.
Cartelle e prerogative DEVELOPER devono essere riconoscibili senza attribuire loro
il significato di un avviso. Non comunicare mai esclusivamente con il colore:
accompagnarlo con icone, etichette, badge o altri indicatori.

Usare esclusivamente MyTheme e le coppie semantiche di superficie/foreground,
con contrasto verificato in temi chiari, scuri e ad alto contrasto. Niente HEX nei
componenti, colori Tailwind rigidi, palette locali o eccezioni specifiche di modulo.
Nuovi token o estensioni sostanziali richiedono proposta e autorizzazione preventiva;
seguire il consolidamento MyTheme descritto in THEME_API.md.

Preferire selezioni leggere, toolbar compatte, icone proporzionate, schede descrittive
con etichette/valori allineati, dettagli compressi e pannelli con scorrimento indipendente.
Gli avvisi di sicurezza restano presenti ma possono offrire una sintesi espandibile.
Navigazione compressa, aiuto contestuale e identità riconoscibile appartengono al
layout amministrativo condiviso; non duplicarli nel singolo editor. Nessun collegamento
fittizio alla futura guida MyWiki e nessun nome di file tecnico come aiuto all’utente.

Evitare gradienti gratuiti, ombre pesanti, bordi ripetuti e animazioni inutili.
Valutare insieme funzionalità, sicurezza, prestazioni, semplicità, intuitività,
eleganza, accessibilità e qualità dell’esperienza. Distinguere controlli statici,
compilazione, resa visiva effettivamente verificata e accettazione estetica dell’utente.

## Cura strutturale dei dettagli — 2026-12-07

Icone e testo condividono allineamento flex, linea e dimensioni coerenti: correggere
baseline e cascata degli stili, mai aggiungere margin-top o traslazioni per singola
icona. Preferire icone nude nelle azioni e nella navigazione; riservare chip colorati
a categorie, intestazioni, prerogative e stati. Label lunghe flessibili, ellipsis e
nome completo accessibile. Contatori sempre accompagnati da significato e icona.

Riutilizzare MySplit anche nei layout condivisi, separando linea visibile sottile e
area sensibile ampia. Salvare preferenze personali soltanto a fine interazione e
per utente; distinguere dimensioni della navigazione condivise e dimensioni del modulo.
Verificare il risultato nel browser con dati isolati quando disponibile, registrando
esattamente ciò che è osservato e ciò che rimane affidato al collaudo dell’utente.


## Assistenza operativa contestuale — 2026-12-07

**Il software deve insegnare a utilizzarsi mentre lo si utilizza.** L’assistenza è
contestuale, immediata, comprensibile, proporzionata, non invasiva, aggiornata dalla
stessa fonte delle azioni e personalizzabile per utente. Vale anche per ADMIN e
DEVELOPER. MyQuickHelp è autorizzato come componente generico e concretizza il
principio dei due anni; non imporlo dove non apporta un beneficio concreto.
Non duplicare shortcut o comandi, non suggerire gesti non implementati o operazioni
vietate. Persistenza soltanto con MyDataApp e contesto HOST, mai storage paralleli.
Contratti in QUICK_HELP_API.md dentro Package. Nessun obbligo universale di adozione.

Il manuale può approfondire; la microguida deve accompagnare il lavoro mostrando
poche interazioni pertinenti. Mantenerla nel flusso del pannello, separata dall’area
informativa scorrevole, senza popup o sovrapposizioni. Conservare la preferenza anche
quando lo spazio riduce temporaneamente i suggerimenti. Il gusto e l’ergonomia
restano soggetti al giudizio dell’utente, non al solo esito della compilazione.

## Spiegare, prevenire, suggerire e orientare

Un errore deve spiegare, non semplicemente segnalare: comunicare cosa, causa
accertata e rimedio. Il frontend non inventa motivazioni; usare i codici applicativi
e le descrizioni sicure del backend, senza SQL, stack o segreti. Distinguere rifiuto,
esito incerto e salvataggio confermato seguito da refresh fallito.
Prevenire gli errori prevedibili: disabilitare con motivazione tramite il catalogo
comune, mantenendo sempre i controlli backend. Una funzionalità nascosta rischia di
non essere utilizzata: privilegiare nella microguida gesti meno intuitivi realmente
supportati; raggruppare alternative, usare le icone operative, mai liste duplicate.
L’utente deve sempre sapere su quale elemento sta operando: rendere distinti
selezione persistente, focus, hover e destinazioni DnD consentite/vietate, anche per
occorrenze dello stesso utente in gruppi diversi. Il software deve insegnare a
utilizzarsi mentre lo si utilizza. MyGroups è il riferimento dove appropriato,
senza imporre questa struttura né riscrivere gli altri moduli.

## Messaggi pertinenti all’operatore — 2026-12-07

I rimedi devono considerare identità e prerogative correnti: non invitare un
DEVELOPER a rivolgersi a un DEVELOPER, né un amministratore a rivolgersi a sé stesso.
Indicare la protezione effettiva, la configurazione mancante, dove predisporla e
quali controlli eseguire; offrire collegamenti soltanto a sezioni realmente esistenti
e autorizzate. Nessun bypass o abilitazione automatica delle operazioni distruttive.
Bootstrap è una provenienza iniziale, non un privilegio/protezione permanente:
contano conseguenze dell’operazione, identità corrente e almeno un DEVELOPER
utilizzabile. ADMIN può restare vuoto; i gruppi di sistema rimangono permanenti.

## Feedback operativo immediato — 2026-12-07

Ogni azione dell’utente deve produrre feedback immediatamente percepibile.
Comunicare quando il software sta lavorando, evitando ripetizioni involontarie
senza bloccare operazioni indipendenti. Distinguere ricezione, attività, conclusione,
fallimento, annullamento ed esito incerto. MyBusy/useMyBusy sono autorizzati come
coordinamento Core: registro unico volatile, nessuna persistenza o retry delle
scritture, niente deduzioni DOM. Riutilizzare feedback locali e progress nativo;
background silenzioso, blocking solo per l’area necessaria. Non sostituire i guard,
le autorizzazioni e le protezioni backend. Contratti e limiti in BUSY_API.md (Package).

## Una responsabilità, una sola infrastruttura — 2026-12-07

MyLayout gestisce la struttura generale; MyAdministration il contenuto
amministrativo; MySplit dimensionamento e persistenza delle proprie misure;
MyDataApp le preferenze personali; MyAuth il protocollo di autenticazione;
MyBusy il coordinamento asincrono. I consumer compongono queste infrastrutture,
senza replicarne store, listener o algoritmi. La configurabilità deriva da
composizione e riutilizzo. Modalità solo contenuto per layout HOST proprietari,
nessun obbligo di montare MyLayout né contenitori globali duplicati.

## Applicazione sistematica alle interfacce amministrative

Native First, Component First, User First, Security First, Performance First,
Design First e Feedback First vanno perseguiti insieme. Usare rappresentazioni
adeguate al dominio: elenco/scheda utenti, matrice delle deleghe, albero solo dove
rappresenta gerarchie reali. Comandi occasionali su richiesta, informazioni tecniche
progressive, motivazioni dei blocchi e riepiloghi prima/dopo. Le interfacce devono
apparire parti di un unico ambiente, senza motori, palette o singleton concorrenti.

## Design System: identità e comfort indipendenti — 2026-12-07

Usare coppie semantiche anche in dropdown, hover, selezione, placeholder e portali;
nessun colore rigido locale per risolvere un problema di tema. Profili Compatto,
Normale e Confortevole consumano i sette token approvati: Normale conserva MyGroups,
le dimensioni esplicite restano prioritarie, i controlli standard touch almeno 44px.
Non cambiare globalmente font-size o spaziatura dell’HOST. Rispettare reduced-motion.

Il selettore deve dichiarare se modifica il generale o la preferenza personale.
Anteprima è volatile; Conferma persiste; Annulla torna al precedente valore risolto;
Ripristina torna al generale. Preferenze MyDataApp isolate per app/utente e subordinate
alla policy MyConfig. Non mostrare un successo di persistenza non confermato.

Scoped preserva l’HOST e usa portali coerenti; document è una scelta dell’applicativo.
La cascata CSS e il Preflight HOST restano distinti dal motore di tema. Colori dei
contenuti PDF/immagini non sono automaticamente difetti della cornice. Nessun nuovo
tema o editor visuale completo; le palette quasi simili richiedono valutazione
comparativa preventiva. Contratti e limiti: THEME_API.md.


## Decisioni guidate nelle interfacce console

Una domanda significativa deve spiegare cosa propone e perché, moduli interessati,
effetti di SÌ/NO, conseguenze, rinvio possibile e raccomandazione motivata per lo
scenario. Default esplicito; dati dal piano effettivo, senza liste duplicate o
domande per attività già soddisfatte. Separare proposta, consenso ed esecuzione.
In una simulazione le risposte definiscono soltanto il piano: indicare chiaramente
assenza di modifiche a file, dipendenze e database. Titoli, sezioni e colori devono
aiutare a decidere senza rendere prolissa ogni domanda.

L’adozione iniziale riguarda la pubblicazione delle migration, senza riscrivere
altre domande o cambiare il motore: [installazione](INSTALLATION.md).
