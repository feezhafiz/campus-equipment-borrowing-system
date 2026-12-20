@php($admin = auth()->user()->isAdmin())
<x-layout :title="$admin ? 'Borrowing requests' : 'My requests'">
    @unless ($admin)
        <x-slot:actions><a class="button" href="{{ route('requests.create') }}"><x-icon name="plus" /> New request</a></x-slot>
    @endunless
    <section class="panel">
        <form class="filters" method="get" action="{{ route('requests.index') }}">
            <div class="search"><x-icon name="search" /><label class="sr-only" for="q">Search</label><input id="q" name="q" type="search" maxlength="150" value="{{ $search }}" placeholder="{{ $admin ? 'Search equipment, name or matric no.' : 'Search equipment' }}"></div>
            <label class="sr-only" for="status">Status</label>
            <select id="status" name="status" data-autosubmit>
                <option value="">All statuses</option>
                @foreach (\App\Models\BorrowingRecord::FILTERS as $option)
                    <option value="{{ $option }}" @selected($status === $option)>{{ $option === 'Collected' ? 'On loan' : $option }}</option>
                @endforeach
            </select>
            <button class="button secondary" type="submit">Search</button>
            @if ($search || $status)<a href="{{ route('requests.index') }}">Clear</a>@endif
        </form>
        @if ($records->isEmpty())
            <div class="empty"><h3>{{ $search || $status ? 'No matching requests' : 'No requests yet' }}</h3><p>{{ $search || $status ? 'Try another search or status.' : 'Submitted requests will appear here.' }}</p></div>
        @else
            @include('partials.records-table')
            {{ $records->links('partials.pagination') }}
        @endif
    </section>
</x-layout>
