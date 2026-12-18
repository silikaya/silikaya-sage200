@extends('layout')
@section('title', 'Add new customer')
@section('content')
<div class="eyebrow">{{ config('freedom.company') }} &middot; Customers</div>
<h1>Add new customer</h1>
<p>Fields marked <span class="local-tag">Portal only</span> stay in Silikaya. Apply these separately in Sage where needed.</p>
<form class="customer-form" method="post" action="{{ route('customers.store') }}" autocomplete="off">
    @csrf
    <nav class="section-nav" aria-label="Customer sections">
        @foreach ($sections as $title => $groups)
            <a href="#part-{{ $loop->index }}"><span>0{{ $loop->iteration }}</span>{{ $title }}</a>
        @endforeach
    </nav>
    <div class="form-pages">
        @foreach ($sections as $title => $groups)
            <section id="part-{{ $loop->index }}" class="form-page" aria-label="{{ $title }}">
                @foreach ($groups as $group => $fields)
                    <fieldset class="card {{ str_ends_with($group, 'address') ? 'address-block' : '' }}">
                        <legend>{{ $group }}</legend>
                        <div class="fields">
                        @foreach ($fields as $key => $field)
                            @php
                                $type = $field[2] ?? 'text';
                                $suggest = $field[3] ?? null;
                                $value = $draft[$key] ?? null;
                                $number = in_array($type, ['amount','percent','id']);
                            @endphp
                            <div class="entry {{ $type === 'checkbox' ? 'flag' : '' }}">
                                <label for="f-{{ $key }}">
                                    @if ($type === 'checkbox')
                                        <input type="hidden" name="{{ $key }}" value="0">
                                        <input type="checkbox" id="f-{{ $key }}" name="{{ $key }}" value="1"
                                            @checked($value ?? in_array($key, ['charge_tax', 'check_terms']))>
                                    @endif
                                    {{ $field[0] }}
                                    @if (in_array($key, ['code','name']))<span aria-hidden="true">*</span>@endif
                                    @if ($field[1] === null)<span class="local-tag">Portal only</span>@endif
                                </label>
                                @if ($type === 'account')
                                    <select id="f-{{ $key }}" name="{{ $key }}">
                                        @foreach (['Open item','Balance brought forward'] as $option)
                                            <option @selected($value === $option)>{{ $option }}</option>
                                        @endforeach
                                    </select>
                                @elseif ($type === 'terms')
                                    <select id="f-terms" name="terms">
                                        <option value="0">Current</option>
                                        @foreach (range(1,7) as $term)
                                            <option value="{{ $term }}" @selected(is_scalar($value) && (string)$term === (string)$value)>Period {{ $term }}</option>
                                        @endforeach
                                    </select>
                                @elseif ($type !== 'checkbox')
                                    <input id="f-{{ $key }}" name="{{ $key }}" value="{{ is_scalar($value) ? $value : '' }}"
                                        type="{{ $number ? 'number' : $type }}"
                                        @if ($number) min="{{ $type === 'id' ? 1 : 0 }}" step="{{ ['id'=>'1','amount'=>'0.01','percent'=>'0.0001'][$type] }}"
                                            @if ($type === 'percent') max="100" @endif
                                        @else maxlength="{{ ['code'=>32,'name'=>100,'email'=>254][$key] ?? 150 }}" @endif
                                        @required(in_array($key, ['code','name']))
                                        @if ($key === 'code') pattern="[A-Za-z0-9][A-Za-z0-9._\-]*" @endif
                                        @if ($suggest && !empty($options[$suggest])) list="choices-{{ $key }}" @endif>
                                    @if ($suggest && !empty($options[$suggest]))
                                        <datalist id="choices-{{ $key }}">
                                            @foreach ($options[$suggest] as $code => $label)
                                                <option value="{{ $code }}">{{ $label }}</option>
                                            @endforeach
                                        </datalist>
                                    @endif
                                @endif
                                @error($key)<small class="invalid">{{ $message }}</small>@enderror
                            </div>
                        @endforeach
                        </div>
                        @if ($group === 'Foreign accounts')<small>Confirm the currency before creating the account. Sage locks it after creation.</small>@endif
                    </fieldset>
                @endforeach
                @if ($title === 'Contact details')
                    <fieldset class="card">
                        <legend>Delivery addresses <span class="local-tag">Portal only</span></legend>
                        <div id="deliveries">
                            @if ($errors->has('delivery*') || $errors->has('default_delivery'))
                                <small class="invalid">Check the address codes, addresses and default selection.</small>
                            @endif
                            @foreach (array_slice((array)($draft['delivery'] ?? []), 0, 20, true) as $index => $address)
                                @include('delivery-row', ['index' => $index, 'address' => (array)$address])
                            @endforeach
                        </div>
                        <template id="delivery-template">@include('delivery-row', ['index' => 'ROW', 'address' => []])</template>
                        <button type="button" class="quiet" id="add-delivery">+ Add delivery address</button>
                    </fieldset>
                @endif
            </section>
        @endforeach
        <div class="card form-actions">
            <label class="check"><input type="checkbox" name="confirm" required>Confirm creation in {{ config('freedom.company') }}</label>
            <div><a href="{{ route('home') }}">Cancel</a> <button>Create customer</button></div>
        </div>
    </div>
</form>
<script src="{{ asset('customer-form.js') }}" defer></script>
@endsection
