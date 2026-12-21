@php($selected = (int) old('equipment_id', $record->equipment_id))
<div class="form-grid">
    <div class="span-all">
        <label for="equipment_id">Equipment</label>
        <select id="equipment_id" name="equipment_id" data-availability="{{ url('/equipment') }}" required @error('equipment_id') aria-invalid="true" @enderror>
            <option value="">Choose equipment</option>
            @foreach ($equipment as $category => $items)
                <optgroup label="{{ $category }}">
                    @foreach ($items as $item)
                        <option value="{{ $item->equipment_id }}" @selected($selected === $item->equipment_id)>{{ $item->name }}</option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>
        <small class="field-hint"><a id="calendar_link" data-base="{{ url('/equipment') }}" href="{{ $selected ? route('equipment.show', $selected) : '#' }}" target="_blank" @if (! $selected) hidden @endif>See which dates are free<span class="sr-only"> (opens in a new tab)</span></a></small>
    </div>
    <div>
        <label for="borrow_date">Borrowing date</label>
        <input id="borrow_date" name="borrow_date" type="date" min="{{ today()->toDateString() }}" value="{{ old('borrow_date', $record->borrow_date) }}" required @error('borrow_date') aria-invalid="true" @enderror>
    </div>
    <div>
        <label for="expected_return_date">Expected return date</label>
        <input id="expected_return_date" name="expected_return_date" type="date" data-max-days="{{ config('borrowing.max_days') }}" aria-describedby="return_date_hint return_date_error" value="{{ old('expected_return_date', $record->expected_return_date) }}" required @error('expected_return_date') aria-invalid="true" @enderror>
        <small id="return_date_hint" class="field-hint">Up to {{ config('borrowing.max_days') }} days after the borrowing date.</small>
        <small id="return_date_error" class="field-error" aria-live="polite" hidden></small>
    </div>
    <div class="span-all live-stock" id="live_stock" role="status" hidden></div>
    <div class="span-all">
        <label for="purpose">Purpose</label>
        <textarea id="purpose" name="purpose" rows="4" maxlength="2000" aria-describedby="purpose_count" placeholder="e.g. Final year project presentation" required @error('purpose') aria-invalid="true" @enderror>{{ old('purpose', $record->purpose) }}</textarea>
        <output id="purpose_count" for="purpose" class="character-count" hidden></output>
    </div>
</div>
