<x-layout :title="'Edit request #'.$record->record_id" narrow>
    <x-slot:back><a href="{{ route('requests.show', $record->record_id) }}"><x-icon name="back" /> Request #{{ $record->record_id }}</a></x-slot>
    <section class="panel">
        <form method="post" action="{{ route('requests.update', $record->record_id) }}">
            @csrf
            @method('PUT')
            @include('requests.fields')
            <div class="form-footer"><a class="button secondary" href="{{ route('requests.show', $record->record_id) }}">Cancel</a><button class="button" type="submit">Save changes</button></div>
        </form>
    </section>
</x-layout>
