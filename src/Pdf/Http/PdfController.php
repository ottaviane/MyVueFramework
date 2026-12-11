<?php
/** File: src/Pdf/Http/PdfController.php — 0.1.1 — 2026-12-08.
 * Nessuna API pubblica di HTML o percorsi; renderer invocato solo dal consumer MyWiki.
 * Callback HOST del configuratore possono usare il servizio PHP con le proprie Policy.
 */
namespace MyVueFramework\Pdf\Http;
use Illuminate\Http\Request;
use MyVueFramework\Pdf\{PdfService,PdfProfiles,PdfException};
use MyVueFramework\Wiki\{WikiPdfExport,WikiException};
final class PdfController
{
    private function call(Request $r,callable $work)
    {
        if(!config('myvue-framework.pdf_render.enabled'))abort(503);if(!$r->user())abort(403);
        try{$result=$work();return $result instanceof \Symfony\Component\HttpFoundation\Response?$result:response()->json($result)->header('Cache-Control','private, no-store');}
        catch(PdfException $e){return response()->json(['reason'=>$e->reason,'message'=>$e->getMessage()],$e->status)->header('Cache-Control','private, no-store');}
        catch(WikiException $e){return response()->json(['reason'=>$e->reason,'message'=>'Esportazione MyWiki: '.str_replace('-',' ',$e->reason)],$e->getStatusCode())->header('Cache-Control','private, no-store');}
        catch(\Throwable $e){$id=(string)\Illuminate\Support\Str::uuid();logger()->error('PDF operation failed',['correlation_id'=>$id,'exception_class'=>get_class($e),'exception_source'=>basename($e->getFile()),'exception_line'=>$e->getLine()]);return response()->json(['reason'=>'operation-failed','message'=>'Operazione PDF non completata. Riferimento: '.$id],500)->header('Cache-Control','private, no-store');}
    }
    public function catalog(Request $r,PdfService $pdf,PdfProfiles $profiles)
    {return $this->call($r,fn()=>['schema'=>$pdf->catalog(),'default_profile'=>config('myvue-pdf.default_profile','technical'),'default_overrides'=>config('myvue-pdf.default_overrides',[]),'profiles'=>$profiles->listing($r->user()),'profile_storage'=>$profiles->ready(),'guide_enabled'=>(bool)config('myvue-pdf.guide_export'),'queue_configured'=>(bool)config('myvue-pdf.queue.enabled'),'logos'=>array_map(fn($id,$v)=>['id'=>$id,'label'=>$v['label']??$id],array_keys(config('myvue-pdf.logos',[])),array_values(config('myvue-pdf.logos',[])))]);}
    public function readGrants(Request $r,string $id,PdfProfiles $profiles){return $this->call($r,fn()=>$profiles->readGrants($r->user(),$id));}
    public function recipients(Request $r,PdfProfiles $profiles){return $this->call($r,fn()=>$profiles->recipients($r->user(),(string)$r->query('q','')));}
    public function plan(Request $r,WikiPdfExport $export)
    {
        $v=$r->validate(['book'=>'required|string|max:64','selection'=>'required|array','source'=>'sometimes|array','editorial'=>'required|array']);
        if($v['book']!=='guide'&&!\Illuminate\Support\Str::isUuid($v['book']))abort(422);
        return $this->call($r,fn()=>$export->plan($r->user(),$v['book'],$v['selection'],$v['source']??[],$v['editorial']));
    }
    public function status(Request $r,string $id,WikiPdfExport $export){return $this->call($r,fn()=>$export->status($r->user(),$id));}
    public function generate(Request $r,string $id,WikiPdfExport $export){return $this->call($r,fn()=>$export->generate($r->user(),$id));}
    public function document(Request $r,string $id,WikiPdfExport $export){return $this->call($r,fn()=>$export->download($r->user(),$id,$r->boolean('download'),$r->boolean('annex')));}
    public function save(Request $r,PdfProfiles $profiles,?string $id=null)
    {$v=$r->validate(['profile'=>'required|array','version'=>'nullable|integer|min:1']);return $this->call($r,fn()=>$profiles->save($r->user(),$v['profile'],$id,$v['version']??null));}
    public function duplicate(Request $r,string $id,PdfProfiles $profiles){$v=$r->validate(['name'=>'required|string|max:160']);return $this->call($r,fn()=>$profiles->duplicate($r->user(),$id,$v['name']));}
    public function remove(Request $r,string $id,PdfProfiles $profiles){$v=$r->validate(['version'=>'required|integer|min:1']);return $this->call($r,function()use($r,$id,$profiles,$v){$profiles->remove($r->user(),$id,$v['version']);return ['removed'=>true];});}
    public function grants(Request $r,string $id,PdfProfiles $profiles){$v=$r->validate(['grants'=>'present|array|max:200','version'=>'required|integer|min:1']);return $this->call($r,fn()=>$profiles->grants($r->user(),$id,$v['grants'],$v['version']));}
    public function export(Request $r,string $id,PdfProfiles $profiles){return $this->call($r,fn()=>$profiles->export($r->user(),$id));}
    public function import(Request $r,PdfProfiles $profiles){$v=$r->validate(['profile'=>'required|array']);return $this->call($r,fn()=>$profiles->import($r->user(),$v['profile']));}
}
