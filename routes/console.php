<?php

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;

Artisan::command('freedom:check', function () {
    ['origin' => $origin, 'company' => $company, 'agent' => $agent, 'password' => $password] = config('freedom');

    if (! filter_var($origin, FILTER_VALIDATE_URL)
        || ! preg_match('~^https://[a-z0-9.-]+(:[0-9]+)?/?$~iD', $origin)
        || blank($company) || in_array($company, ['.', '..'], true)
        || blank($agent) || blank($password)) {
        $this->error('Configure the Freedom HTTPS origin, company, agent and password.');

        return 1;
    }

    $url = rtrim($origin, '/').'/Freedom.Core/'.rawurlencode($company).'/SDK/Rest/help';

    try {
        $response = Http::withBasicAuth($agent, $password)
            ->withoutRedirecting()->connectTimeout(3)->timeout(10)->get($url);
    } catch (ConnectionException) {
        $this->error('Freedom connection failed. Check networking and TLS.');

        return 1;
    }

    if (! $response->ok() || stripos($response->body(), 'CustomerFind') === false) {
        $this->error("Unexpected Freedom help response (HTTP {$response->status()}).");

        return 1;
    }

    $this->info('Freedom SDK help lists CustomerFind.');

    return 0;
})->purpose('Check Freedom SDK discovery without requesting company records');
