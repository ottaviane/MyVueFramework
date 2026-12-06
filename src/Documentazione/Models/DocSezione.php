<?php
/**
 * File: src/Documentazione/Models/DocSezione.php
 * Versione componente: 0.1.0
 * Aggiornamento: 2026-12-02
 * Ambito: OPTIONAL Documentazione; destinazione framework 1.2.0 in sviluppo.
 * Provenienza: Legacy/be/app/Models/DocSezione.php
 * Scopo: Model storico DocSezione, relazioni, audit e soft delete preservati.
 * Dipendenze: Eloquent; tabelle doc_* dell’host; audit attivato separatamente.
 * Configurazione e contratti: config/myvue-framework.php e MIGRATION.md.
 * Nessun collaudo funzionale eseguito.
 */

namespace MyVueFramework\Documentazione\Models;

use MyVueFramework\Audit\TracksUsers;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class DocSezione extends Model
{
    use HasFactory;
    use SoftDeletes;
    use TracksUsers;

    protected $table = 'doc_sezioni';

    protected $fillable = [
        'doc_capitolo_id',
        'titolo',
        'descrizione',
        'ordine',
        'enabled',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'enabled' => 'boolean',
    ];

    public function capitolo()
    {
        return $this->belongsTo(
            DocCapitolo::class,
            'doc_capitolo_id'
        );
    }

    public function documents()
    {
        return $this->hasMany(
            DocDocument::class,
            'doc_sezione_id'
        )->orderBy('ordine');
    }
}
