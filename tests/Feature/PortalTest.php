<?php

namespace Tests\Feature;

use App\Models\AccessRight;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['freedom' => [
            'origin' => 'https://sage.test', 'company' => 'Test Co',
            'agent' => 'demo', 'password' => 'mock',
        ]]);
        Http::preventStrayRequests();
    }

    public function test_case_insensitive_lookup_preserves_sage_code_and_rejects_a_different_account(): void
    {
        $user = User::factory()->create();
        AccessRight::assign($user, 'customers', ['retrieve']);
        Http::fake(['*' => Http::response(['Code' => 'Demo-01', 'Active' => true])]);
        $this->actingAs($user);
        foreach (['demo-01', 'DEMO-01', 'DeMo-01'] as $input) {
            $this->post('/customers/lookup', ['code' => $input])->assertOk()->assertSee('Demo-01');
        }
        $this->post('/customers/lookup', ['code' => 'Demo-02'])->assertSessionHasErrors('code');
        $this->get('/customers/create')->assertForbidden();
    }

    public function test_creation_form_and_sage_suggestions_require_add(): void
    {
        Http::fake(['*' => Http::response('<ArrayOfAreaDto xmlns="urn:sage"><AreaDto><ID>23</ID><Description>West</Description></AreaDto></ArrayOfAreaDto>')]);
        $this->get('/customers/create')->assertRedirect('/login');
        $user = User::factory()->create();
        AccessRight::assign($user, 'customers', ['add']);
        $this->actingAs($user)->get('/customers/create')->assertOk()
            ->assertSee('West')->assertSee('Customer details')->assertSee('Tax details')
            ->assertSee('Contact details')->assertSee('Delivery addresses')
            ->assertSee('Physical address')->assertSee('Postal address')
            ->assertSee('Account type')->assertSee('Portal only');
    }

    public function test_extended_fields_are_typed_and_portal_only_data_is_encrypted(): void
    {
        Http::fake([
            '*CustomerInsert' => Http::response(['HasError' => false]),
            '*CustomerFind*' => Http::response(['Code' => 'Demo', 'Active' => true]),
        ]);
        $user = User::factory()->create();
        AccessRight::assign($user, 'customers', ['add', 'retrieve']);
        $this->actingAs($user);
        $data = [
            'code' => 'Demo', 'name' => 'Customer', 'confirm' => 'on',
            'credit_limit' => '100.50', 'charge_tax' => '0', 'foreign' => '1', 'currency' => '8',
            'group' => 'G1', 'area' => '10', 'tax_type' => 'VAT', 'tax_number' => 'TEST',
            'email' => 'contact@example.test', 'postal_Line1' => 'PO Box 1', 'physical_PostalCode' => '00100',
            'passport' => 'Private passport', 'cash' => '1', 'default_delivery' => '2',
            'delivery' => [2 => ['code' => 'A', 'address' => 'Private address']],
        ];
        foreach (['currency' => null, 'email' => 'bad', 'interest' => -1, 'credit_limit' => -5] as $key => $value) {
            $this->post('/customers', [$key => $value] + $data)->assertSessionHasErrors($key);
        }
        $this->assertFalse(session()->has('_old_input'));
        $this->assertStringNotContainsString('Private', session('customer_draft'));
        Http::assertNothingSent();
        $this->post('/customers', $data)->assertSessionHas('status');
        Http::assertSent(function ($request) {
            $customer = $request->data()['Customer'];

            return $customer['CreditLimit'] === 100.5 && $customer['ChargeTax'] === false
                && $customer['CurrencyID'] === 8 && $customer['CustomerGroup']['Code'] === 'G1'
                && $customer['AreasID'] === 10 && $customer['DefaultTaxRate']['Code'] === 'VAT'
                && $customer['TaxNumber'] === 'TEST' && $customer['EmailAddress'] === 'contact@example.test'
                && $customer['PostalAddress']['Line1'] === 'PO Box 1'
                && $customer['PhysicalAddress']['PostalCode'] === '00100'
                && ! str_contains($request->body(), 'Private');
        });
        $this->assertStringNotContainsString('Private', DB::table('customer_submissions')->value('portal_details'));
        $this->post('/customers/lookup', ['code' => 'demo'])->assertOk()
            ->assertSee('Private address')->assertSee('Private passport')->assertSee('(default)');
    }

    public function test_guests_cannot_reach_any_customer_or_access_operation(): void
    {
        Http::fake();
        $this->post('/customers/lookup')->assertRedirect('/login');
        $this->post('/customers')->assertRedirect('/login');
        $this->get('/access')->assertRedirect('/login');
        $this->put('/access/1')->assertRedirect('/login');
        $this->get('/account')->assertRedirect('/login');
        Http::assertNothingSent();
    }

    public function test_self_registration_never_grants_permissions(): void
    {
        $this->get('/register')->assertOk();
        $this->post('/register', [
            'name' => 'Reader', 'email' => 'Reader@example.test',
            'password' => 'a long passphrase', 'password_confirmation' => 'a long passphrase',
            'can_add' => true, 'actions' => ['edit'], 'is_admin' => true,
        ])->assertRedirect('/');
        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('a long passphrase', $user->password));
        $this->assertDatabaseCount('access_rights', 0);
        $this->get('/')->assertSee('Access required')->assertDontSee('Create customer');
        $this->post('/customers/lookup')->assertForbidden();
        $this->post('/customers')->assertForbidden();
        $this->get('/access')->assertForbidden();
        $this->put('/access/'.$user->id, ['actions' => ['add']])->assertForbidden();
    }

    public function test_password_change_and_sign_out(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'bad'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $change = ['password' => 'updated passphrase', 'password_confirmation' => 'updated passphrase'];
        $this->put('/account/password', ['current_password' => 'wrong'] + $change)->assertSessionHasErrors('current_password');
        $this->put('/account/password', ['current_password' => 'password'] + $change)->assertSessionHas('status');
        $this->assertTrue(Hash::check($change['password'], $user->fresh()->password));
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_temporary_admin_must_change_password_before_accessing_portal(): void
    {
        $email = 'setup@example.test';
        $password = 'initial admin password';
        $this->artisan('portal:admin', ['email' => $email, '--temporary' => true])
            ->expectsQuestion('New administrator password (12 to 72 bytes)', $password)->assertSuccessful();
        $this->post('/login', compact('email', 'password'))->assertRedirect('/account');
        $this->get('/account')->assertOk()->assertSee('temporary password');
        $this->get('/')->assertRedirect('/account');
        $this->get('/access')->assertRedirect('/account');
        $this->post('/customers')->assertRedirect('/account');
        $this->put('/account/password', [
            'current_password' => $password, 'password' => $password, 'password_confirmation' => $password,
        ])->assertSessionHasErrors('password');
        $this->get('/')->assertRedirect('/account');
        $this->put('/account/password', [
            'current_password' => $password, 'password' => 'different password', 'password_confirmation' => 'different password',
        ])->assertSessionHas('status');
        $this->assertFalse((bool) User::sole()->must_change_password);
        $this->get('/access')->assertOk();
        $this->post('/logout')->assertRedirect('/login');
        $this->post('/login', compact('email', 'password'))->assertSessionHasErrors('email');
    }

    public function test_admin_can_grant_and_revoke_only_customer_actions(): void
    {
        $this->artisan('portal:admin', ['email' => 'owner@example.test'])
            ->expectsQuestion('New administrator password (12 to 72 bytes)', 'private portal pass')->assertSuccessful();
        $admin = User::sole();
        $user = User::factory()->create();
        $url = '/access/'.$user->id;
        $this->actingAs($admin)->get('/access')->assertOk()->assertSee($user->email);
        $this->put($url, ['actions' => ['admin']])->assertSessionHasErrors('actions.0');
        $this->put($url, ['actions' => ['retrieve', 'edit'], 'module' => 'users'])->assertSessionHas('status');
        $this->assertTrue($user->can('customers.retrieve'));
        $this->assertFalse($user->can('users.edit'));
        $this->assertFalse($user->can('customers.add'));
        $this->put($url, [])->assertSessionHas('status');
        $this->assertFalse($user->can('customers.retrieve'));
        $this->artisan('portal:admin', ['email' => $user->email])->assertFailed();
    }

    public function test_retrieve_is_company_scoped_and_revocation_is_immediate(): void
    {
        Http::fake(['*' => Http::response(['Code' => 'C1', 'Description' => 'Sample customer',
            'Active' => true, 'AccountBalance' => 'PRIVATE'])]);
        $user = User::factory()->create();
        AccessRight::assign($user, 'customers', ['retrieve']);
        $this->actingAs($user)->get('/')->assertSee('Find customer')->assertDontSee('Create customer');
        $this->post('/customers/lookup', ['code' => 'C1'])->assertOk()
            ->assertSee('Sample customer')->assertDontSee('PRIVATE');
        $this->post('/customers')->assertForbidden();
        config(['freedom.company' => 'Other Co']);
        $this->post('/customers/lookup', ['code' => 'C1'])->assertForbidden();
        config(['freedom.company' => 'Test Co']);
        AccessRight::assign($user, 'customers', []);
        $this->post('/customers/lookup', ['code' => 'C1'])->assertForbidden();
        Http::assertSentCount(1);
    }

    public function test_add_requires_confirmation_and_only_sends_allowed_fields_once(): void
    {
        Http::fake(['*' => Http::response(['HasError' => false])]);
        $user = User::factory()->create();
        AccessRight::assign($user, 'customers', ['add']);
        $this->actingAs($user)->post('/customers/lookup')->assertForbidden();
        $payload = ['code' => 'C2', 'name' => 'Sample', 'CreditLimit' => 999];
        $this->post('/customers', $payload)->assertSessionHasErrors('confirm');
        Http::assertNothingSent();
        $payload['confirm'] = 'on';
        $this->post('/customers', $payload)->assertSessionHas('status');
        $this->post('/customers', $payload)->assertSessionHasErrors('code');
        $this->assertDatabaseHas('customer_submissions', ['status' => 'accepted', 'user_id' => $user->id]);
        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => $r->method() === 'POST'
            && $r->url() === 'https://sage.test/Freedom.Core/Test%20Co/SDK/Rest/CustomerInsert'
            && $r->data() === ['Customer' => ['Code' => 'C2', 'Description' => 'Sample', 'Active' => true]]);
    }

    public function test_uncertain_outcome_is_not_retried(): void
    {
        Http::fakeSequence()->push('timeout', 504)->push(['HasError' => true]);
        $user = User::factory()->create();
        AccessRight::assign($user, 'customers', ['add']);
        $this->actingAs($user);
        foreach (['C3', 'c3', 'C4'] as $code) {
            $this->post('/customers', ['code' => $code, 'name' => 'Sample', 'confirm' => true])
                ->assertSessionHasErrors('code');
        }
        Http::assertSentCount(2);
        $this->assertDatabaseHas('customer_submissions', ['status' => 'unconfirmed']);
        $this->assertDatabaseHas('customer_submissions', ['status' => 'rejected']);
    }
}
