<x-layout :title="'Review request #'.$record->record_id" narrow>
    <x-slot:back><a href="{{ route('requests.index') }}"><x-icon name="back" /> Borrowing requests</a></x-slot>
    <x-slot:actions><x-status :record="$record" /></x-slot>

    @if ($errorMessage)<div class="notice error" role="alert">{{ $errorMessage }}</div>@endif
    <section class="panel">
        @include('partials.request-details')
        @if ($record->equipment)
            <p @class(['availability', 'none' => $available === 0])><strong>{{ $available }} of {{ $record->equipment->quantity }}</strong> {{ Str::plural('unit', $record->equipment->quantity) }} free for these dates</p>
        @endif
        <form method="post" action="{{ route('requests.process', $record->record_id) }}">
            @csrf
            <input type="hidden" name="version" value="{{ $record->reviewVersion() }}">
            <label for="admin_remark">Note to student</label>
            <textarea id="admin_remark" name="admin_remark" rows="3" maxlength="500" aria-describedby="remark_hint" @error('admin_remark') aria-invalid="true" @enderror>{{ old('admin_remark', request('admin_remark')) }}</textarea>
            <small id="remark_hint" class="field-hint">Required when rejecting. A decision cannot be changed later.</small>
            <div class="form-footer">
                <a class="button secondary" href="{{ route('requests.index') }}">Cancel</a>
                <div class="decision-actions"><button class="button danger-outline" type="submit" name="decision" value="Rejected">Reject</button><button class="button" type="submit" name="decision" value="Approved">Approve</button></div>
            </div>
        </form>
    </section>
</x-layout>
