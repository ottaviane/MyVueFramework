<?php
/**
 * File: database/migrations/2026_06_18_164205_create_doc_sezioni_table.php
 * Versione componente: 0.1.0
 * Aggiornamento: 2026-12-02
 * Ambito: OPTIONAL Documentazione; destinazione framework 1.2.0 in sviluppo.
 * Provenienza: Legacy/be/database/migrations/2026_06_18_164205_create_doc_sezioni_table.php
 * Scopo: Schema storico doc_* senza tabelle utenti o dati dimostrativi.
 * Solo pubblicazione/adozione esplicita; nessuna migration eseguita o caricata automaticamente.
 * Configurazione e contratti: config/myvue-framework.php e MIGRATION.md.
 * Nessun collaudo funzionale eseguito.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doc_sezioni', function (Blueprint $table) {

            $table->id();

            $table->foreignId('doc_capitolo_id')
                ->constrained('doc_capitoli')
                ->cascadeOnDelete();

            $table->string('titolo');

            $table->text('descrizione')->nullable();

            $table->integer('ordine')->default(0);

            $table->boolean('enabled')->default(true);

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doc_sezioni');
    }
};
