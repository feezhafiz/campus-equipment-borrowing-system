@php($admin = auth()->user()->isAdmin())
<x-layout title="Equipment">
    @if ($admin)
        <x-slot:actions><a class="button" href="{{ route('equipment.create') }}"><x-icon name="plus" /> Add equipment</a></x-slot>
    @endif
    <section class="panel">
        <form class="filters" method="get" action="{{ route('equipment.index') }}">
            <div class="search"><x-icon name="search" /><label class="sr-only" for="q">Search</label><input id="q" name="q" type="search" maxlength="150" value="{{ $search }}" placeholder="Search equipment"></div>
            <label class="sr-only" for="category">Category</label>
            <select id="category" name="category" data-autosubmit>
                <option value="">All categories</option>
                @foreach ($categories as $option)
                    <option @selected($category === $option)>{{ $option }}</option>
                @endforeach
            </select>
            <button class="button secondary" type="submit">Search</button>
            @if ($search || $category)<a href="{{ route('equipment.index') }}">Clear</a>@endif
        </form>
        @if ($equipment->isEmpty())
            <div class="empty"><h3>No equipment found</h3><p>{{ $search || $category ? 'Try another search or category.' : 'Equipment will appear here once it is added.' }}</p></div>
        @else
            @if (! $admin)
                <ul class="cards">
                    @foreach ($equipment as $item)
                        <li>
                            <x-equipment-image :item="$item" />
                            <h2><a href="{{ route('equipment.show', $item) }}">{{ $item->name }}</a></h2>
                            <p class="muted">{{ $item->description ?: $item->category }}</p>
                            <div class="card-footer">@include('partials.stock')<a class="button secondary small" href="{{ route('requests.create', ['equipment' => $item->equipment_id]) }}" aria-label="Request {{ $item->name }}">Request</a></div>
                        </li>
                    @endforeach
                </ul>
            @else
            <div class="table-scroll"><table>
                <thead><tr><th>Equipment</th><th>Category</th><th>Available today</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                @foreach ($equipment as $item)
                    <tr>
                        <td class="item-name"><div class="with-icon"><x-equipment-image :item="$item" class="thumb" /><span><a class="item-link" href="{{ route('equipment.show', $item) }}">{{ $item->name }}</a>@if ($item->description)<small>{{ $item->description }}</small>@endif</span></div></td>
                        <td data-label="Category">{{ $item->category }}</td>
                        <td data-label="Available today">@if ($item->is_active) @include('partials.stock') @else <span class="badge inactive">Not offered</span> @endif</td>
                        <td class="row-action">
                            <a class="button secondary small" href="{{ route('equipment.edit', $item) }}" aria-label="Edit {{ $item->name }}">Edit</a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
            @endif
            {{ $equipment->links('partials.pagination') }}
        @endif
    </section>
</x-layout>
