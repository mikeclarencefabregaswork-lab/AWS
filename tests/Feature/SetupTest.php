<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use PDO;
use Tests\TestCase;

class SetupTest extends TestCase
{
    public function test_setup_generates_a_missing_key_and_preserves_it_on_a_second_run(): void
    {
        $environmentFile = tempnam(sys_get_temp_dir(), 'aws-environment-');
        $this->app->useEnvironmentPath(dirname($environmentFile))->loadEnvironmentFrom(basename($environmentFile));
        config(['app.key' => '']);

        try {
            file_put_contents($environmentFile, "APP_KEY=\n");

            $this->artisan('aws:ensure-app-key')->assertSuccessful();

            $generatedEnvironment = file_get_contents($environmentFile);
            $this->assertMatchesRegularExpression('/\AAPP_KEY=base64:[A-Za-z0-9+\/]+=\n\z/', $generatedEnvironment);

            $this->artisan('aws:ensure-app-key')->assertSuccessful();

            $this->assertSame($generatedEnvironment, file_get_contents($environmentFile));
        } finally {
            unlink($environmentFile);
        }
    }

    public function test_seeding_skips_the_demo_account_outside_development_and_testing(): void
    {
        $this->app->instance('env', 'production');

        $queries = DB::pretend(fn () => $this->seed());

        $this->assertSame([], $queries);
    }

    public function test_seeding_creates_the_demo_account_in_testing(): void
    {
        $pdo = $this->mock(PDO::class);
        $pdo->shouldReceive('lastInsertId')->once()->andReturn('1');
        $pdo->allows('quote')->andReturnUsing(fn (string $value): string => "'".str_replace("'", "''", $value)."'");
        DB::connection()->setPdo($pdo);

        $queries = DB::pretend(fn () => $this->seed());

        $this->assertCount(1, $queries);
        $this->assertStringContainsString('insert into "users"', $queries[0]['query']);
        $this->assertContains('test@example.com', $queries[0]['bindings']);
    }
}
