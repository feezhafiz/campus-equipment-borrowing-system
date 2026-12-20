<x-layout title="New request" narrow>
    <x-slot:back><a href="{{ route('requests.index') }}"><x-icon name="back" /> My requests</a></x-slot>
    <section class="panel">
        <form method="post" action="{{ route('requests.store') }}">
            @csrf
            @include('requests.fields')
            <div class="form-footer"><a class="button secondary" href="{{ route('requests.index') }}">Cancel</a><button class="button" type="submit">Submit request</button></div>
        </form>
    </section>
</x-layout>
