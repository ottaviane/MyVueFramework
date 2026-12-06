<?php
/**
 * File: src/Documentazione/Models/DocCapitolo.php
 * Versione componente: 0.1.0
 * Aggiornamento: 2026-12-02
 * Ambito: OPTIONAL Documentazione; destinazione framework 1.2.0 in sviluppo.
 * Provenienza: Legacy/be/app/Models/DocCapitolo.php
 * Scopo: Model storico DocCapitolo, relazioni, audit e soft delete preservati.
 * Dipendenze: Eloquent; tabelle doc_* dell’host; audit attivato separatamente.
 * Configurazione e contratti: config/myvue-framework.php e MIGRATION.md.
 * Nessun collaudo funzionale eseguito.
 */

namespace MyVueFramework\Documentazione\Models;

use MyVueFramework\Audit\TracksUsers;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class DocCapitolo extends Model
{
    use HasFactory;
    use SoftDeletes;

    use TracksUsers;

    protected $table = 'doc_capitoli';

    protected $fillable = [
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

    public function sezioni()
    {
        return $this->hasMany(
            DocSezione::class,
            'doc_capitolo_id'
        )->orderBy('ordine');
    }
}
