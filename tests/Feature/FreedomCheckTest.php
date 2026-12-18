<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FreedomCheckTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['freedom' => [
            'origin' => 'https://sage.test/',
            'company' => 'Test Co',
            'agent' => 'demo',
            'password' => 'mock',
        ]]);
        Http::preventStrayRequests();
    }

    public function test_discovers_company_sdk(): void
    {
        Http::fake(['*' => Http::response('CustomerFind')]);
        $this->artisan('freedom:check')->assertSuccessful();
        Http::assertSent(fn (Request $request) => $request->method() === 'GET'
            && $request->url() === 'https://sage.test/Freedom.Core/Test%20Co/SDK/Rest/help'
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('demo:mock')));
    }

    public function test_rejects_unexpected_responses(): void
    {
        Http::fakeSequence()->push('CustomerFind', 401)->push('Login');
        $this->artisan('freedom:check')->assertFailed();
        $this->artisan('freedom:check')->assertFailed();
    }

    public function test_refuses_plaintext_transport(): void
    {
        Http::fake();
        config(['freedom.origin' => 'http://sage.test']);
        $this->artisan('freedom:check')->assertFailed();
        Http::assertNothingSent();
    }
}
