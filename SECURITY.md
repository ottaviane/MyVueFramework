# Sicurezza

Aggiornamento: 2026-12-06. MyVueFramework 1.2.0-beta.1 è una release sperimentale in
preparazione. Le correzioni saranno rivolte alla beta più recente; non è promessa
una finestra di supporto o la copertura di ogni versione storica.

## Segnalazione riservata

Dopo la pubblicazione, usare **Security → Advisories → Report a vulnerability**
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

- Backend Wiki e sanitizzazione HTML non disponibili: funzionalità non attivabile
  come backend generico per contenuti non fidati.
- Documentazione opzionale: un guasto nell’aggiornamento allegati può perdere il
  file precedente; esclusa dal profilo beta raccomandato in attesa di correzione.
- DigitalSign non è una verifica crittografica. FileStorage necessita di policy e
  percorsi validati HOST; LDAP necessita di TLS e configurazione HOST verificati.
- Autorizzazioni e controllo degli accessi devono essere effettivi nel backend.
  Nascondere una voce di menu non costituisce un controllo di sicurezza.
- Backup e journal sono privati; un errore Composer non garantisce rollback atomico
  del vendor. Development Mode rifiuta transizioni in produzione.

Per i prerequisiti e le capacità sperimentali vedere README e INSTALLATION.
Guida maintainer al canale privato: [GitHub](https://docs.github.com/en/code-security/security-advisories/working-with-repository-security-advisories/configuring-private-vulnerability-reporting-for-a-repository).
