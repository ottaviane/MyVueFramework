<?php
/** File: src/Wiki/Jobs/WikiPdfJob.php — 0.1.0 — 2026-12-08. Job nativo, ID senza credenziali/Policy. */
namespace MyVueFramework\Wiki\Jobs;
use Illuminate\Contracts\Queue\ShouldQueue;
final class WikiPdfJob implements ShouldQueue
{
    public int $tries=1;
    public int $timeout=120;
    public function __construct(public string $plan,public bool $guide,public array $actor,public ?string $provider){}
    public function failed(?\Throwable $e): void {app(\MyVueFramework\Wiki\WikiPdfExport::class)->failQueued($this->plan,$this->actor);}
    public function handle(\MyVueFramework\Wiki\WikiPdfExport $export): void {$export->executeQueued($this->plan,$this->guide,$this->actor,$this->provider);}
}
