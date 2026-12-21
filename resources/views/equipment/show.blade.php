@php($admin = auth()->user()->isAdmin())
<x-layout :title="$equipment->name">
    <x-slot:back><a href="{{ route('equipment.index') }}"><x-icon name="back" /> Equipment</a></x-slot>
    <x-slot:actions>
        @if ($admin)
            <a class="button secondary" href="{{ route('equipment.edit', $equipment) }}">Edit</a>
        @else
            <a class="button" href="{{ route('requests.create', ['equipment' => $equipment->equipment_id]) }}">Request this</a>
        @endif
    </x-slot>

    <div class="item-layout">
        <section class="panel">
            <x-equipment-image :item="$equipment" />
            <dl class="details item-facts">
                <div><dt>Category</dt><dd>{{ $equipment->category }}</dd></div>
                <div><dt>Total units</dt><dd>{{ $equipment->quantity }}</dd></div>
                <div><dt>Free today</dt><dd>@if ($equipment->is_active){{ $equipment->availableToday() }}@else<span class="badge inactive">Not offered</span>@endif</dd></div>
            </dl>
            @if ($equipment->description)<p class="item-description">{{ $equipment->description }}</p>@endif
        </section>
        <section class="panel">
            <div class="section-heading calendar-heading">
                <h2>{{ $month->format('F Y') }}</h2>
                <div>
                    @if ($previous)<a class="button secondary small" href="{{ route('equipment.show', [$equipment, 'month' => $previous]) }}">Previous</a>@else<span class="button secondary small disabled">Previous</span>@endif
                    @if ($next)<a class="button secondary small" href="{{ route('equipment.show', [$equipment, 'month' => $next]) }}">Next</a>@else<span class="button secondary small disabled">Next</span>@endif
                </div>
            </div>
            <ul class="calendar">
                @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $name)<li class="weekday" aria-hidden="true">{{ $name }}</li>@endforeach
                @foreach ($days as $day)
                    @php($bookable = ! $admin && $equipment->is_active && $day['free'] > 0)
                    <li @if ($loop->first) style="grid-column-start: {{ $month->dayOfWeekIso }}" @endif>
                        <{{ $bookable ? 'a' : 'div' }} @if ($bookable) href="{{ route('requests.create', ['equipment' => $equipment->equipment_id, 'from' => $day['date']]) }}" aria-label="{{ $day['label'] }}: {{ $day['free'] }} free. Request from this date" @endif @class(['day', 'past' => $day['free'] === null, 'full' => $day['free'] === 0, 'short' => $day['free'] > 0 && $day['free'] < $equipment->quantity / 2, 'today' => $day['date'] === today()->toDateString()])>
                            <span>{{ $day['day'] }}</span>
                            @if ($day['free'] !== null)<small>{{ $day['free'] ? $day['free'].' free' : 'Full' }}</small>@endif
                        </{{ $bookable ? 'a' : 'div' }}>
                    </li>
                @endforeach
            </ul>
            @if (! $admin && $equipment->is_active)<p class="field-hint muted">Choose a date to start a request.</p>@endif
        </section>
    </div>
    @if ($admin)
        <section class="panel">
            <div class="section-heading"><h2>Current and upcoming bookings</h2></div>
            @if ($bookings->isEmpty())
                <div class="empty"><h3>No bookings</h3><p>Approved requests for this equipment will appear here.</p></div>
            @else
                @include('partials.records-table', ['records' => $bookings])
            @endif
        </section>
    @endif
</x-layout>
