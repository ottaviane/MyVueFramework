<?php

/** File: src/Groups/Group.php — Versione componente: 0.1.0 — 2026-12-06.
 * Modello nativo di lettura.
 * API e limiti: GROUPS_API.md; modulo opt-in, nessuna migrazione automatica.
 */

namespace MyVueFramework\Groups;

use Illuminate\Database\Eloquent\Model;

/** Modello di lettura: scrivere attraverso GroupsService per lock, invarianti e audit. */
final class Group extends Model
{
    protected $guarded = ['*'];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->setTable(config('myvue-framework.groups.tables.groups', 'myvue_groups'));
        $this->setConnection(config('myvue-framework.groups.connection'));
    }

    protected function casts(): array
    {
        return ['is_system' => 'boolean', 'position' => 'integer'];
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position')->orderBy('id');
    }

    public function getPathAttribute(): string
    {
        return app(GroupsService::class)->path($this->uuid);
    }

    protected static function booted(): void
    {
        foreach (['creating', 'updating', 'deleting'] as $event) {
            self::$event(fn () => throw new GroupsException('usare-il-servizio-mygroups', 403));
        }
    }
}
