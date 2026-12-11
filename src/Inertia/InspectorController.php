<?php
/** File: src/Inertia/InspectorController.php — 0.1.0 — 2026-12-07. Adapter HTTP, dati minimizzati e no-store. */
namespace MyVueFramework\Inertia;
use Illuminate\Http\Request;
final class InspectorController
{
    public function handle(Request $request,Inspector $inspector){$result=$request->isMethod('post')?$inspector->measure($request,$request->validate(['enabled'=>'required|boolean'])['enabled']):$inspector->inspect($request);return response()->json($result)->header('Cache-Control','no-store, private');}
}
