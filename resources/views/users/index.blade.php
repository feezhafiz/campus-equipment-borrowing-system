<x-layout title="Users">
    <x-slot:actions><a class="button" href="{{ route('users.create') }}"><x-icon name="plus" /> Add user</a></x-slot>
    @if ($temporary = session('temporary'))
        <div class="notice info">
            <strong>Temporary password for {{ $temporary['account'] }}</strong>
            <p>Give this to the user now. It is shown only once, and they must change it when they sign in.</p>
            <div class="temporary"><code>{{ $temporary['password'] }}</code><button class="button secondary small" type="button" data-copy="{{ $temporary['password'] }}">Copy</button></div>
        </div>
    @endif
    <section class="panel">
        <form class="filters" method="get" action="{{ route('users.index') }}">
            <div class="search"><x-icon name="search" /><label class="sr-only" for="q">Search</label><input id="q" name="q" type="search" maxlength="120" value="{{ $search }}" placeholder="Search name or matric / staff no."></div>
            <label class="sr-only" for="role">Role</label>
            <select id="role" name="role" data-autosubmit>
                <option value="">All roles</option>
                @foreach (\App\Models\User::ROLES as $option)
                    <option @selected($role === $option)>{{ $option }}</option>
                @endforeach
            </select>
            <button class="button secondary" type="submit">Search</button>
            @if ($search || $role)<a href="{{ route('users.index') }}">Clear</a>@endif
        </form>
        @if ($users->isEmpty())
            <div class="empty"><h3>No matching users</h3><p>Try another search or role.</p></div>
        @else
            <div class="table-scroll"><table>
                <thead><tr><th>User</th><th>Role</th><th>On loan</th><th>Account</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                @foreach ($users as $account)
                    <tr>
                        <td class="item-name">{{ $account->displayName() }}<small>{{ $account->secondaryId() ?? 'No name on file' }}</small></td>
                        <td data-label="Role">{{ $account->role }}</td>
                        <td data-label="On loan">{{ $account->loans_count }}</td>
                        <td data-label="Account"><span class="badge {{ $account->is_active ? 'returned' : 'inactive' }}">{{ $account->is_active ? 'Active' : 'Inactive' }}</span></td>
                        <td class="row-action"><a class="button secondary small" href="{{ route('users.edit', $account) }}" aria-label="Edit {{ $account->matric_staff_no }}">Edit</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
            {{ $users->links('partials.pagination') }}
        @endif
    </section>
</x-layout>
