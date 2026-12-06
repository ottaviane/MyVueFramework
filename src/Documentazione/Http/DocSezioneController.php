<?php
/**
 * File: src/Documentazione/Http/DocSezioneController.php
 * Versione componente: 0.1.0
 * Aggiornamento: 2026-12-02
 * Ambito: OPTIONAL Documentazione; destinazione framework 1.2.0 in sviluppo.
 * Provenienza: Legacy/be/app/Http/Controllers/Documentazione/DocSezioneController.php
 * Scopo: Azioni storiche CRUD/albero/ordinamento; nessuna dipendenza dal controller App.
 * Risposte status/message/data/errors preservate; accesso protetto dalle rotte del modulo.
 * Configurazione e contratti: config/myvue-framework.php e MIGRATION.md.
 * Nessun collaudo funzionale eseguito.
 */

namespace MyVueFramework\Documentazione\Http;

use MyVueFramework\Documentazione\Models\DocSezione;
use Illuminate\Http\Request;

class DocSezioneController
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'doc_capitolo_id' => ['required', 'exists:doc_capitoli,id'],
            'titolo' => ['required', 'string', 'max:255'],
            'descrizione' => ['nullable', 'string'],
            'ordine' => ['nullable', 'integer'],
            'enabled' => ['nullable', 'boolean'],
        ]);

        $sezione = DocSezione::create([
            'doc_capitolo_id' => $validated['doc_capitolo_id'],
            'titolo' => $validated['titolo'],
            'descrizione' => $validated['descrizione'] ?? null,
            'ordine' => $validated['ordine'] ?? 0,
            'enabled' => $validated['enabled'] ?? true,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Sezione creata correttamente.',
            'data' => $sezione,
            'errors' => null,
        ]);
    }

    public function update(Request $request, DocSezione $sezione)
    {
        $validated = $request->validate([
            'doc_capitolo_id' => ['nullable', 'exists:doc_capitoli,id'],
            'titolo' => ['required', 'string', 'max:255'],
            'descrizione' => ['nullable', 'string'],
            'ordine' => ['nullable', 'integer'],
            'enabled' => ['nullable', 'boolean'],
        ]);

        $sezione->update($validated);

        return response()->json([
            'status' => true,
            'message' => 'Sezione aggiornata correttamente.',
            'data' => $sezione,
            'errors' => null,
        ]);
    }

    public function destroy(DocSezione $sezione)
    {
        $sezione->delete();

        return response()->json([
            'status' => true,
            'message' => 'Sezione eliminata correttamente.',
            'data' => null,
            'errors' => null,
        ]);
    }
}
