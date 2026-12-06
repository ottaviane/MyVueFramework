<?php
/**
 * File: routes/documentazione.php
 * Versione componente: 0.1.0
 * Aggiornamento: 2026-12-02
 * Ambito: OPTIONAL Documentazione; destinazione framework 1.2.0 in sviluppo.
 * Provenienza: Legacy/be/routes/documentazione/documentazione_routes.php
 * Scopo: Rotte CRUD/tree/preview/download storiche; prefix/nome/middleware configurabili.
 * Autorizzazione view/manage tramite Gate HOST; pagina opzionale. Nessuna rotta Wiki o applicativa.
 * Configurazione e contratti: config/myvue-framework.php e MIGRATION.md.
 * Nessun collaudo funzionale eseguito.
 */

use Illuminate\Support\Facades\Route;
use MyVueFramework\Documentazione\Http\DocCapitoloController;
use MyVueFramework\Documentazione\Http\DocSezioneController;
use MyVueFramework\Documentazione\Http\DocDocumentController;
use MyVueFramework\Documentazione\Http\DocumentazioneController;

$options = config('myvue-framework.documentazione.routes');
Route::prefix($options['prefix'])->name($options['name'])->middleware($options['middleware'])->group(function () {
    if (config('myvue-framework.documentazione.page')) {
        Route::get('/', [DocumentazioneController::class, 'index'])->middleware('myvue.documentazione:view')->name('page');
    }
    Route::middleware('myvue.documentazione:view')->group(function () {
        Route::get('/tree', [DocumentazioneController::class, 'tree'])->name('tree');
        Route::get('/documents/{document}/download', [DocDocumentController::class, 'download'])->name('documents.download');
        Route::get('/documents/{document}/preview', [DocDocumentController::class, 'preview'])->name('documents.preview');
    });
    Route::middleware('myvue.documentazione:manage')->group(function () {
        Route::get('/tree-admin', [DocumentazioneController::class, 'treeAdmin'])->name('tree.admin');
        Route::post('/capitoli', [DocCapitoloController::class, 'store'])->name('capitoli.store');
        Route::put('/capitoli/{capitolo}', [DocCapitoloController::class, 'update'])->name('capitoli.update');
        Route::delete('/capitoli/{capitolo}', [DocCapitoloController::class, 'destroy'])->name('capitoli.destroy');
        Route::post('/sezioni', [DocSezioneController::class, 'store'])->name('sezioni.store');
        Route::put('/sezioni/{sezione}', [DocSezioneController::class, 'update'])->name('sezioni.update');
        Route::delete('/sezioni/{sezione}', [DocSezioneController::class, 'destroy'])->name('sezioni.destroy');
        Route::post('/documents', [DocDocumentController::class, 'store'])->name('documents.store');
        Route::put('/documents/{document}', [DocDocumentController::class, 'update'])->name('documents.update');
        Route::delete('/documents/{document}', [DocDocumentController::class, 'destroy'])->name('documents.destroy');
        Route::post('/reorder', [DocumentazioneController::class, 'reorder'])->name('reorder');
    });
});
