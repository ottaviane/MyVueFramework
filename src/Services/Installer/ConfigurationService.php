<?php
/**
 * File: src/Services/Installer/ConfigurationService.php
 * Versione componente: 0.2.0
 * Aggiornamento: 2026-12-06
 * Scopo: Gestione additiva dei default e dei flag moduli, senza riscrivere il PHP personalizzato dell’host.
 * API e limiti documentati in INSTALLATION.md.
 * Destinazione framework: 1.2.0 in sviluppo; collaudo manuale da eseguire.
 */

namespace MyVueFramework\Services\Installer;

class ConfigurationService
{
    public function defaults(): array { $defaults=require dirname(__DIR__,3).'/config/myvue-framework.php'; $profile=config('myvue-administration.framework',[]); return is_array($profile)?array_replace_recursive($defaults,$profile):$defaults; }

    /** Aggiunge soltanto chiavi mancanti; liste e valori HOST sono preservati integralmente. */
    public static function fillMissing(array $current, array $defaults): array
    {
        foreach ($defaults as $key => $value) {
            if (!array_key_exists($key, $current)) $current[$key] = $value;
            elseif (is_array($value) && is_array($current[$key]) && !array_is_list($value) && ($current[$key] === [] || !array_is_list($current[$key]))) {
                $current[$key] = self::fillMissing($current[$key], $value);
            }
        }
        return $current;
    }

    public function missing(array $current, ?array $defaults = null): array
    {
        $result = [];
        foreach ($defaults ?? $this->defaults() as $key => $value) {
            if (!array_key_exists($key, $current)) $result[$key] = $value;
            elseif (is_array($value) && is_array($current[$key]) && !array_is_list($value) && ($current[$key] === [] || !array_is_list($current[$key]))) {
                $child = $this->missing($current[$key], $value);
                if ($child) $result[$key] = $child;
            }
        }
        return $result;
    }

    public function applyModuleFlags(array $flags, DependencyCatalog $catalog): void
    {
        foreach ($catalog->modules() as $module) {
            $key = $module['config'];
            if ($key && $module['available'] && array_key_exists($key, $flags) && is_bool($flags[$key])) {
                config(['myvue-framework.'.$key => $flags[$key]]);
            }
        }
    }
}
