<?php

namespace App\Http\Controllers;

use App\CustomerForm;
use App\FreedomClient;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class CustomerController extends Controller
{
    public function create(FreedomClient $client)
    {
        $key = 'customer-options:'.hash('sha256', config('freedom.origin').'|'.config('freedom.company'));
        $options = Cache::remember($key, 300, fn () => $client->customerOptions());
        $options['Title'] = array_fill_keys(['Mr', 'Ms', 'Mrs', 'Dr', 'Prof'], '');

        $draft = session()->pull('customer_draft');

        return response()->view('customer-create', [
            'draft' => $draft ? Crypt::decrypt($draft) : [],
            'sections' => CustomerForm::sections(), 'options' => $options,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function lookup(Request $request, FreedomClient $client)
    {
        $data = $request->validate(['code' => 'required|string|max:64']);
        try {
            $customer = $client->customer($data['code']);
        } catch (RuntimeException $e) {
            return redirect()->route('home')->withErrors(['code' => $e->getMessage()]);
        }

        $encrypted = DB::table('customer_submissions')->where([
            'company' => config('freedom.company'),
            'code_hash' => hash_hmac('sha256', strtoupper($customer['code']), config('app.key')),
            'status' => 'accepted',
        ])->value('portal_details');
        $details = $encrypted ? json_decode(Crypt::decryptString($encrypted), true, flags: JSON_THROW_ON_ERROR) : [];

        return response()->view('home', compact('customer', 'details'))->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, FreedomClient $client)
    {
        $rules = CustomerForm::rules();
        $input = $request->only(array_merge(array_keys(CustomerForm::fields()), ['delivery', 'default_delivery', 'confirm']));
        $validator = Validator::make($input, $rules);
        $validator->after(function ($validator) use ($input) {
            $index = $input['default_delivery'] ?? null;
            if ($index !== null && (! is_scalar($index) || ! isset($input['delivery'][$index]))) {
                $validator->errors()->add('delivery', 'Choose a listed default delivery address.');
            }
        });
        if ($validator->fails() && ! $request->expectsJson()) {
            // A failed form may contain identity and tax data. Never flash plaintext input.
            return redirect()->route('customers.create')->withErrors($validator)
                ->with('customer_draft', Crypt::encrypt($input));
        }
        $data = $validator->validated();
        [$fields, $details] = CustomerForm::split($data);

        // Reserve the company/code before sending. A timeout may still have committed in Sage.
        try {
            $id = DB::table('customer_submissions')->insertGetId([
                'company' => config('freedom.company'),
                'user_id' => $request->user()->id,
                'code_hash' => hash_hmac('sha256', strtoupper($data['code']), config('app.key')),
                'portal_details' => $details ? Crypt::encryptString(json_encode($details, JSON_THROW_ON_ERROR)) : null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            return redirect()->route('home')->withErrors(['code' => 'Already submitted. Check Sage before trying again.']);
        }

        try {
            $status = $client->insertCustomer($data['code'], $data['name'], $fields) ? 'accepted' : 'rejected';
        } catch (RuntimeException) {
            $status = 'unconfirmed';
        }
        DB::table('customer_submissions')->where('id', $id)->update(['status' => $status, 'updated_at' => now()]);

        if ($status === 'accepted') {
            return redirect()->route('home')->with('status', 'Freedom accepted the new customer.');
        }

        return redirect()->route('home')->withErrors(['code' => $status === 'rejected'
            ? 'Freedom rejected the customer. Contact an administrator to review the submission.'
            : 'Creation could not be confirmed. Check Sage before retrying.']);
    }
}
