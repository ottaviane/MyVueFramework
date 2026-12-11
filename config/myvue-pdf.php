<?php
/** File: config/myvue-pdf.php — 0.2.0 — 2026-12-08.
 * PDF opzionale; percorsi privati HOST, nessun download/worker/migration impliciti. PDF_API.md.
 */
return [
    'launcher'=>null, // Eseguibile root-managed del modello resources/pdf/deployment; nessuna installazione implicita.
    'runtime'=>null, 'bubblewrap'=>'/usr/bin/bwrap', 'shared'=>false,
    // Runtime readonly; il pool di lock è separato e predisposto dall'amministratore.
    'shared_pool'=>null, 'shared_slots'=>1,
    'root'=>null, 'timeout'=>45, 'cpu_seconds'=>40, 'address_space_mib'=>768,
    'concurrency'=>1, 'html_bytes'=>4194304, 'resource_bytes'=>33554432,
    'asset_bytes'=>10485760, 'image_pixels'=>16000000, 'pdf_bytes'=>33554432,
    'quota_bytes'=>268435456, 'ttl_seconds'=>1800,
    'sync_bytes'=>262144, 'sync_sections'=>30,
    'queue'=>['enabled'=>false,'connection'=>null,'name'=>'default'],
    'fonts'=>[], // ID => ['path'=>..., 'sha256'=>...]; almeno sans, sans-bold, serif, mono.
    'logos'=>[], // ID => ['label'=>..., 'path'=>..., 'sha256'=>...], risorse HOST autorizzate.
    'default_profile'=>'technical', 'default_overrides'=>[],
    'host_profiles'=>[], // ID => base_profile_id, label, revision e values; readonly.
    'views'=>[], // ID di vista registrato => nome Blade fidato.
    'profiles'=>['enabled'=>false,'connection'=>null,'identity'=>null,'groups'=>null,'authorize'=>null,'recipients'=>null],
    'routes'=>['enabled'=>true,'prefix'=>'myvue/pdf','middleware'=>['web','auth','throttle:30,1']],
    'guide_export'=>false,
];
