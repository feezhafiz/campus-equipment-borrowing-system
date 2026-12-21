@php($admin = auth()->user()->isAdmin())
<x-layout :title="'Request #'.$record->record_id" narrow>
    <x-slot:back><a href="{{ route('requests.index') }}"><x-icon name="back" /> {{ $admin ? 'Borrowing requests' : 'My requests' }}</a></x-slot>

    <x-loan-ticket :record="$record" />

    @if ($record->admin_remark)
        <div class="notice {{ $record->status === 'Rejected' ? 'error' : 'info' }}"><strong>{{ $record->status === 'Rejected' ? 'Reason for rejection' : 'Note from administrator' }}</strong><p class="preserve-lines">{{ $record->admin_remark }}</p></div>
    @endif

    @if (in_array($record->return_condition, ['Damaged', 'Incomplete']))
        <div class="notice warning"><strong>Returned {{ $record->return_condition === 'Damaged' ? 'damaged' : 'with parts missing' }}</strong><p class="preserve-lines">{{ $record->return_note }}</p>
            @if ($admin && $record->equipment)<p>If this unit cannot be lent again, <a href="{{ route('equipment.edit', $record->equipment) }}">lower the total units</a>.</p>@endif
        </div>
    @endif

    <section class="panel">
        <div class="section-heading"><h2>Details</h2></div>
        <dl class="details">
            <div><dt>Purpose</dt><dd class="preserve-lines">{{ $record->purpose }}</dd></div>
            @if ($record->processor)<div><dt>{{ $record->status === 'Rejected' ? 'Rejected by' : 'Approved by' }}</dt><dd>{{ $record->processor->displayName() }}</dd></div>@endif
            @if ($record->canceller)<div><dt>Cancelled by</dt><dd>{{ $record->canceller->displayName() }}</dd></div>@endif
        </dl>

        @can('update', $record)
            <div class="form-footer"><a class="button danger-outline" href="{{ route('requests.delete', $record->record_id) }}">Delete</a><a class="button" href="{{ route('requests.edit', $record->record_id) }}">Edit request</a></div>
        @endcan
        @can('process', $record)
            <div class="form-footer"><a class="button" href="{{ route('requests.review', $record->record_id) }}">Review request</a></div>
        @endcan
        @can('cancel', $record)
            <form class="form-footer" method="post" action="{{ route('requests.cancel', $record->record_id) }}" data-confirm="Cancel this request?" data-confirm-text="The equipment will be released for other students. This cannot be undone." data-confirm-danger>
                @csrf
                <span class="muted">{{ $admin ? 'Cancel if the equipment will not be collected.' : 'No longer need it? Cancel so someone else can use it.' }}</span>
                <button class="button danger-outline" type="submit">Cancel request</button>
            </form>
        @endcan
        @if ($admin && $record->status === 'Approved')
            <form class="form-footer" method="post" action="{{ route('requests.collect', $record->record_id) }}" data-confirm="Has the student collected this equipment?" data-confirm-text="{{ $record->equipment_name }} will be marked as on loan until {{ \Illuminate\Support\Carbon::parse($record->expected_return_date)->format('j M Y') }}.">
                @csrf
                <span class="muted">{{ $record->canBeCollectedToday() ? 'Record this when the student takes the equipment.' : ($record->datesHavePassed() ? 'The equipment was not collected during the approved dates.' : 'Collection opens on the borrowing date.') }}</span>
                <button class="button" type="submit" @disabled(! $record->canBeCollectedToday())>Mark as collected</button>
            </form>
        @elseif ($admin && $record->status === 'Collected')
            <form class="return-form" method="post" action="{{ route('requests.return', $record->record_id) }}" data-confirm="Has this equipment been returned?" data-confirm-text="{{ $record->equipment_name }} will be marked as returned. This cannot be undone.">
                @csrf
                <h2>Record the return</h2>
                <fieldset>
                    <legend>Condition</legend>
                    @foreach (['Good' => 'Good', 'Damaged' => 'Damaged', 'Incomplete' => 'Parts missing'] as $value => $label)
                        <label class="choice"><input type="radio" name="condition" value="{{ $value }}" @checked(old('condition') === $value) required> {{ $label }}</label>
                    @endforeach
                </fieldset>
                <label for="return_note">Note</label>
                <textarea id="return_note" name="return_note" rows="2" maxlength="500" aria-describedby="return_note_hint" @error('return_note') aria-invalid="true" @enderror>{{ old('return_note') }}</textarea>
                <small id="return_note_hint" class="field-hint">Required if the item is damaged or has parts missing.</small>
                <div class="form-footer"><button class="button" type="submit">Mark as returned</button></div>
            </form>
        @endif
    </section>
</x-layout>
