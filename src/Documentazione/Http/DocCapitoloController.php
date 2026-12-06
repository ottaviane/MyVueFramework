<?php
/**
 * File: src/Documentazione/Http/DocCapitoloController.php
 * Versione componente: 0.1.0
 * Aggiornamento: 2026-12-02
 * Ambito: OPTIONAL Documentazione; destinazione framework 1.2.0 in sviluppo.
 * Provenienza: Legacy/be/app/Http/Controllers/Documentazione/DocCapitoloController.php
 * Scopo: Azioni storiche CRUD/albero/ordinamento; nessuna dipendenza dal controller App.
 * Risposte status/message/data/errors preservate; accesso protetto dalle rotte del modulo.
 * Configurazione e contratti: config/myvue-framework.php e MIGRATION.md.
 * Nessun collaudo funzionale eseguito.
 */

namespace MyVueFramework\Documentazione\Http;

use MyVueFramework\Documentazione\Models\DocCapitolo;
use Illuminate\Http\Request;

class DocCapitoloController
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'titolo' => ['required', 'string', 'max:255'],
            'descrizione' => ['nullable', 'string'],
            'ordine' => ['nullable', 'integer'],
            'enabled' => ['nullable', 'boolean'],
        ]);

        $capitolo = DocCapitolo::create([
            'titolo' => $validated['titolo'],
            'descrizione' => $validated['descrizione'] ?? null,
            'ordine' => $validated['ordine'] ?? 0,
            'enabled' => $validated['enabled'] ?? true,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Capitolo creato correttamente.',
            'data' => $capitolo,
            'errors' => null,
        ]);
    }

    public function update(Request $request, DocCapitolo $capitolo)
    {
        $validated = $request->validate([
            'titolo' => ['required', 'string', 'max:255'],
            'descrizione' => ['nullable', 'string'],
            'ordine' => ['nullable', 'integer'],
            'enabled' => ['nullable', 'boolean'],
        ]);

        $capitolo->update($validated);

        return response()->json([
            'status' => true,
            'message' => 'Capitolo aggiornato correttamente.',
            'data' => $capitolo,
            'errors' => null,
        ]);
    }

    public function destroy(DocCapitolo $capitolo)
    {
        $capitolo->delete();

        return response()->json([
            'status' => true,
            'message' => 'Capitolo eliminato correttamente.',
            'data' => null,
            'errors' => null,
        ]);
    }
}
