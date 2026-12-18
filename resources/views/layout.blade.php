<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') &middot; Silikaya</title>
    <link rel="stylesheet" href="{{ asset('portal.css') }}">
</head>
<body>
<header><div class="wrap bar">
    <a class="brand" href="{{ route('home') }}"><svg viewBox="0 0 40 40" width="36" height="36" aria-hidden="true"><rect width="40" height="40" rx="11" fill="#135c51"/><path d="M9 18 19 8h13L22 18z" fill="#c9f490"/><path d="M31 22 21 32H8l10-10z" fill="white"/></svg>Silikaya</a>
    @auth
        <nav>
            <a href="{{ route('home') }}">Customers</a>
            @can('users.retrieve')<a href="{{ route('access') }}">Access rights</a>@endcan
            <a href="{{ route('account') }}">Account</a>
            <form action="{{ route('logout') }}" method="post">@csrf<button class="quiet">Sign out</button></form>
        </nav>
    @else
        <span class="muted">Sage 200 Evolution</span>
    @endauth
</div></header>
<main class="wrap @guest narrow @endguest">
    @if (session('status'))<div class="notice" role="status">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="notice error" role="alert">{{ $errors->first() }}</div>@endif
    @yield('content')
</main>
</body>
</html>
