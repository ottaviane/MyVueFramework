<?php
/**
 * File: src/Files/FileStorage.php
 * Versione componente: 0.1.0
 * Aggiornamento: 2026-12-02
 * Ambito: OPTIONAL Files; destinazione framework 1.2.0 in sviluppo.
 * Provenienza: Legacy/be/app/Http/Controllers/Documentazione/DocDocumentController.php, store/update/destroy
 * Scopo: Estrazione delle operazioni generiche di storage e metadata del controller documenti.
 * Nessun endpoint universale o accesso pubblico al disco; validazione MIME/limiti e autorizzazione spettano al chiamante.
 * Configurazione e contratti: config/myvue-framework.php e MIGRATION.md.
 * Nessun collaudo funzionale eseguito.
 */

namespace MyVueFramework\Files;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class FileStorage
{
    /** Restituisce path/original_name/mime_type/size senza imporre database o URL pubbliche. */
    public function store(UploadedFile $file, ?string $directory = null, ?string $disk = null): array
    {
        $this->ensureEnabled();
        if (!$file->isValid()) {
            throw new \RuntimeException('File caricato non valido.');
        }
        $path = $file->store($directory ?? config('myvue-framework.files.directory'), $disk ?? config('myvue-framework.files.disk'));
        if ($path === false) {
            throw new \RuntimeException('Impossibile salvare il file.');
        }
        return [
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
        ];
    }

    public function exists(string $path, ?string $disk = null): bool
    {
        $this->ensureEnabled();
        return Storage::disk($disk ?? config('myvue-framework.files.disk'))->exists($path);
    }

    public function delete(string $path, ?string $disk = null): bool
    {
        $this->ensureEnabled();
        return Storage::disk($disk ?? config('myvue-framework.files.disk'))->delete($path);
    }

    private function ensureEnabled(): void
    {
        if (!config('myvue-framework.files.enabled', false)) {
            throw new \LogicException('Il servizio generico file è disattivato.');
        }
    }
}
