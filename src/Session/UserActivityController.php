<?php
/**
 * File: src/Session/UserActivityController.php
 * Versione componente: 0.1.0
 * Aggiornamento: 2026-12-02
 * Ambito: CORE Session; destinazione framework 1.2.0 in sviluppo.
 * Provenienza: Legacy/be/app/Http/Controllers/Api/UserActivityController.php
 * Scopo: Endpoint di stato per MySession; envelope status/message/data preservato.
 * API e dipendenze documentate nel codice e in COMPONENTS.md.
 * Configurazione e contratti: config/myvue-framework.php e MIGRATION.md.
 * Nessun collaudo funzionale eseguito.
 */

namespace MyVueFramework\Session;

use MyVueFramework\Contracts\SessionStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserActivityController
{
    public function show(
        Request $request,
        SessionStatus $activity
    ): JsonResponse {
        $data = $activity->current($request);

        return response()->json([
            'status' => !$data['expired'],
            'message' => $data['expired']
                ? 'Sessione scaduta'
                : 'Sessione attiva',
            'data' => $data,
        ]);
    }
}