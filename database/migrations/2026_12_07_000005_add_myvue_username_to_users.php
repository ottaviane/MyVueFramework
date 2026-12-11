<?php
/** File: database/migrations/2026_12_07_000005_add_myvue_username_to_users.php — 0.1.0 — 2026-12-07.
 * Opt-in HOST separato, pubblicazione myvue-users-username-migration; mai incluso nelle migration automatiche EXISTING/LEGACY.
 * Aggiunge username nullable univoco senza backfill, account, password o privilegi automatici.
 */
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use MyVueFramework\Auth\LoginIdentifiers;
use MyVueFramework\Groups\EloquentGroupUsers;

return new class extends Migration {
    public function up(): void
    {
        if(!config('myvue-framework.users.username_migration',false))throw new RuntimeException('Autorizzare users.username_migration nel solo HOST interessato prima della migration.');
        $class=EloquentGroupUsers::modelClass();$model=new $class;$schema=$model->getConnection()->getSchemaBuilder();
        $field=app(LoginIdentifiers::class)->column('username');$table=$model->getTable();
        if($schema->hasColumn($table,$field))throw new RuntimeException('Colonna HOST già presente: verificare struttura e indice univoco manualmente; nessuna modifica automatica.');
        $schema->table($table, function(Blueprint $table)use($field){$table->string($field,191)->nullable();$table->unique($field,'myvue_login_username_unique');});
    }
    public function down(): void
    {
        throw new RuntimeException('Ripristino username da pianificare esplicitamente: nessuna eliminazione automatica di identificativi HOST.');
    }
};
