# Contratto HTTP storico 0.1

`http_baseline_01.json` contiene quattro risposte effettivamente osservate sulla
baseline 0.1.0 durante la Fase 4C, con middleware disabilitato e profilo temporaneo.
Non contiene chiavi di sessione, token, certificati o credenziali reali:
`test-only` è esclusivamente un input sintetico rifiutato prima dell'autenticazione.
La fixture è materiale di test originale del progetto, sotto la licenza del modulo.

I quattro casi mantengono il confronto regressivo con il contratto storico senza
richiedere la directory privata `0.1` accanto al clone. Il servizio candidato
continua a essere avviato e interrogato realmente. Il riferimento storico è ora
una fixture statica, non una seconda esecuzione HTTP: non dichiarare quest'ultima.
Le impronte dei sorgenti storici restano in `docs/BASELINE_01.sha256`.
