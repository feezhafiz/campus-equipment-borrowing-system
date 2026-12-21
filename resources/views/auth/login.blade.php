<!DOCTYPE html>
<html lang="en">
<head><x-head title="Sign in" /></head>
<body class="login-body">
<main class="login-layout">
    @include('auth.intro')
    <section class="login-card">
        <h2>Sign in</h2>
        <p class="muted">Use your matric or staff number.</p>
        @if (session('status'))<div class="notice success" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="notice error" role="alert">{{ $errors->first() }}</div>@endif
        <form method="post" action="{{ route('login.store') }}">
            @csrf
            <div class="field"><label for="account">Matric / Staff No.</label><input id="account" name="account" maxlength="50" value="{{ old('account') }}" autocomplete="username" required autofocus></div>
            <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" required></div>
            <button class="button full" type="submit">Sign in</button>
        </form>
        <p class="login-help">New student? <a href="{{ route('register') }}">Create an account</a>. Forgot your password? Contact an equipment administrator.</p>
    </section>
</main>
</body>
</html>
