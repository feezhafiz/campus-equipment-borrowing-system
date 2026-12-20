@php($self = $account->is(auth()->user()))
<x-layout :title="$account->exists ? 'Edit user' : 'Add user'" narrow>
    <x-slot:back><a href="{{ route('users.index') }}"><x-icon name="back" /> Users</a></x-slot>
    <section class="panel">
        <form method="post" action="{{ $account->exists ? route('users.update', $account) : route('users.store') }}">
            @csrf
            @if ($account->exists) @method('PUT') @endif
            <div class="form-grid">
                <div class="span-all"><label for="name">Full name</label><input id="name" name="name" maxlength="120" value="{{ old('name', $account->name) }}" required @error('name') aria-invalid="true" @enderror></div>
                <div><label for="matric_staff_no">Matric / Staff No.</label><input id="matric_staff_no" name="matric_staff_no" maxlength="50" autocomplete="off" value="{{ old('matric_staff_no', $account->matric_staff_no) }}" required @error('matric_staff_no') aria-invalid="true" @enderror></div>
                <div>
                    <label for="role">Role</label>
                    <select id="role" name="role" required @error('role') aria-invalid="true" @enderror>
                        @foreach (\App\Models\User::ROLES as $option)
                            <option @selected(old('role', $account->role) === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="span-all"><input type="hidden" name="is_active" value="0"><label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $account->is_active))> Allow this user to sign in</label></div>
            </div>
            @unless ($account->exists)<p class="field-hint muted">A temporary password will be shown after you add the user.</p>@endunless
            <div class="form-footer"><a class="button secondary" href="{{ route('users.index') }}">Cancel</a><button class="button" type="submit">{{ $account->exists ? 'Save changes' : 'Add user' }}</button></div>
        </form>
    </section>
    @if ($account->exists && ! $self)
        <section class="panel">
            <form class="danger-row" method="post" action="{{ route('users.reset-password', $account) }}" data-confirm="Reset this password?" data-confirm-text="{{ $account->displayName() }} will be signed out and must use a new temporary password.">
                @csrf
                <div><h2>Reset password</h2><p class="muted">For a user who forgot their password.</p></div>
                <button class="button secondary" type="submit">Reset password</button>
            </form>
            @if ($deletable)
                <form class="danger-row" method="post" action="{{ route('users.destroy', $account) }}" data-confirm="Delete {{ $account->matric_staff_no }}?" data-confirm-text="This account has no borrowing history. This cannot be undone." data-confirm-danger>
                    @csrf
                    @method('DELETE')
                    <div><h2>Delete account</h2><p class="muted">Use this for accounts added by mistake.</p></div>
                    <button class="button danger-outline" type="submit">Delete</button>
                </form>
            @endif
        </section>
    @endif
</x-layout>
