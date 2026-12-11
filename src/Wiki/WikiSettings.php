<?php
/** File: src/Wiki/WikiSettings.php — Versione componente: 0.1.0 — 2026-12-07.
 * Solo lettura dal motore MyConfig; catalogo Wiki registrato esclusivamente in opt-in.
 * Il frontend riceve i valori effettivi nel DTO, senza secondo resolver/persistenza.
 */
namespace MyVueFramework\Wiki;
use MyVueFramework\Config\MyConfigService;
final class WikiSettings
{
    public function get(string $key): int { return (int)app(MyConfigService::class)->get('wiki.'.$key); }
    public function bytes(string $kind): int { return $this->get('max_'.$kind.($kind==='document'?'_kib':'_mib'))*($kind==='document'?1024:1048576); }
    public function public(): array {return ['autosave_delay_ms'=>$this->get('autosave_delay_ms'),'max_document_kib'=>$this->get('max_document_kib'),'max_asset_mib'=>$this->get('max_asset_mib'),'max_archive_mib'=>$this->get('max_archive_mib')];}
}
