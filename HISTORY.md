<!-- Generato da documentation/Wiki/manual/HISTORY.md; modificare la fonte, poi build-guide.py. -->
# Cronologia e disponibilità del manuale

## Beta pubblica e sorgente corrente

v1.2.0-beta.1 rimane la prima beta pubblicata. Il target stabile è 1.2.0.
MyAuth LOCAL/LDAP avanzato, MyMail, gruppi e amministrazione, progettazione
applicativa, MyBusy e il nuovo MyWiki appartengono allo sviluppo successivo.
Non confondere implementazione, verifica tecnica e conferma funzionale dell’utente.
Il dettaglio delle modifiche è in [CHANGELOG](CHANGELOG.md).

## Dichiarazioni superate conservate come storia

La beta.1 non distribuiva il backend MyWiki JSON né PdfService. Il candidato in
sviluppo li comprende; questo non aggiorna automaticamente gli HOST installati
con la beta.1. Analogamente i primi resoconti MyAuth e amministrazione precedevano
MyGroups, MyRoutes, MyPages e MyMenu: le relative assenze sono dati storici, non
limiti correnti. Le evidenze isolate e i collaudi utente restano distinti.

La precedente guida Core descriveva MyLayout 1.4.0 con logout separato dal motore
MyAuth. Questo comportamento è superato: MyLayout corrente usa il coordinatore
canonico condiviso. Il vecchio ritorno logout undefined è sostituito dal booleano
di avvio; true non certifica l’esito di autenticazione.

I contratti comuni riportavano 57 token. Il catalogo corrente contiene 63 token
cromatici e sette token ergonomici separati. Le informazioni attuali appartengono
a [MyTheme](THEME_API.md), unica autorità della palette.

Il modello documentale MyButton A/B attendeva approvazione prima del catalogo.
Il collaudo visivo dell’utente ha approvato struttura funzionale, Example First e
riuso; il blocco C è ora autorizzato. Il riscontro non certifica automaticamente
ogni componente, browser o flusso backend degli esempi successivi.

## Limiti da conservare durante l’evoluzione

Scritture amministrative reali, interoperabilità LDAP, account privilegiati,
concorrenza backend, build HOST diverse, accessibilità completa e opere molto
estese richiedono i rispettivi collaudi. Gli esempi documentali con fixture non
sostituiscono tali verifiche. La guida non esegue migration, bootstrap di account,
configurazioni SMTP o modifica di sorgenti applicativi.
