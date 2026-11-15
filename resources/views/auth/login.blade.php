<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Sign in | Campus Equipment</title><link rel="stylesheet" href="{{ asset('style.css') }}"></head>
<body class="login-body">
<main class="login-layout">
    <section class="intro"><div class="brand"><span class="brand-icon">CE</span> CAMPUS EQUIPMENT</div><div class="intro-title"><h1>Campus Equipment<br>Borrowing System</h1><div class="intro-art" aria-hidden="true"><span></span><span></span><span></span></div></div></section>
    <section class="login-card"><h2>Sign in to your account</h2>
    @if (session('status'))<div class="notice success">{{ session('status') }}</div>@endif
    @if ($errors->first())<div class="notice error" role="alert">{{ $errors->first() }}</div>@endif
    <form method="post" action="{{ route('login.store') }}">@csrf<label for="account">Matric / Staff No.</label><input id="account" name="account" maxlength="50" value="{{ old('account') }}" autocomplete="username" required autofocus><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" required><button class="button full" type="submit">Sign in <span aria-hidden="true">&rarr;</span></button></form>
</section>
</main></body></html>
