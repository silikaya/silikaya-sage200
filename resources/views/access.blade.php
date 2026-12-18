@extends('layout')
@section('title', 'Access rights')
@section('content')
<div class="eyebrow">{{ config('freedom.company') }} &middot; Customers</div>
<h1>Access rights</h1>
<p>Verify each account before granting access. Permissions cover all customers in this company. Edit and delete are reserved for future endpoints.</p>
@php($editable = auth()->user()->can('users.edit'))
@foreach ($users as $user)
    <form class="card row" method="post" action="{{ route('access.update', $user) }}">
        @csrf
        @method('PUT')
        <div class="person"><strong>{{ $user->name }}</strong><small>{{ $user->email }}</small></div>
        @foreach (\App\Models\AccessRight::ACTIONS as $action)
            <label class="check"><input type="checkbox" name="actions[]" value="{{ $action }}"
                @checked($rights->get($user->id)?->{'can_'.$action}) @disabled(!$editable)>{{ ucfirst($action) }}</label>
        @endforeach
        @if($editable)<button>Save</button>@endif
    </form>
@endforeach
<div class="bar">
@if ($users->previousPageUrl())<a href="{{ $users->previousPageUrl() }}">Previous</a>@endif
@if ($users->nextPageUrl())<a href="{{ $users->nextPageUrl() }}">Next</a>@endif
</div>
@endsection
