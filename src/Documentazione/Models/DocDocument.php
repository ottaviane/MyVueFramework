<?php
/**
 * File: src/Documentazione/Models/DocDocument.php
 * Versione componente: 0.1.0
 * Aggiornamento: 2026-12-02
 * Ambito: OPTIONAL Documentazione; destinazione framework 1.2.0 in sviluppo.
 * Provenienza: Legacy/be/app/Models/DocDocument.php
 * Scopo: Model storico DocDocument, relazioni, audit e soft delete preservati.
 * Dipendenze: Eloquent; tabelle doc_* dell’host; audit attivato separatamente.
 * Configurazione e contratti: config/myvue-framework.php e MIGRATION.md.
 * Nessun collaudo funzionale eseguito.
 */

namespace MyVueFramework\Documentazione\Models;

use MyVueFramework\Audit\TracksUsers;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class DocDocument extends Model
{
    use HasFactory;
    use SoftDeletes;
    use TracksUsers;

    protected $table = 'doc_documents';

    protected $fillable = [
        'doc_sezione_id',
        'titolo',
        'descrizione',
        'path',
        'original_name',
        'mime_type',
        'size',
        'ordine',
        'enabled',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'size' => 'integer',
    ];

    public function sezione()
    {
        return $this->belongsTo(
            DocSezione::class,
            'doc_sezione_id'
        );
    }
}
