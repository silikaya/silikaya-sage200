<?php

use App\FreedomClient;
use App\Models\AccessRight;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

Artisan::command('freedom:check', function (FreedomClient $client) {
    try {
        $client->discover();
    } catch (RuntimeException $e) {
        $this->error($e->getMessage());

        return 1;
    }

    $this->info('Freedom SDK help lists CustomerFind.');
})->purpose('Check Freedom SDK discovery without requesting company records');

Artisan::command('freedom:customer', function (FreedomClient $client) {
    $code = $this->secret('Exact test customer code');
    try {
        $active = $client->customerActive((string) $code);
    } catch (RuntimeException $e) {
        $this->error($e->getMessage());

        return 1;
    }

    $this->info('Customer code matched. Active = '.($active ? 'true' : 'false'));
})->purpose('Verify one Freedom customer without displaying account details');

Artisan::command('portal:admin {email} {--temporary : Require a new password at first sign-in}', function () {
    $email = strtolower($this->argument('email'));
    if (! filter_var($email, FILTER_VALIDATE_EMAIL) || blank(config('freedom.company'))) {
        $this->error('Set a company and enter a valid email address.');

        return 1;
    }
    if (User::where('email', $email)->exists()) {
        $this->error('Account already exists. No access changed.');

        return 1;
    }
    $password = $this->secret('New administrator password (12 to 72 bytes)');
    if (strlen((string) $password) < 12 || strlen($password) > 72) {
        $this->error('Invalid password length.');

        return 1;
    }

    DB::transaction(function () use ($email, $password) {
        $user = User::create(['name' => 'Administrator', 'email' => $email, 'password' => $password]);
        if ($this->option('temporary')) {
            $user->must_change_password = true;
            $user->save();
        }
        AccessRight::assign($user, 'users', ['retrieve', 'edit']);
        AccessRight::assign($user, 'customers', ['retrieve', 'add']);
    });
    $this->info('Administrator created.');
})->purpose('Create a new portal administrator for the configured company');
