<!DOCTYPE html>
<html lang="en">
<head><x-head title="Create account" /></head>
<body class="login-body">
<main class="login-layout">
    @include('auth.intro')
    <section class="login-card">
        <h2>Create account</h2>
        <p class="muted">For students. Staff accounts are created by an equipment administrator.</p>
        @if ($errors->any())<div class="notice error" role="alert">{{ $errors->first() }}</div>@endif
        <form method="post" action="{{ route('register.store') }}">
            @csrf
            <div class="field"><label for="name">Full name</label><input id="name" name="name" maxlength="120" value="{{ old('name') }}" autocomplete="name" required autofocus @error('name') aria-invalid="true" @enderror></div>
            <div class="field"><label for="matric_staff_no">Matric No.</label><input id="matric_staff_no" name="matric_staff_no" maxlength="50" value="{{ old('matric_staff_no') }}" autocomplete="username" required @error('matric_staff_no') aria-invalid="true" @enderror></div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="password_hint" required @error('password') aria-invalid="true" @enderror>
                <small id="password_hint" class="field-hint">At least 8 characters, with letters and numbers.</small>
            </div>
            <div class="field"><label for="password_confirmation">Confirm password</label><input id="password_confirmation" name="password_confirmation" type="password" maxlength="72" autocomplete="new-password" required></div>
            <button class="button full" type="submit">Create account</button>
        </form>
        <p class="login-help">Already have an account? <a href="{{ route('login') }}">Sign in</a>.</p>
    </section>
</main>
</body>
</html>
