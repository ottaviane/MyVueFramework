<?php
/**
 * File: src/Documentazione/Http/DocDocumentController.php
 * Versione componente: 0.2.0
 * Aggiornamento: 2026-12-04
 * Ambito: OPTIONAL Documentazione; destinazione framework 1.2.0 in sviluppo.
 * Provenienza: Legacy/be/app/Http/Controllers/Documentazione/DocDocumentController.php
 * Scopo: Upload PDF, aggiornamento, soft delete, download e preview storici con disco/percorso configurabili.
 * Campi/MIME PDF e default 20480 KiB preservati; limite da MyConfig con policy HOST; non elimina i file al soft delete.
 * Configurazione e contratti: config/myvue-framework.php e MIGRATION.md.
 * Nessun collaudo funzionale eseguito.
 */

namespace MyVueFramework\Documentazione\Http;

use MyVueFramework\Documentazione\Models\DocDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DocDocumentController
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'doc_sezione_id' => ['required', 'exists:doc_sezioni,id'],
            'titolo' => ['required', 'string', 'max:255'],
            'descrizione' => ['nullable', 'string'],
            'file' => ['required', 'file', 'mimes:pdf', 'max:'.app(\MyVueFramework\Config\MyConfigService::class)->get('files.documentation_max_kib')],
            'ordine' => ['nullable', 'integer'],
            'enabled' => ['nullable', 'boolean'],
        ]);

        $file = $request->file('file');

        $path = $file->store(config('myvue-framework.documentazione.directory'), config('myvue-framework.documentazione.disk'));

        $document = DocDocument::create([
            'doc_sezione_id' => $validated['doc_sezione_id'],
            'titolo' => $validated['titolo'],
            'descrizione' => $validated['descrizione'] ?? null,
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'ordine' => $validated['ordine'] ?? 0,
            'enabled' => $validated['enabled'] ?? true,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Documento caricato correttamente.',
            'data' => $document,
            'errors' => null,
        ]);
    }

    public function update(Request $request, DocDocument $document)
    {
        $validated = $request->validate([
            'doc_sezione_id' => ['nullable', 'exists:doc_sezioni,id'],
            'titolo' => ['required', 'string', 'max:255'],
            'descrizione' => ['nullable', 'string'],
            'file' => ['nullable', 'file', 'mimes:pdf', 'max:'.app(\MyVueFramework\Config\MyConfigService::class)->get('files.documentation_max_kib')],
            'ordine' => ['nullable', 'integer'],
            'enabled' => ['nullable', 'boolean'],
        ]);

        if ($request->hasFile('file')) {
            if ($document->path && Storage::disk(config('myvue-framework.documentazione.disk'))->exists($document->path)) {
                Storage::disk(config('myvue-framework.documentazione.disk'))->delete($document->path);
            }

            $file = $request->file('file');

            $validated['path'] = $file->store(config('myvue-framework.documentazione.directory'), config('myvue-framework.documentazione.disk'));
            $validated['original_name'] = $file->getClientOriginalName();
            $validated['mime_type'] = $file->getMimeType();
            $validated['size'] = $file->getSize();
        }

        unset($validated['file']);

        $document->update($validated);

        return response()->json([
            'status' => true,
            'message' => 'Documento aggiornato correttamente.',
            'data' => $document,
            'errors' => null,
        ]);
    }

    public function destroy(DocDocument $document)
    {
        $document->delete();

        return response()->json([
            'status' => true,
            'message' => 'Documento eliminato correttamente.',
            'data' => null,
            'errors' => null,
        ]);
    }

    public function download(DocDocument $document)
    {
        abort_unless(
            $document->enabled,
            404
        );

        abort_unless(
            Storage::disk(config('myvue-framework.documentazione.disk'))->exists($document->path),
            404
        );

        return Storage::disk(config('myvue-framework.documentazione.disk'))->download(
            $document->path,
            $document->original_name ?? $document->titolo . '.pdf'
        );
    }

    public function preview(DocDocument $document)
    {
        abort_unless(
            $document->enabled,
            404
        );

        abort_unless(
            Storage::disk(config('myvue-framework.documentazione.disk'))->exists($document->path),
            404
        );

        return response()->file(
            Storage::disk(config('myvue-framework.documentazione.disk'))->path($document->path),
            [
                'Content-Type' => $document->mime_type ?? 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . ($document->original_name ?? $document->titolo . '.pdf') . '"',
            ]
        );
    }
}
