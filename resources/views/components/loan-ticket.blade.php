@props(['record', 'compact' => false, 'link' => false])
@php
    // Tiket pinjaman: badan (barang, tarikh, kemajuan) dan keratan (nombor, status, langkah seterusnya).
    $state = Str::slug($record->statusLabel());
    $from = \Illuminate\Support\Carbon::parse($record->borrow_date);
    $to = \Illuminate\Support\Carbon::parse($record->expected_return_date);
    $length = (int) $from->diffInDays($to) + 1;
    $showBorrower = auth()->user()?->isAdmin() && $record->user;

    $next = match ($state) {
        'pending' => 'Waiting for approval',
        'approved' => $record->canBeCollectedToday() ? 'Ready to collect today' : ($record->datesHavePassed() ? 'Not collected in time' : 'Collect from '.$from->format('j M')),
        'on-loan', 'overdue' => $record->dueText(),
        'returned' => $record->returned_at ? 'Returned '.$record->returned_at->format('j M') : 'Returned',
        'rejected' => 'Not approved',
        default => 'No longer needed',
    };

    $rejected = $record->status === 'Rejected';
    $steps = [['Requested', $record->created_at, true, false]];
    $steps[] = [$rejected ? 'Rejected' : 'Approved', $record->processed_at, $record->status !== 'Pending' && ($record->status !== 'Cancelled' || $record->processed_at !== null), $rejected];
    if ($record->status === 'Cancelled') {
        $steps[] = ['Cancelled', $record->cancelled_at, true, true];
    } elseif (! $rejected) {
        $steps[] = ['Collected', $record->collected_at, in_array($record->status, ['Collected', 'Returned'], true), false];
        $steps[] = ['Returned', $record->returned_at, $record->status === 'Returned', false];
    }
    $headingId = 'ticket_'.$record->record_id;
@endphp
<article {{ $attributes->class(['ticket', "ticket-{$state}", 'ticket-compact' => $compact]) }} aria-labelledby="{{ $headingId }}">
    <div class="ticket-body">
        <div class="ticket-head">
            <h2 class="ticket-item" id="{{ $headingId }}">@if ($link)<a href="{{ route('requests.show', $record->record_id) }}">{{ $record->equipment_name }}</a>@else{{ $record->equipment_name }}@endif</h2>
            @if ($showBorrower)<p class="ticket-borrower">{{ $record->user->displayName() }}@if ($record->user->secondaryId()) <span>{{ $record->user->secondaryId() }}</span>@endif</p>@endif
        </div>
        <dl class="ticket-dates">
            <div><dt>Borrow</dt><dd><x-date :value="$record->borrow_date" /></dd></div>
            <div class="ticket-length"><dt class="sr-only">Length</dt><dd>{{ $length }} {{ Str::plural('day', $length) }}</dd></div>
            <div><dt>Return by</dt><dd><x-date :value="$record->expected_return_date" /></dd></div>
        </dl>
        @unless ($compact)
            <ol class="ticket-track" aria-label="Progress">
                @foreach ($steps as [$label, $time, $done, $failed])
                    <li @class(['done' => $done, 'failed' => $failed])>
                        <strong>{{ $label }}</strong>
                        {{-- Rekod lama mungkin tiada masa; langkah yang selesai tanpa tarikh tidak diberi teks tambahan. --}}
                        @if ($time)<small><x-date :value="$time" /></small>@elseif (! $done)<small>Not yet</small>@endif
                    </li>
                @endforeach
            </ol>
        @endunless
    </div>
    <div class="ticket-stub">
        <span class="ticket-no">Request #{{ $record->record_id }}</span>
        <strong class="ticket-state">{{ $record->statusLabel() }}</strong>
        @if ($next)<span class="ticket-next">{{ $next }}</span>@endif
    </div>
</article>
