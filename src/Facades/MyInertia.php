<?php
/** File: src/Facades/MyInertia.php — 0.1.0 — 2026-12-07.
 * Facade Laravel opzionale del catalogo, stessa istanza singleton e nessun secondo motore.
 * Usare nel boot dei Service Provider HOST. API INERTIA_API.md.
 */
namespace MyVueFramework\Facades;
final class MyInertia extends \Illuminate\Support\Facades\Facade
{
    protected static function getFacadeAccessor(): string {return \MyVueFramework\Inertia\ContextRegistry::class;}
}
