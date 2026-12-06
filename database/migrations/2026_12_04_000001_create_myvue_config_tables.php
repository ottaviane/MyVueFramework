<?php
/**
 * File: database/migrations/2026_12_04_000001_create_myvue_config_tables.php
 * Versione componente: 0.1.0 — Aggiornamento: 2026-12-04
 * Solo predisposizione: override JSON, revisione tecnica e audit senza valori, nessuna FK User.
 */
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function getConnection() { return config('myvue-framework.config.connection'); }
    public function up(): void
    {
        $db = DB::connection($this->getConnection()); $schema = $db->getSchemaBuilder();
        $schema->create('myvue_config', function (Blueprint $table) {
            $table->string('key', 191)->primary(); $table->json('value');
            $table->string('updated_by', 255)->nullable(); $table->timestamps();
        });
        $schema->create('myvue_config_state', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary(); $table->unsignedBigInteger('revision'); $table->string('catalog_hash', 64)->nullable();
        });
        $schema->create('myvue_config_audit', function (Blueprint $table) {
            $table->bigIncrements('id'); $table->unsignedBigInteger('revision')->unique();
            $table->json('operations'); $table->string('actor', 255)->nullable();
            $table->string('channel', 16); $table->timestamp('created_at');
        });
        $db->table('myvue_config_state')->insert(['id' => 1, 'revision' => 0, 'catalog_hash' => null]);
    }
    public function down(): void
    {
        $schema = DB::connection($this->getConnection())->getSchemaBuilder();
        foreach (['myvue_config_audit', 'myvue_config_state', 'myvue_config'] as $table) $schema->dropIfExists($table);
    }
};
