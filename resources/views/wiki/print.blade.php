{{-- File: resources/views/wiki/print.blade.php — 0.1.0 — 2026-12-07.
Pipeline editoriale nativa; HTML soltanto dal renderer whitelisted autorizzato. --}}
<!doctype html><html lang="it"><head><meta charset="utf-8"><title>{{ $title }}</title>
<style>
@page {size:{{ in_array($profile['paper']??'A4',['A4','A5','Letter'],true)?$profile['paper']??'A4':'A4' }};margin:{{ max(5,min(50,(int)($profile['margin_mm']??20))) }}mm;}
body{font:12pt/1.6 Georgia,serif;color:#111;background:#fff;max-width:180mm;margin:20mm auto;}h1,h2,h3{font-family:system-ui,sans-serif;break-after:avoid;}table{border-collapse:collapse;width:100%;}td,th{border:1px solid #777;padding:.4em;}thead{display:table-header-group;}img{max-width:100%;height:auto;}figure{break-inside:avoid;}pre{white-space:pre-wrap;overflow-wrap:anywhere;border:1px solid #999;padding:1em;font-size:10pt;}.wiki-page-break{break-before:page;}section{margin-block:2em;}@media print{body{margin:0;max-width:none;}nav{display:none;}}a{color:inherit;}
</style></head><body><header><h1>{{ $title }}</h1><p>Edizione di lettura · stampa browser</p></header><nav><p>Usa la funzione Stampa del browser per stampare o salvare in PDF. Questa anteprima non equivale a un impaginatore PDF professionale.</p></nav>@foreach($items as $item)<section><h2>{{ $item['title'] }}</h2>{!! $item['html'] !!}</section>@endforeach</body></html>
