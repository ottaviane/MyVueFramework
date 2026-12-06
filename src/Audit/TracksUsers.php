<?php
/**
 * File: src/Audit/TracksUsers.php
 * Versione componente: 0.1.0
 * Aggiornamento: 2026-12-02
 * Ambito: OPTIONAL Audit; destinazione framework 1.2.0 in sviluppo.
 * Provenienza: Legacy/be/app/Models/Traits/TracksUsers.php
 * Scopo: Audit Eloquent created_by/updated_by recuperato; attivazione e guard configurabili.
 * Richiede colonne compatibili con l’ID dell’host; non impone un model User.
 * Configurazione e contratti: config/myvue-framework.php e MIGRATION.md.
 * Nessun collaudo funzionale eseguito.
 */

namespace MyVueFramework\Audit;

use Illuminate\Support\Facades\Auth;

trait TracksUsers
{
    protected static function bootTracksUsers(): void
    {
        static::creating(function ($model) {
            if (config('myvue-framework.audit.enabled', false) && Auth::guard(config('myvue-framework.audit.guard'))->check()) {
                if (empty($model->created_by)) {
                    $model->created_by = Auth::guard(config('myvue-framework.audit.guard'))->id();
                }

                $model->updated_by = Auth::guard(config('myvue-framework.audit.guard'))->id();
            }
        });

        static::updating(function ($model) {
            if (config('myvue-framework.audit.enabled', false) && Auth::guard(config('myvue-framework.audit.guard'))->check()) {
                $model->updated_by = Auth::guard(config('myvue-framework.audit.guard'))->id();
            }
        });
    }
}
