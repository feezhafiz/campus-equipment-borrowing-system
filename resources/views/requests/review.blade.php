<x-layout :title="'Review request #'.$record->record_id" narrow>
    <x-slot:back><a href="{{ route('requests.index') }}"><x-icon name="back" /> Borrowing requests</a></x-slot>

    @if ($errorMessage)<div class="notice error" role="alert">{{ $errorMessage }}</div>@endif
    <x-loan-ticket :record="$record" compact />
    <section class="panel">
        <dl class="details">
            <div><dt>Purpose</dt><dd class="preserve-lines">{{ $record->purpose }}</dd></div>
        </dl>
        @if ($record->equipment)
            <p @class(['availability', 'none' => $available === 0, 'short' => $available > 0 && $available < $record->equipment->quantity / 2])><strong>{{ $available }} of {{ $record->equipment->quantity }}</strong> {{ Str::plural('unit', $record->equipment->quantity) }} free for these dates</p>
        @endif
        <form method="post" action="{{ route('requests.process', $record->record_id) }}">
            @csrf
            <input type="hidden" name="version" value="{{ $record->reviewVersion() }}">
            <label for="admin_remark">Note to student</label>
            <textarea id="admin_remark" name="admin_remark" rows="3" maxlength="500" aria-describedby="remark_hint" @error('admin_remark') aria-invalid="true" @enderror>{{ old('admin_remark', request('admin_remark')) }}</textarea>
            <small id="remark_hint" class="field-hint">Required when rejecting. A decision cannot be changed later.</small>
            <div class="form-footer">
                <a class="button secondary" href="{{ route('requests.index') }}">Cancel</a>
                <div class="decision-actions"><button class="button danger-outline" type="submit" name="decision" value="Rejected">Reject</button><button class="button" type="submit" name="decision" value="Approved" data-confirm="Approve request #{{ $record->record_id }}?" data-confirm-text="{{ $record->user->displayName() }} will be told {{ $record->equipment_name }} is ready to collect on {{ \Illuminate\Support\Carbon::parse($record->borrow_date)->format('j M Y') }}. This decision cannot be changed later.">Approve</button></div>
            </div>
        </form>
    </section>
</x-layout>
