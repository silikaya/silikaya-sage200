<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FreedomCustomerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['freedom' => [
            'origin' => 'http://127.0.0.1:5000',
            'company' => 'Test Co',
            'agent' => 'demo',
            'password' => 'mock',
        ]]);
    }

    public function test_local_https_is_preferred(): void
    {
        Http::fake(['https://*' => Http::response('CustomerFind')]);
        $this->artisan('freedom:check')->assertSuccessful();
        Http::assertSentCount(1);
    }

    public function test_loopback_plaintext_listener_and_encoded_lookup(): void
    {
        Http::fake([
            'https://*' => Http::failedConnection('SSL routines::wrong version number'),
            'http://*' => Http::response(file_get_contents(base_path('tests/Fixtures/freedom-customer.json')),
                200, ['Content-Type' => 'application/json; charset=utf-8']),
        ]);
        $this->artisan('freedom:customer')->expectsQuestion('Exact test customer code', 'TEST +/01')
            ->expectsOutput('Customer code matched. Active = true')->assertSuccessful();
        Http::assertSent(fn ($request) => $request->url() ===
            'http://127.0.0.1:5000/Freedom.Core/Test%20Co/SDK/Rest/CustomerFind?code=TEST%20%2B%2F01');
    }

    public function test_no_downgrade_on_certificate_error_or_http_status(): void
    {
        Http::fake([
            'https://127.0.0.1:5000/*' => Http::failedConnection('SSL certificate problem'),
            'https://127.0.0.1:5001/*' => Http::response('', 302),
        ]);
        $this->artisan('freedom:check')->assertFailed();
        config(['freedom.origin' => 'http://127.0.0.1:5001']);
        $this->artisan('freedom:check')->assertFailed();
    }

    public function test_no_plaintext_in_production(): void
    {
        $this->app['env'] = 'production';
        Http::fake();
        $this->artisan('freedom:check')->assertFailed();
        Http::assertNothingSent();
    }

    public function test_missing_denied_and_invalid_results_are_distinct(): void
    {
        Http::fakeSequence()->push('')
            ->push('<Fault>Access Denied! No valid logon credentials found!</Fault>', 500)
            ->push('', 403)->push(['Code' => 'OTHER', 'Active' => true])
            ->push(['Code' => 'TEST', 'Active' => 'false'])
            ->push(['Code' => 'TEST', 'Active' => false]);
        foreach (['Customer not found.', 'Freedom access denied.', 'Freedom access denied.',
            'Unexpected Freedom customer response.', 'Unexpected Freedom customer response.'] as $message) {
            $this->artisan('freedom:customer')->expectsQuestion('Exact test customer code', 'TEST')
                ->expectsOutput($message)->assertFailed();
        }
        $this->artisan('freedom:customer')->expectsQuestion('Exact test customer code', 'TEST')
            ->expectsOutput('Customer code matched. Active = false')->assertSuccessful();
    }
}
