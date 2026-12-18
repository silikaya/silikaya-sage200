@extends('layout')
@section('title', 'Customers')
@section('content')
<div class="eyebrow">{{ config('freedom.company') }}</div>
<h1>Customers</h1>
@if (! auth()->user()->canAny(['customers.retrieve', 'customers.add']))
    <section class="card"><h2>Access required</h2><p>Ask your administrator to grant customer permissions to {{ auth()->user()->email }}.</p></section>
@endif
<div class="grid">
    @can('customers.retrieve')
    <section class="card">
        <h2>Find a customer</h2>
        <p>Customer codes can be entered in any letter case.</p>
        <form action="{{ route('customers.lookup') }}" method="post">
            @csrf
            <label>Customer code<input name="code" value="{{ $customer['code'] ?? '' }}" required maxlength="64" autocomplete="off"></label>
            <button>Find customer</button>
        </form>
        @isset($customer)
            <div class="result"><strong>{{ $customer['name'] }}</strong>
            <p>{{ $customer['code'] }} &middot; {{ $customer['active'] ? 'Active' : 'Inactive' }}</p></div>
            @if ($details)
                <details class="saved-details"><summary>Portal-only details</summary>
                @foreach (\App\CustomerForm::fields() as $key => $field)
                    @if (isset($details[$key]))
                        <div><strong>{{ $field[0] }}</strong> {{ $details[$key] === true ? 'Yes' : $details[$key] }}</div>
                    @endif
                @endforeach
                @foreach ($details['delivery'] ?? [] as $address)
                    <p><strong>Delivery {{ $address['code'] }} {{ $address['default'] ? '(default)' : '' }}</strong><br>
                    {{ $address['address'] }} &middot; {{ $address['contact'] ?? '' }} {{ $address['phone'] ?? '' }}</p>
                @endforeach
                </details>
            @endif
        @endisset
    </section>
    @endcan
    @can('customers.add')
    <section class="card">
        <h2>New customer</h2>
        <p>Create an active customer in Sage Evolution.</p>
        <a class="create-link" href="{{ route('customers.create') }}">Create customer &rarr;</a>
    </section>
    @endcan
</div>
@endsection
