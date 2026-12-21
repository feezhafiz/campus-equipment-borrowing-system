<dl class="details">
    <div><dt>Student</dt><dd>{{ $record->user->displayName() }}@if ($record->user->secondaryId()) <span class="muted">({{ $record->user->secondaryId() }})</span>@endif</dd></div>
    <div><dt>Equipment</dt><dd class="with-icon">@if ($record->equipment?->image_path)<x-equipment-image :item="$record->equipment" class="thumb" />@endif<span>{{ $record->equipment_name }}</span></dd></div>
    <div><dt>Borrowing date</dt><dd><x-date :value="$record->borrow_date" /></dd></div>
    <div><dt>Expected return date</dt><dd><x-date :value="$record->expected_return_date" /></dd></div>
    <div><dt>Purpose</dt><dd class="preserve-lines">{{ $record->purpose }}</dd></div>
</dl>
