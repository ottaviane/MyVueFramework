<?php

/** File: database/migrations/2026_12_06_000004_add_myvue_auth_origin.php — Versione componente: 0.1.0 — 2026-12-06.
 * Identità LOCAL/LDAP separate, autorizzazioni MyGroups e nessun fallback. API: AUTH_MAIL_API.md.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $db = DB::connection(config('myvue-framework.groups.connection'));
        $name = config('myvue-framework.administration.accounts_table', 'myvue_account_lifecycle');
        if (! preg_match('/\A[a-z][a-z0-9_]{0,62}\z/D', $name) || ! $db->getSchemaBuilder()->hasTable($name)) {
            throw new LogicException('Predisporre prima lo schema ciclo account.');
        }
        if ($db->getSchemaBuilder()->hasColumn($name, 'auth_origin')) {
            throw new LogicException('Colonna origine preesistente: adozione HOST esplicita necessaria.');
        }
        $db->getSchemaBuilder()->table($name, fn (Blueprint $t) => $t->enum('auth_origin', ['LOCAL', 'LDAP'])->nullable());
        // Solo una provenienza già certa: account creati esplicitamente dal bootstrap precedente.
        $db->table($name)->where('is_bootstrap', true)->update(['auth_origin' => 'LOCAL']);
    }

    public function down(): void
    {
        DB::connection(config('myvue-framework.groups.connection'))->getSchemaBuilder()->table(config('myvue-framework.administration.accounts_table', 'myvue_account_lifecycle'), fn (Blueprint $t) => $t->dropColumn('auth_origin'));
    }
};
