<x-layout :title="'Delete request #'.$record->record_id.'?'" narrow>
    <x-slot:back><a href="{{ route('requests.show', $record->record_id) }}"><x-icon name="back" /> Request #{{ $record->record_id }}</a></x-slot>
    <section class="panel">
        <div class="notice warning">This request will be permanently deleted.</div>
        @include('partials.request-details')
        <form method="post" action="{{ route('requests.destroy', $record->record_id) }}">
            @csrf
            @method('DELETE')
            <div class="form-footer"><a class="button secondary" href="{{ route('requests.show', $record->record_id) }}">Cancel</a><button class="button danger" type="submit">Delete request</button></div>
        </form>
    </section>
</x-layout>
