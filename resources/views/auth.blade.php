@extends('layout')
@section('title', isset($register) ? 'Create account' : 'Sign in')
@section('content')
<section class="card auth">
    <div class="eyebrow">Staff portal</div>
    <h1>{{ isset($register) ? 'Create account' : 'Sign in' }}</h1>
    <p>{{ isset($register) ? 'An administrator will need to grant you customer access.' : 'Use your Silikaya portal account.' }}</p>
    <form method="post" action="{{ route(isset($register) ? 'register' : 'login') }}">
        @csrf
        @isset($register)
            <label>Full name<input name="name" value="{{ old('name') }}" maxlength="100" required autocomplete="name"></label>
        @endisset
        <label>Email address<input type="email" name="email" value="{{ old('email') }}" required autocomplete="username"></label>
        <label>Password<input type="password" name="password" required autocomplete="{{ isset($register) ? 'new-password' : 'current-password' }}" @isset($register) minlength="12" maxlength="72" @endisset></label>
        @isset($register)
            <small>Use at least 12 characters.</small>
            <label>Confirm password<input type="password" name="password_confirmation" required autocomplete="new-password"></label>
        @endisset
        <button>{{ isset($register) ? 'Create account' : 'Sign in' }} <span aria-hidden="true">&rarr;</span></button>
    </form>
    <div class="switch">
        @isset($register)Already registered? <a href="{{ route('login') }}">Sign in</a>
        @else New here? <a href="{{ route('register') }}">Create an account</a>@endisset
    </div>
</section>
@endsection
