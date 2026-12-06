<?php
/**
 * File: src/Documentazione/Http/DocumentazioneController.php
 * Versione componente: 0.1.0
 * Aggiornamento: 2026-12-02
 * Ambito: OPTIONAL Documentazione; destinazione framework 1.2.0 in sviluppo.
 * Provenienza: Legacy/be/app/Http/Controllers/Documentazione/DocumentazioneController.php
 * Scopo: Azioni storiche CRUD/albero/ordinamento; nessuna dipendenza dal controller App.
 * Risposte status/message/data/errors preservate; accesso protetto dalle rotte del modulo.
 * Configurazione e contratti: config/myvue-framework.php e MIGRATION.md.
 * Nessun collaudo funzionale eseguito.
 */

namespace MyVueFramework\Documentazione\Http;

use Illuminate\Http\Request;

use MyVueFramework\Documentazione\DocumentazioneService;

use MyVueFramework\Documentazione\Models\DocCapitolo;
use MyVueFramework\Documentazione\Models\DocSezione;
use MyVueFramework\Documentazione\Models\DocDocument;

use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DocumentazioneController
{
    public function index()
    {
        $page = config('myvue-framework.documentazione.page');
        abort_unless(is_string($page) && $page !== '', 404);
        if (!class_exists(Inertia::class)) {
            throw new \LogicException('La pagina Documentazione richiede inertiajs/inertia-laravel.');
        }
        return Inertia::render($page);
    }

    public function tree()
    {
        return response()->json([
            'status' => true,
            'message' => 'Albero documentazione caricato correttamente.',
            'data' => DocumentazioneService::getTree(),
            'errors' => null,
        ]);
    }

    public function treeAdmin()
    {
        return response()->json([
            'status' => true,
            'message' => 'Albero documentazione amministrativo caricato correttamente.',
            'data' => DocumentazioneService::getTree(false),
            'errors' => null,
        ]);
    }
    public function reorder(Request $request)
    {
        $validated = $request->validate([
            'type' => ['required', 'in:capitoli,sezioni,documents'],
            'items' => ['required', 'array'],
            'items.*.id' => ['required', 'integer'],
            'items.*.ordine' => ['required', 'integer'],
            'items.*.parent_id' => ['nullable', 'integer'],
        ]);

        DB::transaction(function () use ($validated) {

            foreach ($validated['items'] as $item) {

                if ($validated['type'] === 'capitoli') {
                    DocCapitolo::where('id', $item['id'])->update([
                        'ordine' => $item['ordine'],
                    ]);
                }

                if ($validated['type'] === 'sezioni') {
                    DocSezione::where('id', $item['id'])->update([
                        'ordine' => $item['ordine'],
                        'doc_capitolo_id' => $item['parent_id'],
                    ]);
                }

                if ($validated['type'] === 'documents') {
                    DocDocument::where('id', $item['id'])->update([
                        'ordine' => $item['ordine'],
                        'doc_sezione_id' => $item['parent_id'],
                    ]);
                }
            }
        });

        return response()->json([
            'status' => true,
            'message' => 'Ordinamento aggiornato correttamente.',
            'data' => null,
            'errors' => null,
        ]);
    }
}
