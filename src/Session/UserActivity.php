<?php
/**
 * File: src/Session/UserActivity.php
 * Versione componente: 0.1.0
 * Aggiornamento: 2026-12-02
 * Ambito: CORE Session; destinazione framework 1.2.0 in sviluppo.
 * Provenienza: Legacy/be/app/Services/UserActivity.php
 * Scopo: Lettura della scadenza dalla sessione database HOST, senza rinnovare last_activity.
 * Payload storico invariato; cookie decrittato, connessione/tabella dall’host; guest segnato scaduto. API current(Request): array.
 * Configurazione e contratti: config/myvue-framework.php e MIGRATION.md.
 * Nessun collaudo funzionale eseguito.
 */

namespace MyVueFramework\Session;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class UserActivity implements \MyVueFramework\Contracts\SessionStatus
{
    public function current(Request $request): array
    {
        if (!config('myvue-framework.session.enabled', false)) {
            throw new \LogicException('Il servizio sessione del framework è disattivato.');
        }
        if (config('session.driver') !== 'database') {
            throw new \LogicException('UserActivity richiede il driver database; per altri sistemi sostituire SessionStatus.');
        }
        $cookieName = config('session.cookie');
        if (!is_string($cookieName) || $cookieName === '') {
            throw new \LogicException('Configurare il cookie della sessione nell’host.');
        }

        $sessionId = $request->cookie($cookieName);

        $lifetimeSeconds = config('session.lifetime') * 60;

        if (!$sessionId) {
            return $this->expired(null, $lifetimeSeconds);
        }

        $session = DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))
            ->where('id', $sessionId)
            ->first();

        if (!$session) {
            return $this->expired($sessionId, $lifetimeSeconds);
        }

        $now = time();

        $elapsedSeconds = $now - (int) $session->last_activity;

        $remainingSeconds = max(
            $lifetimeSeconds - $elapsedSeconds,
            0
        );

        // Una riga anonima non rappresenta una sessione autenticata.
        if ($session->user_id === null) {
            return $this->expired($sessionId, $lifetimeSeconds);
        }

        return [
            'session_id' => $sessionId,
            'user_id' => $session->user_id,
            'last_activity' => (int) $session->last_activity,
            'last_activity_human' => Carbon::createFromTimestamp($session->last_activity)
                ->format('Y-m-d H:i:s'),
            'lifetime_seconds' => $lifetimeSeconds,
            'elapsed_seconds' => $elapsedSeconds,
            'remaining_seconds' => $remainingSeconds,
            'expired' => $remainingSeconds <= 0,
        ];
    }

    private function expired(?string $sessionId, int $lifetimeSeconds): array
    {
        return [
            'session_id' => $sessionId,
            'user_id' => null,
            'last_activity' => null,
            'last_activity_human' => null,
            'lifetime_seconds' => $lifetimeSeconds,
            'elapsed_seconds' => null,
            'remaining_seconds' => 0,
            'expired' => true,
        ];
    }
}