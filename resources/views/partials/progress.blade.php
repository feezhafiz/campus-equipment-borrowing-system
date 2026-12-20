@php
    $rejected = $record->status === 'Rejected';
    $steps = [['Submitted', $record->created_at, true], [$rejected ? 'Rejected' : 'Approved', $record->processed_at, $record->status !== 'Pending']];
    if ($record->status === 'Cancelled') {
        $steps[] = ['Cancelled', $record->cancelled_at, true];
    } elseif (! $rejected) {
        $steps[] = ['Collected', $record->collected_at, in_array($record->status, ['Collected', 'Returned'])];
        $steps[] = ['Returned', $record->returned_at, $record->status === 'Returned'];
    }
@endphp
<ol class="steps" aria-label="Progress">
    @foreach ($steps as [$label, $time, $done])
        <li @class(['done' => $done, 'failed' => in_array($label, ['Rejected', 'Cancelled'])])>
            <span class="step-mark"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path pathLength="1" d="{{ in_array($label, ['Rejected', 'Cancelled']) ? 'M7 7l10 10M17 7 7 17' : 'm6 12.5 4 4 8-9' }}"/></svg></span>
            <span><strong>{{ $label }}</strong><small>@if ($time)<x-date :value="$time" time /> @if ($loop->index === 1 && $record->processor) by {{ $record->processor->displayName() }} @endif @if ($label === 'Cancelled' && $record->canceller) by {{ $record->canceller->displayName() }} @endif @else {{ $done ? 'Date not recorded' : 'Not yet' }}@endif</small></span>
        </li>
    @endforeach
</ol>
