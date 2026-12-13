<?php

namespace App;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Session;

class SsoSession
{
    private const string CookieName = 'aws_sso_logout';

    private const int LifetimeMinutes = 1440;

    public function launch(Request $request): string
    {
        $sessionId = $request->session()->getId();
        $token = $request->session()->get('aws_sso_session');

        if (! is_string($token) || ! $this->refresh($token, $sessionId)) {
            $token = bin2hex(random_bytes(32));
            $this->store($this->cacheKey($token), $sessionId, now()->addMinutes(self::LifetimeMinutes)->getTimestamp());
        }

        $request->session()->put('aws_sso_session', $token);
        Cookie::queue(self::CookieName, $token, self::LifetimeMinutes);

        return $token;
    }

    public function isActive(string $token): bool
    {
        return $this->recordIsActive(Cache::get($this->cacheKey($token)));
    }

    public function refresh(string $token, ?string $launcherSessionId = null): bool
    {
        $key = $this->cacheKey($token);

        return Cache::lock($key.':lock', 10)->block(5, function () use ($key, $launcherSessionId): bool {
            $record = Cache::get($key);

            if (is_string($record) && $record === $launcherSessionId) {
                $this->store($key, $record, now()->addMinutes(self::LifetimeMinutes)->getTimestamp());

                return true;
            }

            $active = $this->recordIsActive($record);
            if ($active && is_array($record)) {
                $this->store($key, $launcherSessionId ?? $record['launcher_session'], $record['expires_at']);
            }

            return $active;
        });
    }

    public function revoke(Request $request): void
    {
        $tokens = array_unique(array_filter([
            $request->session()->get('aws_sso_session'),
            $request->cookie(self::CookieName),
        ], is_string(...)));

        foreach ($tokens as $token) {
            $key = $this->cacheKey($token);
            Cache::lock($key.':lock', 10)->block(5, function () use ($key): void {
                abort_if(! Cache::forget($key) && Cache::has($key), 503);
            });
        }

        if ($request->cookies->has(self::CookieName)) {
            Cookie::expire(self::CookieName);
        }
    }

    private function store(string $key, string $sessionId, int $expiresAt): void
    {
        $idleUntil = now()->addMinutes((int) config('session.lifetime'))->getTimestamp();

        abort_unless(Cache::put($key, [
            'launcher_session' => $sessionId,
            'idle_until' => min($idleUntil, $expiresAt),
            'expires_at' => $expiresAt,
        ], max(1, $expiresAt - now()->getTimestamp())), 503);
    }

    /**
     * @param  array{launcher_session: string, idle_until: int, expires_at: int}|string|null  $record
     */
    private function recordIsActive(array|string|null $record): bool
    {
        if (is_array($record)) {
            $now = now()->getTimestamp();
            if ($record['expires_at'] <= $now) {
                return false;
            }

            return $record['idle_until'] > $now || $this->launcherSessionIsActive($record['launcher_session']);
        }

        return is_string($record) && $this->launcherSessionIsActive($record);
    }

    private function launcherSessionIsActive(string $sessionId): bool
    {
        $handler = clone Session::driver()->getHandler();
        $payload = $handler->read($sessionId);

        return is_string($payload) && $payload !== '';
    }

    private function cacheKey(string $token): string
    {
        return 'aws:sso-session:'.$token;
    }
}
