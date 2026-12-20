@php
    $peak = max(1, max(array_column($months, 'loans')));
    $period = ['from' => $from, 'to' => $to];
@endphp
<x-layout title="Reports">
    <x-slot:subtitle>Requests with a borrowing date in the selected period.</x-slot>
    <x-slot:actions><a class="button secondary" href="{{ route('reports.export', $period) }}">Export CSV</a></x-slot>

    <form class="filters period" method="get" action="{{ route('reports.index') }}">
        <label for="from">From</label><input id="from" name="from" type="date" value="{{ $from }}" required>
        <label for="to">To</label><input id="to" name="to" type="date" value="{{ $to }}" required>
        <button class="button" type="submit">Apply</button>
    </form>

    <dl class="stats figures">
        <div><dt>Requests</dt><dd>{{ $total }}</dd></div>
        <div><dt>Equipment lent</dt><dd>{{ $loans }}</dd></div>
        <div><dt>Returned on time</dt><dd>{{ $onTime === null ? '–' : $onTime.'%' }}</dd></div>
        <div><dt>Damaged or incomplete</dt><dd>{{ $problems->count() }}</dd></div>
    </dl>

    <div class="split">
        <section class="panel">
            <div class="section-heading"><h2>Equipment lent each month</h2></div>
            @if ($loans === 0)
                <div class="empty"><h3>Nothing was lent in this period</h3><p>Try a longer period.</p></div>
            @else
                <div class="columns" aria-hidden="true">
                    @foreach ($months as $month)
                        <div class="column" data-tip="{{ $month['title'] }}: {{ $month['loans'] }}">
                            <div class="column-track"><span>{{ $month['loans'] === $peak ? $month['loans'] : '' }}</span><i style="height: {{ round($month['loans'] / $peak * 100, 1) }}%"></i></div>
                            <small>{{ $month['label'] }}</small>
                        </div>
                    @endforeach
                </div>
                <details class="data-table"><summary>Show as table</summary>
                    <table><thead><tr><th>Month</th><th>Lent</th></tr></thead><tbody>@foreach ($months as $month)<tr><td>{{ $month['title'] }}</td><td>{{ $month['loans'] }}</td></tr>@endforeach</tbody></table>
                </details>
            @endif
        </section>
        <section class="panel">
            <div class="section-heading"><h2>Most borrowed</h2></div>
            @if ($popular->isEmpty())
                <div class="empty"><h3>No equipment to rank yet</h3></div>
            @else
                <ol class="ranking">
                    @foreach ($popular as $name => $count)
                        <li><span>{{ $name }}</span><strong>{{ $count }}</strong><span class="ranking-bar" aria-hidden="true"><i style="width: {{ round($count / $popular->max() * 100, 1) }}%"></i></span></li>
                    @endforeach
                </ol>
            @endif
        </section>
    </div>

    @if ($problems->isNotEmpty())
        <section class="panel">
            <div class="section-heading"><h2>Damaged or incomplete returns</h2></div>
            @foreach ($problems as $record)
                <a class="list-row" href="{{ route('requests.show', $record->record_id) }}"><span><strong>{{ $record->equipment_name }}</strong><small>{{ $record->return_note }}</small></span><span class="badge overdue">{{ $record->return_condition }}</span></a>
            @endforeach
        </section>
    @endif
</x-layout>
