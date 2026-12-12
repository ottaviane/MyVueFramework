<!-- Generato da documentation/Wiki/manual/SECURITY.md; modificare la fonte, poi build-guide.py. -->
# Sicurezza

Aggiornamento:2026-12-12. Documento della1.2.0-beta.3; beta.1 e beta.2 immutate. Le correzioni saranno rivolte alla beta più recente; non è promessa
una finestra di supporto o la copertura di ogni versione storica.

## Perimetro beta.3

Collaudi manuali utente del consolidamento su FinalTest e Autorimessa_sviluppo;
nessuna ripetizione della qualificazione beta.2. LDAP reale, moduli opzionali e
le verifiche infrastrutturali PDF residue non sono attestati dalla beta.3.
Le limitazioni complete e la futura patch 09 sono nelle [note di rilascio](RELEASE_NOTES.md).

## Evidenze e confini della qualificazione beta.2

Controlli documentali su identità sintetiche, SQLite/storage isolati e API native:
ACL correnti prima di revisioni/asset, revoca immediata delle appartenenze richieste,
conflitti CAS e import ZIP non validi. Nessun bypass ADMIN/DEVELOPER o cache
persistente dei privilegi. I manifest editoriali nuovi legano la revisione alla
posizione e alla policy della pubblicazione, verificata contro quella attuale.
Le evidenze non sono una certificazione di sicurezza assoluta o di un HOST reale.

HTML storico richiede contenuti fidati o sanificazione HOST; JSON raccomandato.
Retention prudenziale senza cancellazioni fisiche automatiche degli asset.
La collisione CLI Development Mode è risolta con `--release-version`; la vecchia
opzione non ha alias. La sostituzione del symlink vendor verifica il collegamento
del piano e non modifica il checkout. Consensi e limiti in DEVELOPMENT_MODE.

## Segnalazione riservata

Per le versioni pubblicate, usare **Security → Advisories → Report a vulnerability**
nel repository ufficiale, se il maintainer ha abilitato la segnalazione privata.
Non aprire issue pubbliche con exploit, credenziali, dump, dati personali o percorsi
operativi. Se il pulsante manca, chiedere al maintainer un canale riservato senza
pubblicare i dettagli. Non viene indicata una casella email non verificata.
L’abilitazione del canale resta un’operazione del maintainer al momento della
creazione del repository; questo documento non attesta che sia già attivo.

Indicare versione/tag e modulo, contesto minimo riproducibile, impatto e passaggi
sanitizzati. Non allegare .env, cookie/token, password, database, journal o manifest
privati del Development Mode. Non sono state eseguite campagne di penetration test.

## Limiti noti della beta

- Backend MyWiki JSON implementato; HTML storico richiede sempre contenuti fidati o sanificazione HOST.
- Documentazione opzionale: il tag beta.1 può perdere il file precedente
  in una sostituzione fallita. Correzione inclusa nella beta.2 in DocDocumentController0.2.1,
  verificata con guasti isolati, ancora Da collaudare sugli storage HOST. Il tag
  precedente resta immutato ed escluso dal profilo raccomandato per queste operazioni.
- DigitalSign non è una verifica crittografica. FileStorage necessita di policy e
  percorsi validati HOST; LDAP necessita di TLS e configurazione HOST verificati.
- Autorizzazioni e controllo degli accessi devono essere effettivi nel backend.
  Nascondere una voce di menu non costituisce un controllo di sicurezza.
- Backup e journal sono privati; un errore Composer non garantisce rollback atomico
  del vendor. Development Mode rifiuta transizioni in produzione.

Per i prerequisiti e le capacità sperimentali vedere README e INSTALLATION.
Guida maintainer al canale privato: [GitHub](https://docs.github.com/en/code-security/security-advisories/working-with-repository-security-advisories/configuring-private-vulnerability-reporting-for-a-repository).


## Confini del consolidamento pre-release

Il ramo Wiki `library-json-v1` valida i contenuti JSON, rifiuta tipi e attributi
estranei e proietta testo/HTML con escaping. Una chiave esempio strutturata non
viene interpretata come codice e viene rifiutata con 422. I client documentali
usano fixture compilate, non endpoint amministrativi HOST.

Il contratto Wiki storico HTML rimane distinto: l’HOST deve fornire HTML fidato
e sanificato lato server. Le viste storiche con `v-html` e l’editor contenteditable
non rendono sicuro HTML arbitrario. Non importarvi contenuti non fidati. Un eventuale
sanificatore o una conversione automatica richiedono un progetto approvato; non è
stata aggiunta una dipendenza né modificata silenziosamente l’API legacy.

Gli audit descrivono soltanto il grafo e la data controllati: zero advisory non
costituisce prova di assenza di vulnerabilità e non copre dipendenze opzionali
non installate. Nessun segreto o credenziale deve entrare nei sorgenti, nei
playground, nel catalogo pubblico o nelle props Inertia.


## Prerequisiti di sicurezza beta.2

Usare Laravel>=13.46 nella linea13 per gli avvisi del9dicembre2026 (query relation,
validazione, proxy/URL/redirect). Guzzle7, se installato, richiede>=7.17.4.
I vendor e i lock degli HOST non sono distribuiti né aggiornati dal Package.
Fonti: [Laravel](https://github.com/laravel/framework/security/advisories/GHSA-4829-mfp9-g3rr),
[Guzzle](https://github.com/guzzle/guzzle/security/advisories/GHSA-q8xj-qg45-4pvq).

PDF fail-closed: PdfService0.2.1 richiede il launcher fidato anche da CLI. Nessuna
esecuzione diretta di Bubblewrap, nessun runtime incluso o installato implicitamente.
Il modulo opzionale non blocca un HOST che non lo seleziona. Il deployment per-HOST
resta sperimentale, con prerequisiti e prove pendenti documentati in PDF_DEPLOYMENT.
