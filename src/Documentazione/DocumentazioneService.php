<?php
/**
 * File: src/Documentazione/DocumentazioneService.php
 * Versione componente: 0.1.0
 * Aggiornamento: 2026-12-02
 * Ambito: OPTIONAL Documentazione; destinazione framework 1.2.0 in sviluppo.
 * Provenienza: Legacy/be/app/Services/Documentazione/DocumentazioneService.php
 * Scopo: Albero capitoli/sezioni/documenti; getTree(bool $onlyEnabled=true) invariato.
 * API e dipendenze documentate nel codice e in COMPONENTS.md.
 * Configurazione e contratti: config/myvue-framework.php e MIGRATION.md.
 * Nessun collaudo funzionale eseguito.
 */

namespace MyVueFramework\Documentazione;

use MyVueFramework\Documentazione\Models\DocCapitolo;

class DocumentazioneService
{
    public static function getTree(bool $onlyEnabled = true)
    {
        return DocCapitolo::query()
            ->when($onlyEnabled, fn ($query) => $query->where('enabled', true))
            ->with([
                'sezioni' => function ($query) use ($onlyEnabled) {
                    $query
                        ->when($onlyEnabled, fn ($q) => $q->where('enabled', true))
                        ->orderBy('ordine');
                },
                'sezioni.documents' => function ($query) use ($onlyEnabled) {
                    $query
                        ->when($onlyEnabled, fn ($q) => $q->where('enabled', true))
                        ->orderBy('ordine');
                },
            ])
            ->orderBy('ordine')
            ->get();
    }
}
