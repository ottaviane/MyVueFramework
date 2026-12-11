<?php
/**
 * File: src/Documentazione/Http/DocDocumentController.php
 * Versione componente: 0.2.1
 * Aggiornamento: 2026-12-07
 * Ambito: OPTIONAL Documentazione; destinazione framework 1.2.0 in sviluppo.
 * Provenienza: Legacy/be/app/Http/Controllers/Documentazione/DocDocumentController.php
 * Scopo: Upload PDF, aggiornamento, soft delete, download e preview storici con disco/percorso configurabili.
 * Campi/MIME PDF e default 20480 KiB preservati; limite da MyConfig con policy HOST; non elimina i file al soft delete.
 * Configurazione e contratti: config/myvue-framework.php e MIGRATION.md.
 * Sostituzione: acquisizione verificata, confronto concorrente e commit DB prima del cleanup.
 * Esito DB/storage incerto: conserva i file; nessuna atomicità filesystem/DB presunta.
 */

namespace MyVueFramework\Documentazione\Http;

use MyVueFramework\Documentazione\Models\DocDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Exceptions\HttpResponseException;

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

        $disk = Storage::disk(config('myvue-framework.documentazione.disk'));
        $attributes = $this->acquireFile($request, $disk);
        try {
            $connection = (new DocDocument())->getConnection();
            $document = $connection->transaction(function () use ($validated, $attributes, $disk, $connection) {
                $connection->afterRollBack(fn () => $this->discardUnreferenced($disk, $attributes['path']));
                $document = DocDocument::create([
                    'doc_sezione_id' => $validated['doc_sezione_id'],
                    'titolo' => $validated['titolo'],
                    'descrizione' => $validated['descrizione'] ?? null,
                    ...$attributes,
                    'ordine' => $validated['ordine'] ?? 0,
                    'enabled' => $validated['enabled'] ?? true,
                ]);
                if (!$document->exists) throw new \RuntimeException('Document creation rejected.');
                return $document;
            }, 1);
        } catch (\Throwable $failure) {
            $this->discardUnreferenced($disk, $attributes['path']);
            $this->storageFailure('Salvataggio non confermato. Nessun documento precedente è stato rimosso; verificare lo stato prima di riprovare.');
        }

        return response()->json([
            'status' => true,
            'message' => $connection->transactionLevel() > 0 ? 'Documento acquisito. Il salvataggio sarà definitivo alla conferma dell’applicazione.' : 'Documento caricato correttamente.',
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

        $disk = Storage::disk(config('myvue-framework.documentazione.disk'));
        $replacement = $request->hasFile('file') ? $this->acquireFile($request, $disk) : [];
        unset($validated['file']);
        $expectedPath = $document->path;
        $cleanupWarning = false;
        $connection = $document->getConnection();
        try {
            $document = $connection->transaction(function () use ($document, $validated, $replacement, $expectedPath, $disk, $connection, &$cleanupWarning) {
                // Non fidarsi del model risolto prima dell'upload. Il lock serializza i writer
                // sui DB che lo supportano; il confronto impedisce sostituzioni obsolete.
                $current = $document->newQuery()->whereKey($document->getKey())->lockForUpdate()->firstOrFail();
                if ($replacement && $current->path !== $expectedPath) {
                    throw new HttpResponseException(response()->json([
                        'status' => false, 'message' => 'Il documento è stato sostituito da un altro operatore. Ricaricare prima di riprovare.',
                        'data' => null, 'errors' => ['code' => 'document-conflict'],
                    ], 409));
                }
                if ($replacement) $connection->afterRollBack(fn () => $this->discardUnreferenced($disk, $replacement['path'], $current));
                $oldPath = $current->path;
                $current->fill([...$validated, ...$replacement]);
                if (!$current->save()) throw new \RuntimeException('Document save rejected.');
                if ($replacement && $oldPath && $oldPath !== $current->path) {
                    // Anche in una transazione HOST esterna: mai cancellare prima del commit effettivo.
                    $connection->afterCommit(function () use ($disk, $oldPath, $current, &$cleanupWarning) {
                        $cleanupWarning = !$this->discardUnreferenced($disk, $oldPath, $current);
                    });
                }
                return $current;
            }, 1);
        } catch (\Throwable $failure) {
            if ($replacement) $this->discardUnreferenced($disk, $replacement['path'], $document);
            if ($failure instanceof HttpResponseException) throw $failure;
            $this->storageFailure('Esito dell’aggiornamento non confermato. Verificare il documento prima di riprovare; nessun tentativo automatico è stato eseguito.');
        }

        return response()->json([
            'status' => true,
            'message' => $connection->transactionLevel() > 0 ? 'Aggiornamento predisposto. Il salvataggio sarà definitivo alla conferma dell’applicazione.' : ($cleanupWarning ? 'Documento aggiornato. Pulizia del file precedente non confermata: richiedere una verifica dello storage.' : 'Documento aggiornato correttamente.'),
            'data' => $document,
            'errors' => null,
        ]);
    }

    /** Acquisisce un percorso univoco Laravel, verifica esistenza e dimensione prima del DB. */
    private function acquireFile(Request $request, $disk): array
    {
        $file = $request->file('file');
        $path = null;
        try {
            // hashName è quello usato da store(): noto anche se una scrittura parziale fallisce.
            $path = $file->hashName(config('myvue-framework.documentazione.directory'));
            $stored = $file->store(config('myvue-framework.documentazione.directory'), config('myvue-framework.documentazione.disk'));
            if (!is_string($stored) || $stored === '') throw new \RuntimeException('Upload not confirmed.');
            $path = $stored;
            if (!$disk->exists($path) || $disk->size($path) !== $file->getSize()) {
                throw new \RuntimeException('Upload not confirmed.');
            }
            return ['path' => $path, 'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(), 'size' => $file->getSize()];
        } catch (\Throwable $failure) {
            if (is_string($path) && $path !== '') $this->discardUnreferenced($disk, $path);
            $this->storageFailure('Acquisizione del nuovo allegato non completata. Il documento originale è invariato.');
        }
    }

    /** In caso di DB non leggibile/commit incerto conserva il file: meglio un orfano che una perdita. */
    private function discardUnreferenced($disk, string $path, ?DocDocument $model = null): bool
    {
        try {
            $model ??= new DocDocument();
            // Attendere anche eventuali transazioni esterne/savepoint HOST.
            $connection = $model->getConnection();
            if ($connection->transactionLevel() > 0) {
                $cleanup = fn () => $this->discardUnreferenced($disk, $path, $model);
                $connection->afterCommit($cleanup);
                $connection->afterRollBack($cleanup);
                return true;
            }
            // Un errore di commit può azzerare il contatore Laravel lasciando PDO non risolto.
            if ($connection->getPdo()->inTransaction()) throw new \RuntimeException('Unconfirmed transaction outcome.');
            if ($model->newQueryWithoutScopes()->useWritePdo()->where('path', $path)->exists()) return true;
            if (!$disk->exists($path)) return true;
            if ($disk->delete($path)) return true;
        } catch (\Throwable $failure) {
            // Niente percorso, nome originale o eccezione storage potenzialmente riservata nei log.
        }
        try { Log::warning('MyVueFramework Documentazione: pulizia allegato non confermata; verifica storage necessaria.'); }
        catch (\Throwable) { /* Un logger HOST indisponibile non cambia un commit già confermato. */ }
        return false;
    }

    private function storageFailure(string $message): never
    {
        throw new HttpResponseException(response()->json([
            'status' => false, 'message' => $message, 'data' => null,
            'errors' => ['code' => 'document-storage-unconfirmed'],
        ], 503));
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
