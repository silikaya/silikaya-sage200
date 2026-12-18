<?php

namespace App;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FreedomClient
{
    public function discover(): void
    {
        $response = $this->request('help');
        if (stripos($response->body(), 'CustomerFind') === false) {
            throw new RuntimeException('Freedom help does not list CustomerFind.');
        }
    }

    public function customerActive(string $code): bool
    {
        return $this->customer($code)['active'];
    }

    public function customer(string $code): array
    {
        if (blank($code)) {
            throw new RuntimeException('Enter a customer code.');
        }

        $response = $this->request('CustomerFind', ['code' => $code]);
        if ($response->body() === '' && ! $response->header('Content-Type')) {
            throw new RuntimeException('Customer not found.');
        }

        $type = strtolower(trim(explode(';', $response->header('Content-Type') ?? '')[0]));
        $record = $response->json();
        if ($type !== 'application/json' || ! is_string($record['Code'] ?? null)
            || mb_strtolower($record['Code']) !== mb_strtolower($code)
            || ! is_bool($record['Active'] ?? null)) {
            throw new RuntimeException('Unexpected Freedom customer response.');
        }

        return [
            'code' => $record['Code'],
            'name' => is_string($record['Description'] ?? null) ? $record['Description'] : '',
            'active' => $record['Active'],
        ];
    }

    public function customerOptions(): array
    {
        $options = [];
        foreach (['CustomerGroup', 'Area', 'SalesRepresentative', 'AgingTerm', 'PriceList'] as $kind) {
            try {
                $response = $this->request($kind.'List', [
                    'orderby' => $kind === 'PriceList' ? 'Description' : 'Code',
                    'pageNumber' => 1, 'pageSize' => 100,
                ]);
                $xml = simplexml_load_string($response->body(), 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
                if ($xml === false || $xml->getName() !== 'ArrayOf'.$kind.'Dto') {
                    continue;
                }
                foreach ($xml->children() as $item) {
                    $value = match ($kind) {
                        'Area' => (string) $item->ID,
                        'PriceList' => (string) $item->Name,
                        default => (string) $item->Code,
                    };
                    if ($value !== '') {
                        $options[$kind][$value] = (string) $item->Description;
                    }
                }
            } catch (RuntimeException) {
                // Suggestions are optional. Staff can still enter a known Sage code.
            }
        }

        return $options;
    }

    public function insertCustomer(string $code, string $name, array $fields = []): bool
    {
        $response = $this->request('CustomerInsert', ['Customer' => [
            'Code' => $code, 'Description' => $name, 'Active' => true,
        ] + $fields]);
        $failed = $response->json('HasError');
        if (! is_bool($failed)) {
            throw new RuntimeException('Unconfirmed Freedom response.');
        }

        return ! $failed;
    }

    private function request(string $operation, array $data = []): Response
    {
        ['origin' => $origin, 'company' => $company, 'agent' => $agent, 'password' => $password] = config('freedom');
        if (! filter_var($origin, FILTER_VALIDATE_URL)
            || ! preg_match('~^(https?)://([a-z0-9.-]+|\[::1\])(:[0-9]+)?/?$~iD', $origin, $parts)
            || blank($company) || in_array($company, ['.', '..'], true)
            || blank($agent) || blank($password)) {
            throw new RuntimeException('Check Freedom origin, company and agent credentials.');
        }

        $host = strtolower($parts[2]);
        $local = in_array($host, ['localhost', '127.0.0.1', '[::1]'], true);
        $fallback = strtolower($parts[1]) === 'http';
        if ($fallback && (! $local || ! app()->environment('local', 'testing'))) {
            throw new RuntimeException('Freedom requires HTTPS outside local development.');
        }

        // Pin localhost to loopback and bypass proxies even on the HTTPS attempt.
        $authority = ($host === 'localhost' ? '127.0.0.1' : $host).($parts[3] ?? '');
        $path = $authority.'/Freedom.Core/'.rawurlencode($company).'/SDK/Rest/'.$operation;
        foreach (['https', 'http'] as $scheme) {
            try {
                $http = Http::withBasicAuth($agent, $password)
                    ->withOptions($local ? ['proxy' => ''] : [])
                    ->withoutRedirecting()->connectTimeout(3)->timeout(10);
                $url = $scheme.'://'.$path;
                $response = $operation === 'CustomerInsert'
                    ? $http->acceptJson()->post($url, $data)
                    : $http->get($url, $data);
                break;
            } catch (ConnectionException $e) {
                // A plaintext listener rejects the TLS handshake. Never downgrade certificate errors.
                if (! $fallback || $scheme !== 'https' || ! str_contains($e->getMessage(), 'wrong version number')) {
                    throw new RuntimeException('Freedom connection failed. Check networking and TLS.');
                }
            }
        }

        if (in_array($response->status(), [401, 403], true)
            || ($response->serverError() && str_contains($response->body(), 'Access Denied!'))) {
            throw new RuntimeException('Freedom access denied.');
        }
        if (! $response->ok()) {
            throw new RuntimeException("Unexpected Freedom response (HTTP {$response->status()}).");
        }

        return $response;
    }
}
