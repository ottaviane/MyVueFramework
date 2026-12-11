<?php

/** File: database/migrations/2026_12_06_000003_create_myvue_account_lifecycle_table.php — Versione componente: 0.1.0 — 2026-12-06.
 * Infrastruttura amministrativa opt-in; contratti, sicurezza e limiti in ADMINISTRATION_API.md.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $db = DB::connection(config('myvue-framework.groups.connection'));
        $table = config('myvue-framework.administration.accounts_table', 'myvue_account_lifecycle');
        if (! preg_match('/\A[a-z][a-z0-9_]{0,62}\z/D', $table)) {
            throw new LogicException('Nome tabella account non valido.');
        }
        if ($db->getSchemaBuilder()->hasTable($table)) {
            throw new LogicException('Tabella HOST esistente: nessuna conversione automatica.');
        }
        $db->getSchemaBuilder()->create($table, function (Blueprint $t) {
            // Identificativo opaco: supporta gli adapter HOST senza imporre FK o un model.
            $t->string('user_id', 191)->primary();
            $t->boolean('is_bootstrap')->default(false);
            $t->timestamp('disabled_at')->nullable();
            $t->string('bootstrap_kind', 16)->nullable();
            $t->timestamp('created_at')->nullable();
            $t->timestamp('login_at')->nullable();
            $t->string('login_mode', 16)->nullable();
            $t->timestamp('admin_seen_at')->nullable();
            $t->timestamp('developer_seen_at')->nullable();
            $t->timestamp('ldap_verified_at')->nullable();
            $t->string('ldap_mapping_hash', 64)->nullable();
        });
    }

    public function down(): void
    {
        DB::connection(config('myvue-framework.groups.connection'))->getSchemaBuilder()->dropIfExists(config('myvue-framework.administration.accounts_table', 'myvue_account_lifecycle'));
    }
};
