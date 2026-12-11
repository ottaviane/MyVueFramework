<?php
/** File: src/Pdf/PdfCommand.php — 0.1.0 — 2026-12-08. CLI opt-in, nessuna installazione implicita. */
namespace MyVueFramework\Pdf;
use Illuminate\Console\Command;
final class PdfCommand extends Command
{
    protected $signature='myvue:pdf {operation=check : check, cleanup, guide o runtime-plan} {--render : Self-check con PDF sintetico e cleanup} {--profile=technical : Profilo originale per guide} {--output= : Nuovo file PDF destinazione per guide} {--path= : Percorso assoluto di un NUOVO venv da predisporre manualmente}';
    protected $description='Stato infrastruttura PDF, self-check esplicito, cleanup derivati e istruzioni runtime';
    public function handle(PdfService $pdf): int
    {
        try{
            if($this->argument('operation')==='guide'){$target=$this->option('output');if(!is_string($target)||!str_starts_with($target,'/')||file_exists($target)||!is_dir(dirname($target)))throw new PdfException('new-absolute-output-path-required');$a=app(\MyVueFramework\Wiki\WikiPdfExport::class)->renderGuide([],['profile'=>$this->option('profile')]);$response=$pdf->response($a['id']);$input=fopen($response->getFile()->getPathname(),'rb');$out=fopen($target,'xb');if(!$out){fclose($input);throw new PdfException('output-unavailable');}try{stream_copy_to_stream($input,$out);chmod($target,0600);}finally{fclose($input);fclose($out);}if(!hash_equals($a['sha256'],hash_file('sha256',$target))){unlink($target);throw new PdfException('artifact-invalid');}$pdf->release($a);$this->info('Guida PDF: '.$target.' · SHA256 '.$a['sha256']);return 0;}
            if($this->argument('operation')==='cleanup'){$this->info('Artefatti scaduti rimossi: '.$pdf->cleanup().'; piani MyWiki: '.app(\MyVueFramework\Wiki\WikiPdfExport::class)->cleanup());return 0;}
            if($this->argument('operation')==='runtime-plan'){
                $path=$this->option('path');if(!is_string($path)||!str_starts_with($path,'/')||file_exists($path))throw new PdfException('new-absolute-runtime-path-required');
                $lock=dirname(__DIR__,2).'/resources/pdf/runtime/requirements.lock';
                $this->line("clear\npython3 -m venv ".escapeshellarg($path)."\n".escapeshellarg($path.'/bin/python').' -m pip install --require-hashes -r '.escapeshellarg($lock));
                $this->warn('Solo piano: eseguire con consenso, verificare prerequisiti nativi e predisporre permessi readonly/pool condiviso. Nessun comando di sistema eseguito.');return 0;
            }
            if($this->argument('operation')!=='check')throw new PdfException('operation-invalid');
            $r=$pdf->inspect((bool)$this->option('render'));$this->line(json_encode($r,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));return $r['ready']?0:1;
        }catch(\Throwable $e){$this->error($e instanceof PdfException?$e->getMessage():'Diagnostica PDF non completata.');return 1;}
    }
}
