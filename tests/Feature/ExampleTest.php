<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        config(['services.tarasibale.url' => 'http://localhost:5174', 'services.tarasibale.sso_key' => null]);

        $response = $this->withoutVite()->actingAs(User::factory()->make())->get('/');

        $response->assertOk()
            ->assertSee('Automated Workflow Systems')
            ->assertSee('href="http://localhost:5174"', false);
    }

    public function test_application_search_filters_the_launcher(): void
    {
        $this->withoutVite()->actingAs(User::factory()->make());

        $this->get('/?q=sibale')
            ->assertOk()
            ->assertSee('TaraSibale');

        $this->get('/?q=finance')
            ->assertOk()
            ->assertSee('No applications match your search.')
            ->assertDontSee('TaraSibale');
    }

    public function test_each_enabled_application_uses_its_own_sso_launch_url(): void
    {
        config([
            'services.ams.url' => 'http://localhost:8102',
            'services.ams.sso_key' => str_repeat('a', 64),
            'services.tarasibale.url' => 'http://localhost:5274',
            'services.tarasibale.sso_key' => str_repeat('b', 64),
            'services.tarasibale.sso_enabled' => false,
        ]);

        $this->withoutVite()->actingAs(User::factory()->make())->get('/')
            ->assertOk()
            ->assertSee('href="http://localhost:8102/auth/aws/start"', false)
            ->assertSee('href="http://localhost:5274"', false);

        config(['services.tarasibale.sso_enabled' => true]);

        $this->get('/')
            ->assertOk()
            ->assertSee('href="http://localhost:8102/auth/aws/start"', false)
            ->assertSee('href="http://localhost:5274/api/auth/aws/start"', false);
    }
}
