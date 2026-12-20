<x-layout title="Dashboard">
    <x-slot:subtitle>Welcome, {{ auth()->user()->displayName() }}.</x-slot>
    <x-slot:actions><a class="button" href="{{ route('requests.create') }}"><x-icon name="plus" /> New request</a></x-slot>

    @if ($stats['overdue'])
        <div class="notice error" role="alert"><strong>You have {{ $stats['overdue'] }} overdue {{ Str::plural('item', $stats['overdue']) }}.</strong> Please return {{ $stats['overdue'] === 1 ? 'it' : 'them' }} as soon as possible.</div>
    @endif
    @include('partials.stats')

    @if ($current->isNotEmpty())
        <section class="panel">
            <div class="section-heading"><h2>With you now</h2></div>
            @include('partials.records-table', ['records' => $current])
        </section>
    @endif
    <section class="panel">
        <div class="section-heading"><h2>Recent requests</h2><a href="{{ route('requests.index') }}">View all</a></div>
        @if ($recent->isEmpty())
            <div class="empty"><h3>No requests yet</h3><p>Browse the equipment list or submit your first request.</p><a class="button secondary" href="{{ route('equipment.index') }}">Browse equipment</a></div>
        @else
            @include('partials.records-table', ['records' => $recent])
        @endif
    </section>
</x-layout>
