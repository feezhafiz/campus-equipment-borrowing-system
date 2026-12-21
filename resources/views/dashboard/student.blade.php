<x-layout title="Dashboard">
    <x-slot:subtitle>Welcome, {{ auth()->user()->displayName() }}.</x-slot>
    @if ($hasRequests)
        <x-slot:actions><a class="button" href="{{ route('requests.create') }}"><x-icon name="plus" /> New request</a></x-slot>
    @endif

    @if ($stats['overdue'])
        <div class="notice error" role="alert"><strong>You have {{ $stats['overdue'] }} overdue {{ Str::plural('item', $stats['overdue']) }}.</strong> Please return {{ $stats['overdue'] === 1 ? 'it' : 'them' }} as soon as possible.</div>
    @endif

    {{-- Pelajar baharu terus diarahkan ke senarai peralatan; ringkasan hanya selepas ada permohonan. --}}
    @if (! $hasRequests)
        <section class="panel">
            <div class="empty"><h3>Borrow your first item</h3><p>Pick equipment from the list, choose free dates on its calendar, and send a request for approval.</p><a class="button" href="{{ route('equipment.index') }}">Browse equipment</a></div>
        </section>
    @else
        @include('partials.stats')

        @if ($tickets->isNotEmpty())
            <section class="tickets" aria-labelledby="tickets_heading">
                <h2 id="tickets_heading">Your loans</h2>
                @foreach ($tickets as $record)
                    <x-loan-ticket :record="$record" compact link />
                @endforeach
            </section>
        @endif

        @if ($history->isNotEmpty())
            <section class="panel">
                <div class="section-heading"><h2>History</h2><a href="{{ route('requests.index') }}">View all</a></div>
                @include('partials.records-table', ['records' => $history])
            </section>
        @endif
    @endif
</x-layout>
