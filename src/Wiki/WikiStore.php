<?php
/** File: src/Wiki/WikiStore.php — Versione componente: 0.2.0 — 2026-12-07.
 * Query native e barriera opera CAS; nessun accesso DB quando il modulo è spento.
 * Nessun IO Storage dentro le transazioni. API: WIKI_API.md.
 */
namespace MyVueFramework\Wiki;

use Illuminate\Support\Facades\DB;

final class WikiStore
{
    private ?string $readyConnection = null;
    public const TABLES=['books','nodes','joins','assets','revisions','publications','permissions','drafts','references','operations'];
    public function db() { return DB::connection(config('myvue-framework.wiki.connection')); }
    public function table(string $name)
    {
        if (!in_array($name,self::TABLES,true)) throw new WikiException('tabella-non-consentita');
        return $this->db()->table('myvue_wiki_'.$name);
    }
    public function ready(): bool
    {
        return config('myvue-framework.wiki.enabled',false) && $this->schemaReady();
    }
    public function schemaReady(): bool
    {
        try {
            foreach(self::TABLES as $t) if (!$this->db()->getSchemaBuilder()->hasTable('myvue_wiki_'.$t)) return false;
            if ($this->db()->getDriverName()==='sqlite' && !(int)$this->db()->selectOne('PRAGMA foreign_keys')->foreign_keys) return false;
            return true;
        } catch (\Throwable) { return false; }
    }
    public function requireReady(): void
    {
        if (!config('myvue-framework.wiki.enabled',false)) throw new WikiException('schema-o-modulo-non-pronto',503);
        try { $connection=$this->db()->getName(); }
        catch (\Throwable) { throw new WikiException('schema-o-modulo-non-pronto',503); }
        // Servizio scoped: memorizzare solo un esito positivo nella richiesta corrente.
        // ready() resta una lettura fresca per la diagnostica; nessun esito negativo obsoleto.
        if ($this->readyConnection===$connection) return;
        if (!$this->ready()) throw new WikiException('schema-o-modulo-non-pronto',503);
        $this->readyConnection=$connection;
    }
    public function book(string $uuid): object
    {
        $this->requireReady();
        return $this->table('books')->where('uuid',$uuid)->whereNull('deleted_at')->first() ?? throw new WikiException('risorsa-non-disponibile',404);
    }
    public function mutate(string $uuid,?int $expected,callable $change): mixed
    {
        $this->requireReady();
        return $this->db()->transaction(function()use($uuid,$expected,$change){
            // UPDATE è una vera barriera anche su SQLite; niente letture obsolete prima del lock.
            $query=$this->table('books')->where('uuid',$uuid)->whereNull('deleted_at');
            if ($expected!==null) $query->where('lock_version',$expected);
            $n=$query->update([
                'lock_version'=>$this->db()->raw('lock_version + 1'),
                'mutation_sequence'=>$this->db()->raw('mutation_sequence + 1'), 'updated_at'=>now('UTC'),
            ]);
            if ($n!==1) throw new WikiException('conflitto-rileggere-il-documento',409);
            return $change($this->book($uuid));
        },1);
    }
}
