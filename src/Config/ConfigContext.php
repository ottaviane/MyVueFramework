<?php
/**
 * File: src/Config/ConfigContext.php
 * Versione componente: 0.4.0 — Aggiornamento: 2026-12-07
 * Attore verificato dagli adapter, mai dal body; Gate HOST e console opt-in. Nessuna FK User.
 */
namespace MyVueFramework\Config;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class ConfigContext
{
    private static string $consoleChannel = 'cli';

    private function __construct(public readonly string $channel, public readonly ?string $actor, private readonly mixed $user) {}

    public static function http(Request $request): self
    {
        $user = $request->user();
        $id = $user?->getAuthIdentifier();
        if ($id !== null && ((!is_scalar($id) && !$id instanceof \Stringable) || mb_strlen((string) $id) > 255)) throw new ConfigException('invalid-actor', 403);
        return new self('http', $id === null ? null : (string) $id, $user);
    }

    public static function console(?string $channel = null): self
    {
        $channel ??= self::$consoleChannel;
        if (!app()->runningInConsole() || !in_array($channel, ['cli', 'installer'], true)) throw new ConfigException('forbidden', 403);
        return new self($channel, 'system:'.$channel, null);
    }

    public static function duringInstaller(callable $operation): mixed
    {
        if (!app()->runningInConsole()) throw new ConfigException('forbidden', 403);
        $previous = self::$consoleChannel; self::$consoleChannel = 'installer';
        try { return $operation(); } finally { self::$consoleChannel = $previous; }
    }

    public function principal(): ?\Illuminate\Contracts\Auth\Authenticatable { return $this->user; }
    public function authorizeChanges(array $changes): void
    {
        if(!config('myvue-framework.groups.enabled')){ $this->authorize('manage'); return; }
        if ($this->channel === 'http' && config('myvue-framework.administration.enabled')) {
            $this->authorize('manage');
            $privileges = app(\MyVueFramework\Administration\AdministrativePrivileges::class);
            foreach ($changes as $change) {
                $definition = app(ConfigCatalog::class)->get($change['key'] ?? '');
                if (!$privileges->configAllowed($this->user, $definition)) throw new ConfigException('forbidden', 403, [$definition['key']]);
            }
            return;
        }
        $onlyGroups = $changes && !array_filter($changes, fn($c)=>!in_array($c['key']??null,\MyVueFramework\Groups\GroupsService::developerKeys(),true));
        if ($this->channel==='http' && $onlyGroups) {
            app(\MyVueFramework\Groups\GroupsService::class)->authorize($this->user,'developer');
            return;
        }
        $this->authorize('manage');
    }

    public function authorize(string $action): void
    {
        if ($this->channel !== 'http') {
            if (config('myvue-framework.config.console_writes', false) === true) return;
        } else {
            if(config('myvue-framework.administration.enabled')) {
                $ability=config('myvue-framework.config.abilities.'.$action);
                if (is_string($ability) && $ability!=='' && Gate::has($ability) && !Gate::forUser($this->user)->allows($ability)) throw new ConfigException('forbidden',403);
                $groups=app(\MyVueFramework\Groups\GroupsService::class);
                if($groups->isDeveloper($this->user)) return;
                $privileges=app(\MyVueFramework\Administration\AdministrativePrivileges::class);
                foreach(app(ConfigCatalog::class)->all() as $definition) if($privileges->configAllowed($this->user,$definition)) return;
                throw new ConfigException('forbidden',403);
            }
            $ability = config('myvue-framework.config.abilities.'.$action);
            if ($this->user && is_string($ability) && $ability !== '' && Gate::forUser($this->user)->allows($ability)) return;
        }
        throw new ConfigException('forbidden', 403);
    }
}
