<?php
/**
 * File: src/Contracts/SessionStatus.php
 * Versione componente: 0.1.0
 * Aggiornamento: 2026-12-02
 * Ambito: CORE Session; destinazione framework 1.2.0 in sviluppo.
 * Provenienza: Integrazione nuova del codice storico nel pacchetto
 * Scopo: Contratto per lo stato sessione, sostituibile dall’host per driver o sistemi differenti.
 * API e dipendenze documentate nel codice e in COMPONENTS.md.
 * Configurazione e contratti: config/myvue-framework.php e MIGRATION.md.
 * Nessun collaudo funzionale eseguito.
 */

namespace MyVueFramework\Contracts;

use Illuminate\Http\Request;

interface SessionStatus
{
    /** Payload MySession: remaining_seconds, lifetime_seconds, user_id, expired. */
    public function current(Request $request): array;
}
