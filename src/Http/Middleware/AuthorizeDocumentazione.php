<?php
/**
 * File: src/Http/Middleware/AuthorizeDocumentazione.php
 * Versione componente: 0.1.0
 * Aggiornamento: 2026-12-02
 * Ambito: OPTIONAL middleware; destinazione framework 1.2.0 in sviluppo.
 * Provenienza: Integrazione nuova del codice storico nel pacchetto
 * Scopo: Autorizzazione Documentazione tramite Gate HOST; nessuna dipendenza da ruoli o UserAbilitations.
 * Azioni view/manage; accesso negato se l’host non definisce le abilità configurate.
 * Configurazione e contratti: config/myvue-framework.php e MIGRATION.md.
 * Nessun collaudo funzionale eseguito.
 */

namespace MyVueFramework\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AuthorizeDocumentazione
{
    public function handle(Request $request, Closure $next, string $action = 'view')
    {
        abort_unless(config('myvue-framework.documentazione.enabled', false), 404);
        $ability = config('myvue-framework.documentazione.abilities.'.$action);
        abort_unless(is_string($ability) && $ability !== '', 403);
        Gate::authorize($ability, array_values($request->route()->parameters()));
        return $next($request);
    }
}
