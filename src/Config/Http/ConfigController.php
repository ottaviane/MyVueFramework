<?php
/**
 * File: src/Config/Http/ConfigController.php
 * Versione componente: 0.1.0 — Aggiornamento: 2026-12-04
 * Adapter HTTP: proiezione pubblica stateless, admin con Gate distinti e nessun dato infrastrutturale.
 * Validazione, CAS/import/reset sempre nel servizio comune. Nessun retry automatico dei PATCH.
 */
namespace MyVueFramework\Config\Http;

use Illuminate\Http\Request;
use MyVueFramework\Config\{MyConfigService, ConfigContext, ConfigException};

final class ConfigController
{
    public function publicSnapshot(MyConfigService $service)
    {
        $snapshot = $service->publicSnapshot();
        return response()->json($snapshot)->header('Cache-Control', 'no-store')->header('ETag', '"'.hash('sha256', json_encode($snapshot, JSON_THROW_ON_ERROR)).'"');
    }

    public function handle(Request $request, MyConfigService $service, string $action = 'view')
    {
        try {
            $context = ConfigContext::http($request);
            $context->authorize(match ($action) { 'view' => 'view', 'export' => 'export', 'import', 'import-preview' => 'import', default => 'manage' });
            if (in_array($action, ['import', 'import-preview'], true)) $context->authorize('manage');
            if (strlen($request->getContent()) > config('myvue-framework.config.max_import_bytes', 1048576)) throw new ConfigException('payload-too-large', 413);
            if ($action === 'view') return response()->json($service->administrativeSnapshot($context))->header('Cache-Control', 'no-store');
            if ($action === 'export') return response()->json($service->export($context))->header('Cache-Control', 'no-store')
                ->header('Content-Disposition', 'attachment; filename="myvue-config.json"');
            $revision = $request->header('If-Match') ?? $request->input('revision');
            if (!is_string($revision) || $revision === '') throw new ConfigException('revision-required', 428);
            $revision = trim($revision, '"');
            if ($action === 'reset') {
                $keys = $request->input('keys');
                if (!is_array($keys) || !array_is_list($keys) || array_filter($keys, fn ($key) => !is_string($key))) throw new ConfigException('invalid-batch');
                $result = $service->reset($keys, $revision, $context);
            } elseif (in_array($action, ['import', 'import-preview'], true)) {
                $document = $request->input('document');
                if (!is_array($document)) throw new ConfigException('invalid-import');
                $result = $service->import($document, $revision, $context, $action === 'import-preview');
            } else {
                $changes = $request->input('changes');
                if (!is_array($changes) || !array_is_list($changes)) throw new ConfigException('invalid-batch');
                $result = $action === 'preview' ? $service->preview($changes, $revision, $context) : $service->apply($changes, $revision, $context);
            }
            return response()->json($result)->header('Cache-Control', 'no-store');
        } catch (ConfigException $error) {
            return response()->json(['code' => $error->reason, 'keys' => $error->keys], $error->httpStatus)->header('Cache-Control', 'no-store');
        }
    }
}
