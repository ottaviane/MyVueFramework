<?php
/** File: src/Groups/GroupHttpErrors.php — 0.1.2 — 2026-12-07.
 * Errori storage senza query/credenziali nel JSON; dettagli tecnici sanitizzati nei log HOST.
 */
namespace MyVueFramework\Groups;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
final class GroupHttpErrors
{
    public static function render(QueryException $error,Request $request)
    {
        $busy=in_array($error->errorInfo[1]??null,[5,6],true);
        self::report($error,$request);
        return response()->json(['errorFormat'=>'myvue.application','resolution'=>'Attendi qualche istante, poi aggiorna la vista per verificare l’esito prima di riprovare.','reason'=>$busy?'storage-busy':'storage-conflict','message'=>$busy?'Il database è momentaneamente occupato.':'Il servizio non ha potuto confermare l’esito della richiesta.'], $busy?503:409)->header('Cache-Control','no-store, private');
    }

    public static function report(QueryException $error,Request $request): void
    {
        Log::error('MyGroups: operazione database non completata.', ['route'=>$request->route()?->getName(),'sql_state'=>$error->errorInfo[0]??null,'driver_code'=>$error->errorInfo[1]??null,
            'trace'=>array_map(fn($frame)=>array_intersect_key($frame,array_flip(['file','line','class','function'])),array_slice($error->getTrace(),0,14))]);
    }
}
