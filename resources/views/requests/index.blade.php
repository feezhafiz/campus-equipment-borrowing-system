@php($admin = auth()->user()->isAdmin())
<x-layout :title="$admin ? 'Borrowing requests' : 'My requests'">
    @unless ($admin)
        <x-slot:actions><a class="button" href="{{ route('requests.create') }}"><x-icon name="plus" /> New request</a></x-slot>
    @endunless
    <section class="panel">
        <form class="filters" method="get" action="{{ route('requests.index') }}">
            <div class="search"><x-icon name="search" /><label class="sr-only" for="q">Search</label><input id="q" name="q" type="search" maxlength="150" value="{{ $search }}" placeholder="{{ $admin ? 'Search equipment, name or matric no.' : 'Search equipment' }}"></div>
            @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
            <button class="button secondary" type="submit">Search</button>
            @if ($search || $status)<a href="{{ route('requests.index') }}">Clear</a>@endif
        </form>
        {{-- Tab status menggantikan senarai pilihan; bilangan ditunjukkan bagi status yang masih memerlukan tindakan. --}}
        <nav class="status-tabs" aria-label="Filter by status">
            <a href="{{ route('requests.index', array_filter(['q' => $search])) }}" @if (! $status) aria-current="page" @endif>All</a>
            @foreach (\App\Models\BorrowingRecord::FILTERS as $option)
                @php($open = in_array($option, ['Pending', 'Approved', 'Collected', 'Overdue'], true))
                <a href="{{ route('requests.index', array_filter(['q' => $search, 'status' => $option])) }}" @if ($status === $option) aria-current="page" @endif @class(['alert' => $option === 'Overdue' && ($counts['Overdue'] ?? 0) > 0])>{{ $option === 'Collected' ? 'On loan' : $option }}@if ($open && ($counts[$option] ?? 0) > 0)<span class="tab-count">{{ $counts[$option] }}</span>@endif</a>
            @endforeach
        </nav>
        @if ($records->isEmpty())
            <div class="empty"><h3>{{ $search || $status ? 'No matching requests' : 'No requests yet' }}</h3><p>{{ $search || $status ? 'Try another search or status tab.' : 'Submitted requests will appear here.' }}</p></div>
        @else
            @include('partials.records-table')
            {{ $records->links('partials.pagination') }}
        @endif
    </section>
</x-layout>
