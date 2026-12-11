<?php
/** File: src/Wiki/Models/WikiModel.php — Versione componente: 0.1.0 — 2026-12-07.
 * Modelli Eloquent di lettura. Scritture soltanto attraverso i servizi con Policy/CAS.
 * Nessun modello User imposto; WIKI_API.md.
 */
namespace MyVueFramework\Wiki\Models;

abstract class WikiModel extends \Illuminate\Database\Eloquent\Model
{
    protected $primaryKey='uuid';
    public $incrementing=false;
    protected $keyType='string';
    public $timestamps=false;
    protected $guarded=['*'];
    public function __construct(array $attributes=[])
    {
        parent::__construct($attributes);
        $this->setConnection(config('myvue-framework.wiki.connection'));
    }
    protected static function booted(): void
    {
        foreach (['creating','updating','deleting','restoring'] as $event) static::registerModelEvent($event,fn()=>throw new \MyVueFramework\Wiki\WikiException('usare-il-servizio-mywiki',403));
    }
}
