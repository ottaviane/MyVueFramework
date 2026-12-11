<?php

/** File: database/migrations/2026_12_06_000002_create_myvue_groups_tables.php — 0.1.0 — 2026-12-06.
 * Tre tabelle opt-in, FK HOST, radici univoche mediante scope generato, lock/revisione.
 * Collisioni rifiutate prima del DDL; nessun utente, privilegio o conversione HOST.
 * SQL supportato: SQLite >=3.31, MySQL/MariaDB e PostgreSQL con colonne generate.
 */
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use MyVueFramework\Groups\DatabaseGroupsStorage;
use MyVueFramework\Groups\EloquentGroupUsers;
use MyVueFramework\Groups\SystemGroups;

return new class extends Migration
{
    public function getConnection()
    {
        return config('myvue-framework.groups.connection');
    }

    public function up(): void
    {
        if (config('myvue-framework.groups.storage') !== DatabaseGroupsStorage::class) {
            throw new LogicException('Adapter gruppi HOST: schema da predisporre manualmente, nessuna conversione.');
        }
        $db = DB::connection($this->getConnection());
        $schema = $db->getSchemaBuilder();
        $tables = config('myvue-framework.groups.tables');
        if (! in_array($db->getDriverName(), ['sqlite', 'mysql', 'pgsql'], true)) {
            throw new LogicException('Verificare il driver SQL con un adapter HOST.');
        }
        foreach ($tables as $table) {
            if (! preg_match('/\A[a-z][a-z0-9_]{0,55}\z/D', $table) || $schema->hasTable($table)) {
                throw new LogicException('Collisione o nome tabella MyGroups non valido: nessuna tabella preesistente modificata.');
            }
        }
        if (count(array_unique($tables)) !== 3) {
            throw new LogicException('Le tabelle MyGroups devono essere distinte.');
        }
        $class = EloquentGroupUsers::modelClass();
        $user = new $class;
        if ($user->getConnection()->getName() !== $db->getName() || ! $schema->hasTable($user->getTable())) {
            throw new LogicException('Utenti e MyGroups devono usare la stessa connessione SQL.');
        }
        $keyType = config('myvue-framework.groups.users.key_type');
        if ($keyType === null && $user->getKeyType() !== 'int') {
            throw new LogicException('Chiave HOST non intera: dichiarare users.key_type (uuid, ulid, string) e key_length per string.');
        }
        if ($keyType !== null && ! in_array($keyType, ['uuid', 'ulid', 'string', 'unsignedInteger', 'unsignedBigInteger', 'integer', 'bigInteger'], true)) {
            throw new LogicException('Tipo chiave utenti HOST non supportato.');
        }
        $columns = $schema->getColumns($user->getTable());
        $keyColumn = null;
        foreach ($columns as $column) {
            if ($column['name'] === $user->getKeyName()) {
                $keyColumn = $column;
            }
        }
        if (! $keyColumn) {
            throw new LogicException('Chiave primaria utenti HOST non individuata.');
        }
        if ($keyType === null) {
            $type = strtolower($keyColumn['type_name']);
            $unsigned = str_contains(strtolower($keyColumn['type'] ?? ''), 'unsigned');
            $keyType = match ($type) {
                'bigint','int8' => $unsigned ? 'unsignedBigInteger' : 'bigInteger','int','int4','integer' => $unsigned ? 'unsignedInteger' : 'integer',default => throw new LogicException('Dichiarare users.key_type compatibile con la chiave SQL HOST.')
            };
        }
        if ($keyType === 'string' && ((int) config('myvue-framework.groups.users.key_length', 191) < 1 || (int) config('myvue-framework.groups.users.key_length', 191) > 255)) {
            throw new LogicException('Lunghezza chiave utenti non valida.');
        }
        $schema->create($tables['groups'], function (Blueprint $t) use ($tables) {
            $index='mvg_'.substr(hash('sha256',$tables['groups']),0,12);
            $t->bigIncrements('id');
            $t->uuid('uuid')->unique($index.'_uuid');
            $t->unsignedBigInteger('parent_id')->nullable();
            $t->unsignedBigInteger('parent_scope')->storedAs('COALESCE(parent_id, 0)');
            $t->string('name', 255);
            $t->string('slug', 64);
            $t->string('enum_key', 100)->unique($index.'_enum');
            $t->text('description')->nullable();
            $t->unsignedInteger('position')->default(0);
            $t->boolean('is_system')->default(false);
            $t->timestamps();
            $t->string('created_by', 255)->nullable();
            $t->string('updated_by', 255)->nullable();
            $t->unique(['parent_scope', 'slug'], $index.'_scope_slug');
            $t->index(['parent_id', 'position'],$index.'_parent_order');
            $t->foreign('parent_id',$index.'_parent_fk')->references('id')->on($tables['groups'])->restrictOnDelete();
        });
        $schema->create($tables['memberships'], function (Blueprint $t) use ($tables, $user, $keyType, $keyColumn) {
            $index='mvg_'.substr(hash('sha256',$tables['memberships']),0,12);
            $t->unsignedBigInteger('group_id');
            $userColumn = match ($keyType) {
                'uuid' => $t->uuid('user_id'),'ulid' => $t->ulid('user_id'),'string' => $t->string('user_id', (int) config('myvue-framework.groups.users.key_length', 191)),'unsignedInteger' => $t->unsignedInteger('user_id'),'integer' => $t->integer('user_id'),'bigInteger' => $t->bigInteger('user_id'),null,'unsignedBigInteger' => $t->unsignedBigInteger('user_id'),default => throw new LogicException('Tipo chiave utenti HOST non supportato.')
            };
            if (! empty($keyColumn['collation'])) {
                $userColumn->collation($keyColumn['collation']);
            }
            $t->timestamp('created_at');
            $t->string('created_by', 255)->nullable();
            $t->primary(['group_id', 'user_id'],$index.'_pk');
            $t->index('user_id',$index.'_user_index');
            $t->foreign('group_id',$index.'_group_fk')->references('id')->on($tables['groups'])->restrictOnDelete();
            $t->foreign('user_id',$index.'_user_fk')->references($user->getKeyName())->on($user->getTable())->restrictOnDelete();
        });
        $schema->create($tables['state'], function (Blueprint $t) {
            $t->unsignedTinyInteger('id')->primary();
            $t->unsignedBigInteger('revision')->default(0);
            $t->boolean('bootstrapped')->default(false);
        });
        $db->transaction(function () use ($db, $tables) {
            $db->table($tables['state'])->insert(['id' => 1, 'revision' => 0, 'bootstrapped' => false]);
            foreach (SystemGroups::definitions() as $g) {
                unset($g['parent_uuid']);
                $db->table($tables['groups'])->insert($g + ['parent_id' => null, 'created_at' => now(), 'updated_at' => now()]);
            }
        });
    }

    public function down(): void
    {
        $schema = DB::connection($this->getConnection())->getSchemaBuilder();
        $t = config('myvue-framework.groups.tables');
        foreach (['memberships', 'state', 'groups'] as $key) {
            $schema->dropIfExists($t[$key]);
        }
    }
};
