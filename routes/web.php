<?php

use App\Http\Controllers\SessionController;
use App\Http\Controllers\SsoController;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::middleware('guest')->group(function (): void {
    Route::view('/login', 'login')->name('login');
    Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:aws-login')->block()->name('login.store');
});

Route::post('/logout', [SessionController::class, 'destroy'])->middleware('auth')->block()->name('logout');

Route::prefix('/sso/{client}')->whereIn('client', ['ams', 'tarasibale'])->group(function (): void {
    Route::get('/authorize', [SsoController::class, 'authorizeLaunch'])
        ->middleware(['auth', 'throttle:30,1'])->block()->name('sso.authorize');
    Route::post('/exchange', [SsoController::class, 'exchange'])
        ->middleware('throttle:60,1')->withoutMiddleware(PreventRequestForgery::class);
    Route::post('/session', [SsoController::class, 'status'])->withoutMiddleware('web');
});

Route::get('/', function (Request $request): View {
    $query = $request->query('q');
    $search = is_string($query) ? trim($query) : '';
    $applications = collect(config('applications'))
        ->filter(fn (array $application): bool => $search === ''
            || Str::contains($application['name'].' '.$application['description'], $search, ignoreCase: true))
        ->map(function (array $application): array {
            $client = config('services.'.$application['sso_client']);
            $application['sso_enabled'] = ($client['sso_enabled'] ?? true)
                && preg_match('/\A[0-9a-f]{64}\z/', (string) $client['sso_key']) === 1;
            $application['launch_url'] = $client['url'].($application['sso_enabled'] ? $client['sso_start_path'] : '');

            return $application;
        });

    return view('applications', compact('applications', 'search'));
})->middleware('auth')->name('applications.index');
