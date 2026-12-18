@extends('layout')
@section('title', 'My account')
@section('content')
<section class="card account">
    <div class="eyebrow">My account</div>
    <h1>Change password</h1>
    @if (auth()->user()->must_change_password)
        <p>Enter your temporary password and choose a new one to continue to the portal.</p>
    @endif
    <p>{{ auth()->user()->email }}</p>
    <form method="post" action="{{ route('password.update') }}">
        @csrf
        @method('PUT')
        <label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
        <label>New password<input type="password" name="password" autocomplete="new-password" minlength="12" maxlength="72" required></label>
        <small>Use at least 12 characters.</small>
        <label>Confirm new password<input type="password" name="password_confirmation" autocomplete="new-password" required></label>
        <button>Update password</button>
    </form>
</section>
@endsection
