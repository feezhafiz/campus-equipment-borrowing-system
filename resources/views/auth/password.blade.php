<x-layout title="Change password" narrow>
    @if (auth()->user()->must_change_password)<div class="notice info">You signed in with a temporary password. Choose your own password to continue.</div>@endif
    <section class="panel">
        <form class="password-form" method="post" action="{{ route('password.update') }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="username" value="{{ auth()->user()->matric_staff_no }}" autocomplete="username">
            <div class="field"><label for="current_password">Current password</label><input id="current_password" name="current_password" type="password" autocomplete="current-password" required @error('current_password') aria-invalid="true" @enderror></div>
            <div class="field">
                <label for="password">New password</label>
                <input id="password" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="password_hint" required @error('password') aria-invalid="true" @enderror>
                <small id="password_hint" class="field-hint">At least 8 characters, with letters and numbers.</small>
            </div>
            <div class="field"><label for="password_confirmation">Confirm new password</label><input id="password_confirmation" name="password_confirmation" type="password" maxlength="72" autocomplete="new-password" required></div>
            <div class="form-footer">@unless (auth()->user()->must_change_password)<a class="button secondary" href="{{ route('dashboard') }}">Cancel</a>@endunless<button class="button" type="submit">Change password</button></div>
        </form>
    </section>
</x-layout>
