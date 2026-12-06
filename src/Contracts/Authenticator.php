<?php
/**
 * File: src/Contracts/Authenticator.php
 * Versione componente: 0.1.0
 * Aggiornamento: 2026-12-02
 * Ambito: CORE Auth; destinazione framework 1.2.0 in sviluppo.
 * Provenienza: Integrazione nuova del codice storico nel pacchetto
 * Scopo: Contratto sostituibile per sistemi auth dell’host; nessun model, schema o metodo di login imposto.
 * API e dipendenze documentate nel codice e in COMPONENTS.md.
 * Configurazione e contratti: config/myvue-framework.php e MIGRATION.md.
 * Nessun collaudo funzionale eseguito.
 */

namespace MyVueFramework\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;

interface Authenticator
{
    /** Stabilisce l'identità tramite il sistema dell'host; null per credenziali non valide. */
    public function authenticate(Request $request): ?Authenticatable;

    public function user(Request $request): ?Authenticatable;

    public function logout(Request $request): void;
}
