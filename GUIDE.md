<!-- Generato da documentation/Wiki/manual/GUIDE.md; modificare la fonte, poi build-guide.py. -->
# Leggere e utilizzare MyVueFramework

Questa guida descrive il sorgente in sviluppo. Il tag pubblico v1.2.0-beta.1 è
immutato: una funzione documentata in dev-main non è automaticamente disponibile
nella beta. Le versioni effettive dei componenti derivano dagli header del codice.

## Disponibilità e percorso di lettura

La distribuzione pubblica resta v1.2.0-beta.1; questo manoscritto documenta il
candidato locale della beta.2, non ancora pubblicato. Le funzionalità tecniche
approvate non attestano ogni integrazione HOST. La guida separa introduzione,
installazione, manuale operativo, riferimento API, esempi, risoluzione dei problemi
e cronologia. Gli identificativi delle posizioni e i collegamenti rimangono stabili.

## Prima mostrare, poi spiegare

Apri un componente nell’albero: trovi l’esempio originale, i controlli quando
pertinenti, il codice corrispondente e le specifiche. Gli esempi non inviano dati
ai servizi HOST. Le dimostrazioni amministrative utilizzano un contesto separato,
con fixture in memoria e scritture rifiutate; non certificano la sicurezza del backend.

Le preferenze di lettura appartengono a MyDataApp. Scegli Libro, Manuale tecnico o
Esteso senza cambiare la tipografia dell’opera né il risultato della stampa. La
lettura continua segue l’ordine dell’albero: i collegamenti raggiungono una posizione,
non soltanto il contenuto riutilizzato. I pannelli scorrono indipendentemente.

## Una responsabilità, una infrastruttura

Usa MyLayout per la struttura generale; MyAdministration per il contenuto operativo;
MySplit per dimensioni e pannelli; MyTree per le gerarchie; MyContextMenu e
MyToolbar per le azioni; MyModal per i dialoghi; MyQuickHelp per l’assistenza.
MyBusy coordina le operazioni, MyDataApp le preferenze, MyTheme l’aspetto grafico.
MyConfig governa configurazione e policy; MyGroups le prerogative effettive.

Le viste di dominio compongono queste infrastrutture. Non duplicano singleton,
contatori delle richieste, persistenza o controlli autorizzativi. Il backend è
sempre l’autorità: nascondere una voce o disabilitare un pulsante non protegge un URL.
Vedere [architettura e qualità dell’interazione](UX_GUIDELINES.md).

## Dal manuale al tuo applicativo

Per iniziare usa [installazione e aggiornamento](INSTALLATION.md), verifica i
requisiti e scegli lo scenario appropriato. In un HOST EXISTING conserva login,
utenti, database, layout e rotte. Attiva solo i moduli necessari con consensi
separati per dipendenze, migration e operazioni sui sorgenti.

Per configurare l’interfaccia consulta [MyTheme](THEME_API.md) e
[MyConfig](CORE_API.md#myconfig-010--api-effettive). Per le integrazioni operative,
[autenticazione e posta](AUTH_MAIL_API.md), [gruppi](GROUPS_API.md),
[contesto Inertia](INERTIA_API.md) e [progettazione applicativa](APPLICATION_DESIGN_API.md).
Gli esempi copiano codice d’uso, non il motore interno del laboratorio.

## Diagnosi essenziale

Pagina bianca: osserva prima le eccezioni JavaScript e gli import effettivi;
una build riuscita non prova il montaggio. API vuote: verifica endpoint, HTTP,
Gate, catalogo attivato e revisione; non azzerare le impostazioni. Tema inatteso:
distingui generale, preferenza personale, anteprima locale e prop esplicita.
Timeout inatteso: verifica TTL Laravel, driver, polling e MySession senza creare
un secondo monitor. Per problemi infrastrutturali controlla permessi e log HOST
senza disabilitare CSRF, TLS, AppArmor o autorizzazioni.

Copia non disponibile in HTTP: Clipboard API richiede contesto sicuro e permessi
browser; seleziona il codice e usa la copia manuale. Un invio incerto non è un
salvataggio riuscito: rileggi i valori dal server prima di riprovare.

## Come mantenere la guida

La fonte editoriale è documentation/Wiki/manual, con collocazioni in editorial.json.
Non modificare manualmente guide.json, index.json, chapters, contracts.json o le
proiezioni Markdown nella radice. I contratti Vue sono derivati con il parser già
presente nell’ambiente di sviluppo; il generatore usa la libreria standard Python.

```bash
clear
MYVUE_PARSER_ROOT=/percorso/host node documentation/Wiki/extract-contracts.mjs
python3 documentation/Wiki/build-guide.py --updated 2026-12-08
```

Il percorso HOST serve solo a trovare il parser già installato: non è una dipendenza
runtime del Package. Prima di dichiarare completa una modifica aggiorna il manoscritto,
rigenera le proiezioni e verifica API, riferimenti, build e rendering pertinenti.

## Creare la prima opera

Nell’applicativo Tester apri `/wiki?view=library`. La biblioteca inizialmente vuota
è intenzionale: non vengono create opere personali dimostrative. Usa **Nuova opera**,
inserisci titolo e dati richiesti e conferma. Se il comando non è disponibile,
verifica l’abilitazione del modulo e il Gate HOST `myvue.wiki.create`; i privilegi
amministrativi non sostituiscono i diritti documentali.

Apri l’opera, crea una posizione nell’albero e usa l’editor originale per il
contenuto. Salva prima di esportare la versione salvata; pubblica solo quando
vuoi produrre un’edizione pubblicata. Posizioni diverse possono riusare lo stesso
contenuto, senza diventare la stessa posizione di lettura.

## Esportare e conservare un PDF

Usa **Esporta PDF** dalla toolbar o dal menu contestuale della posizione. Scegli
opera, ramo, sezione o selezione e controlla nel riepilogo origine e ambito. Bozza,
salvata e pubblicata sono fonti distinte: l’esportazione non salva né pubblica
automaticamente il lavoro. Per la bozza controlla la filigrana nel profilo.

Scegli un originale editoriale, modifica gli override consentiti e premi
**Genera anteprima**. L’anteprima è il PDF realmente prodotto, non uno schema HTML.
Le opere più grandi richiedono un worker Laravel attivo. **Scarica PDF** riutilizza
lo stesso artefatto autorizzato; modificare contenuti o opzioni richiede una nuova
generazione. Profili personali e condivisi non cambiano l’opera e non concedono
diritti sui suoi contenuti. Le preferenze di interfaccia restano separate.

Nel PDF gli esempi sono rappresentazioni statiche dei componenti originali con
stati sintetici: non sono controlli interattivi. I servizi sono accompagnati da
codice e risultati della fixture; nessuna immagine attesta connessioni LDAP, SMTP
o autorizzazioni reali. Il configuratore illustrato usa un PDF sintetico già
generato dal servizio comune, non una richiesta al backend dell’applicativo.
