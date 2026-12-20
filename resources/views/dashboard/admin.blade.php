<x-layout title="Dashboard">
    <x-slot:subtitle>Welcome, {{ auth()->user()->displayName() }}.</x-slot>
    @include('partials.stats')

    <section class="panel">
        <div class="section-heading"><h2>Waiting for approval</h2><a href="{{ route('requests.index', ['status' => 'Pending']) }}">View all</a></div>
        @if ($queue->isEmpty())
            <div class="empty"><h3>Nothing to review</h3><p>New student requests will appear here.</p></div>
        @else
            @include('partials.records-table', ['records' => $queue])
        @endif
    </section>

    <div class="split">
        <section class="panel">
            <div class="section-heading"><h2>Due back next</h2><a href="{{ route('requests.index', ['status' => 'Collected']) }}">View all</a></div>
            @forelse ($due as $record)
                <a class="list-row" href="{{ route('requests.show', $record->record_id) }}">
                    <span><strong>{{ $record->equipment_name }}</strong><small>{{ $record->user->displayName() }}</small></span>
                    <span @class(['nowrap', 'late' => $record->isOverdue()])><x-date :value="$record->expected_return_date" /><small>{{ $record->dueText() }}</small></span>
                </a>
            @empty
                <div class="empty"><h3>No equipment on loan</h3></div>
            @endforelse
        </section>
        <section class="panel">
            <div class="section-heading"><h2>Lowest stock today</h2><a href="{{ route('equipment.index') }}">View all</a></div>
            @forelse ($equipment as $item)
                <a class="list-row" href="{{ route('equipment.edit', $item) }}">
                    <span class="with-icon"><x-equipment-image :item="$item" class="thumb" /><span><strong>{{ $item->name }}</strong><small>{{ $item->category }}</small></span></span>
                    @include('partials.stock')
                </a>
            @empty
                <div class="empty"><h3>No equipment added</h3></div>
            @endforelse
        </section>
    </div>
</x-layout>
