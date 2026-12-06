<?php
/**
 * File: src/Config/ConfigContext.php
 * Versione componente: 0.1.0 — Aggiornamento: 2026-12-04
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

    public function authorize(string $action): void
    {
        if ($this->channel !== 'http') {
            if (config('myvue-framework.config.console_writes', false) === true) return;
        } else {
            $ability = config('myvue-framework.config.abilities.'.$action);
            if ($this->user && is_string($ability) && $ability !== '' && Gate::forUser($this->user)->allows($ability)) return;
        }
        throw new ConfigException('forbidden', 403);
    }
}
