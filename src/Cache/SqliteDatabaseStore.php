<?php
/** File: src/Cache/SqliteDatabaseStore.php — 0.1.0 — 2026-12-07.
 * Estensione opt-in del DatabaseStore Laravel: contatori atomici SQLite con prima istruzione di scrittura.
 * Evita l’upgrade concorrente SHARED→RESERVED dei contatori throttle su PHP 8.3;
 * stessi dati/prefix/TTL/lock nativi, nessun timeout aumentato, retry o nuovo storage.
 */
namespace MyVueFramework\Cache;
use Closure;
use Illuminate\Cache\DatabaseStore;
final class SqliteDatabaseStore extends DatabaseStore
{
    protected function incrementOrDecrement($key,$value,Closure $callback)
    {
        if($this->connection->getDriverName()!=='sqlite')return parent::incrementOrDecrement($key,$value,$callback);
        return $this->connection->transaction(function()use($key,$value,$callback){
            // Come per il CAS MyGroups: il lock viene acquisito prima della lettura.
            $this->table()->where('key',$this->prefix.$key)->update(['value'=>$this->connection->raw('value')]);
            return parent::incrementOrDecrement($key,$value,$callback);
        },1);
    }
}
