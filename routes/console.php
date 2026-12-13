<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('aws:ensure-app-key', function (): int {
    if (filled(config('app.key'))) {
        return 0;
    }

    return $this->call('key:generate');
})->purpose('Generate an application key when one is missing');

Artisan::command('aws:create-user {email} {name}', function (): int {
    $account = Validator::make([
        'email' => $this->argument('email'),
        'name' => $this->argument('name'),
    ], [
        'email' => ['required', 'email', 'max:254', 'unique:users,email'],
        'name' => ['required', 'string', 'max:255'],
    ]);

    if ($account->fails()) {
        $this->error($account->errors()->first());

        return 1;
    }

    $password = $this->secret('Password');
    if (! is_string($password) || strlen($password) < 12 || strlen($password) > 72) {
        $this->error('Use a password between 12 and 72 bytes.');

        return 1;
    }

    if ($password !== $this->secret('Confirm password')) {
        $this->error('The passwords do not match.');

        return 1;
    }

    $user = User::create($account->validated() + ['password' => $password]);
    $this->info('AWS account created. User ID '.$user->getAuthIdentifier());

    return 0;
})->purpose('Create an AWS sign-in account');
