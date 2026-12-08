<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class SessionTest extends TestCase
{
    public function test_the_launcher_requires_sign_in(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->withoutVite()->get('/login')->assertOk()->assertSee('Sign in');
    }

    public function test_sign_in_and_sign_out(): void
    {
        $user = User::factory()->make(['id' => 42, 'email' => 'staff@example.test']);
        $provider = $this->mock(UserProvider::class);
        $provider->shouldReceive('retrieveByCredentials')->twice()->andReturn($user);
        $provider->shouldReceive('validateCredentials')->once()->with($user, ['email' => $user->email, 'password' => 'wrong'])->andReturnFalse();
        $provider->shouldReceive('validateCredentials')->once()->with($user, ['email' => $user->email, 'password' => 'password'])->andReturnTrue();
        $provider->shouldReceive('rehashPasswordIfRequired')->once();
        $provider->shouldReceive('updateRememberToken')->once();
        Auth::guard('web')->setProvider($provider);

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_ams_handoff_is_signed_and_single_use(): void
    {
        $key = str_repeat('b', 64);
        $state = str_repeat('c', 64);
        $verifier = str_repeat('d', 64);
        config(['services.ams.url' => 'http://localhost:8102', 'services.ams.sso_key' => $key]);

        $response = $this->actingAs(User::factory()->make(['id' => 42]))
            ->get(route('sso.authorize', ['client' => 'ams', 'state' => $state, 'challenge' => hash('sha256', $verifier)]));
        $response->assertRedirect();
        $location = $response->headers->get('Location');
        $this->assertStringStartsWith('http://localhost:8102/auth/aws/callback?', $location);
        parse_str(parse_url($location, PHP_URL_QUERY), $query);
        $this->assertSame($state, $query['state']);
        $code = $query['code'];
        $this->assertMatchesRegularExpression('/\A[A-Za-z0-9_-]{43}\z/', $code);

        $payload = ['code' => $code, 'verifier' => $verifier];
        $this->postJson('/sso/ams/exchange', $payload)->assertForbidden();

        $wrongVerifier = str_repeat('e', 64);
        $this->postJson('/sso/ams/exchange', ['code' => $code, 'verifier' => $wrongVerifier], [
            'X-AWS-Signature' => hash_hmac('sha256', "exchange:$code:$wrongVerifier", $key),
        ])->assertForbidden();

        $signature = hash_hmac('sha256', "exchange:$code:$verifier", $key);
        $headers = ['X-AWS-Signature' => $signature];
        $awsSession = session('aws_sso_session');
        $this->postJson('/sso/ams/exchange', $payload, $headers)->assertOk()->assertExactJson([
            'subject' => '42',
            'session' => $awsSession,
            'signature' => hash_hmac('sha256', "subject:$code:42:$awsSession", $key),
        ]);
        $this->postJson('/sso/ams/exchange', $payload, $headers)->assertNotFound();

        $sessionPayload = ['session' => $awsSession];
        $sessionHeaders = ['X-AWS-Signature' => hash_hmac('sha256', "session:$awsSession", $key)];
        $this->postJson('/sso/ams/session', $sessionPayload)->assertForbidden();
        $this->postJson('/sso/ams/session', $sessionPayload, $sessionHeaders)->assertNoContent();

        $provider = $this->mock(UserProvider::class);
        $provider->shouldReceive('updateRememberToken')->once();
        Auth::guard('web')->setProvider($provider);
        $this->post('/logout')->assertRedirect('/login');
        $this->postJson('/sso/ams/session', $sessionPayload, $sessionHeaders)->assertUnauthorized();
    }

    public function test_tarasibale_codes_can_only_be_exchanged_by_tarasibale(): void
    {
        $amsKey = str_repeat('a', 64);
        $taraKey = str_repeat('b', 64);
        $verifier = str_repeat('c', 64);
        config([
            'services.ams.sso_key' => $amsKey,
            'services.tarasibale.url' => 'http://localhost:5274',
            'services.tarasibale.sso_key' => $taraKey,
            'services.tarasibale.sso_enabled' => true,
        ]);

        $response = $this->actingAs(User::factory()->make(['id' => 42]))
            ->get(route('sso.authorize', ['client' => 'tarasibale', 'state' => str_repeat('d', 64), 'challenge' => hash('sha256', $verifier)]));
        $response->assertRedirect();
        $location = $response->headers->get('Location');
        $this->assertStringStartsWith('http://localhost:5274/api/auth/aws/callback?', $location);
        parse_str(parse_url($location, PHP_URL_QUERY), $query);
        $code = $query['code'];
        $payload = ['code' => $code, 'verifier' => $verifier];

        $this->postJson('/sso/ams/exchange', $payload, [
            'X-AWS-Signature' => hash_hmac('sha256', "exchange:$code:$verifier", $amsKey),
        ])->assertNotFound();

        $this->postJson('/sso/tarasibale/exchange', $payload, [
            'X-AWS-Signature' => hash_hmac('sha256', "exchange:$code:$verifier", $taraKey),
        ])->assertOk()->assertJsonPath('subject', '42');
    }
}
