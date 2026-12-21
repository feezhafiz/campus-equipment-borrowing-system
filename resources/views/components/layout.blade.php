@props(['title', 'narrow' => false])
@php
    $user = auth()->user();
    // [route, corak menu aktif, ikon, label, bilangan, maksud bilangan]
    $menu = $user->isAdmin() ? [
        ['dashboard', 'dashboard', 'home', 'Dashboard'],
        ['requests.index', 'requests.*', 'list', 'Requests', \App\Models\BorrowingRecord::where('status', 'Pending')->count(), 'waiting for approval'],
        ['equipment.index', 'equipment.*', 'box', 'Equipment'],
        ['users.index', 'users.*', 'users', 'Users'],
    ] : [
        ['dashboard', 'dashboard', 'home', 'Dashboard'],
        ['requests.index', 'requests.*', 'list', 'My requests'],
        ['equipment.index', 'equipment.*', 'box', 'Equipment'],
        ['notifications.index', 'notifications.*', 'bell', 'Updates', $user->unreadNotifications()->count(), 'unread'],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <x-head :title="$title" />
</head>
<body class="app">
<a class="skip-link" href="#main">Skip to content</a>
<aside class="sidebar">
    <a class="brand" href="{{ route('dashboard') }}"><x-logo /> Campus Equipment</a>
    <nav aria-label="Main">
        {{-- Penanda menu aktif: satu elemen yang meluncur ke pilihan baharu semasa pertukaran halaman. --}}
        @if (collect($menu)->contains(fn ($entry) => request()->routeIs($entry[1])))<span class="nav-indicator" aria-hidden="true"></span>@endif
        @foreach ($menu as $entry)
            <a href="{{ route($entry[0]) }}" @if (request()->routeIs($entry[1])) class="active" aria-current="page" @endif><x-icon :name="$entry[2]" /> {{ $entry[3] }}@if (! empty($entry[4]))<span class="nav-count">{{ $entry[4] }}<span class="sr-only"> {{ $entry[5] }}</span></span>@endif</a>
        @endforeach
    </nav>
    <div class="account">
        <div class="account-name"><strong>{{ $user->displayName() }}</strong><span>@if ($user->secondaryId()){{ $user->secondaryId() }} &middot; @endif{{ $user->role }}</span></div>
        <a href="{{ route('password.edit') }}" @class(['account-link', 'active' => request()->routeIs('password.*')])><x-icon name="lock" /> Change password</a>
        <form method="post" action="{{ route('logout') }}">@csrf<button type="submit" class="sign-out"><x-icon name="logout" /> Sign out</button></form>
    </div>
    {{-- Skrin kecil: nama, peranan dan tindakan akaun dalam satu menu supaya pengguna tahu siapa yang log masuk. --}}
    <details class="account-menu">
        <summary><span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->displayName(), 0, 1)) }}</span><span class="account-role">{{ $user->isAdmin() ? 'Admin' : 'Student' }}</span><span class="sr-only">, account menu</span><span class="caret" aria-hidden="true"></span></summary>
        <div class="account-pop">
            <div class="account-name"><strong>{{ $user->displayName() }}</strong><span>@if ($user->secondaryId()){{ $user->secondaryId() }} &middot; @endif{{ $user->role }}</span></div>
            <a href="{{ route('password.edit') }}" @class(['account-link', 'active' => request()->routeIs('password.*')])><x-icon name="lock" /> Change password</a>
            <form method="post" action="{{ route('logout') }}">@csrf<button type="submit" class="sign-out"><x-icon name="logout" /> Sign out</button></form>
        </div>
    </details>
</aside>
<main id="main" @class(['workspace', 'narrow' => $narrow])>
    @isset($back)<div class="back-link">{{ $back }}</div>@endisset
    <header class="page-heading">
        <div>
            <h1>{{ $title }}</h1>
            @isset($subtitle)<p class="muted">{{ $subtitle }}</p>@endisset
        </div>
        @isset($actions)<div class="heading-actions">{{ $actions }}</div>@endisset
    </header>
    @if (session('status'))<div class="notice success" role="status">{{ session('status') }}</div>@endif
    @if ($errors->any())
        <div class="notice error" role="alert"><strong>Please check the following:</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    {{ $slot }}
</main>
</body>
</html>
