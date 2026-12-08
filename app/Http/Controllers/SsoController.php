<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;

class SsoController extends Controller
{
    public function authorizeLaunch(Request $request, string $client): RedirectResponse
    {
        $this->signingKey($client);

        $state = $request->query('state');
        $challenge = $request->query('challenge');
        abort_unless($this->isHexToken($state) && $this->isHexToken($challenge), 400);

        $awsSession = $request->session()->get('aws_sso_session') ?? bin2hex(random_bytes(32));
        $request->session()->put('aws_sso_session', $awsSession);
        abort_unless(Cache::put('aws:sso-session:'.$awsSession, $request->session()->getId(), now()->addDay()), 503);

        $code = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $stored = Cache::put($client.':sso:'.$code, [
            'subject' => (string) $request->user()->getAuthIdentifier(),
            'challenge' => $challenge,
            'session' => $awsSession,
        ], 60);
        abort_unless($stored, 503);

        $destination = config('services.'.$client.'.url').config('services.'.$client.'.sso_callback_path');

        return redirect()->away($destination.'?'.http_build_query([
            'state' => $state,
            'code' => $code,
        ]))->withHeaders(['Cache-Control' => 'no-store', 'Referrer-Policy' => 'no-referrer']);
    }

    public function exchange(Request $request, string $client): JsonResponse
    {
        $key = $this->signingKey($client);
        $code = $request->input('code');
        $verifier = $request->input('verifier');
        abort_unless(is_string($code) && preg_match('/\A[A-Za-z0-9_-]{43}\z/', $code) === 1 && $this->isHexToken($verifier), 400);

        $signature = (string) $request->header('X-AWS-Signature');
        abort_unless(hash_equals(hash_hmac('sha256', "exchange:$code:$verifier", $key), $signature), 403);

        $cacheKey = $client.':sso:'.$code;
        $handoff = Cache::lock($cacheKey.':lock', 5)->get(function () use ($cacheKey, $verifier): array {
            $handoff = Cache::get($cacheKey);
            abort_unless(is_array($handoff), 404);
            abort_unless(hash_equals($handoff['challenge'], hash('sha256', $verifier)), 403);
            abort_unless(Cache::forget($cacheKey), 503);
            abort_unless(isset($handoff['session']) && $this->sessionIsActive($handoff['session']), 401);

            return $handoff;
        });
        abort_if($handoff === false, 409);
        $subject = $handoff['subject'];
        $awsSession = $handoff['session'];

        return response()->json([
            'subject' => $subject,
            'session' => $awsSession,
            'signature' => hash_hmac('sha256', "subject:$code:$subject:$awsSession", $key),
        ])->header('Cache-Control', 'no-store');
    }

    public function status(Request $request, string $client): Response
    {
        $key = $this->signingKey($client);
        $awsSession = $request->input('session');
        abort_unless($this->isHexToken($awsSession), 400);
        abort_unless(hash_equals(hash_hmac('sha256', "session:$awsSession", $key), (string) $request->header('X-AWS-Signature')), 403);

        return response()->noContent($this->sessionIsActive($awsSession) ? 204 : 401)
            ->header('Cache-Control', 'no-store');
    }

    private function sessionIsActive(string $awsSession): bool
    {
        $sessionId = Cache::get('aws:sso-session:'.$awsSession);
        if (! is_string($sessionId)) {
            return false;
        }

        $handler = clone Session::driver()->getHandler();
        $payload = $handler->read($sessionId);

        return is_string($payload) && $payload !== '';
    }

    private function signingKey(string $client): string
    {
        $settings = config('services.'.$client);
        $key = $settings['sso_key'];
        abort_unless(($settings['sso_enabled'] ?? true) && $this->isHexToken($key), 404);

        return $key;
    }

    private function isHexToken(mixed $value): bool
    {
        return is_string($value) && preg_match('/\A[0-9a-f]{64}\z/', $value) === 1;
    }
}
