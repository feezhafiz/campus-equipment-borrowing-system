@php($admin = auth()->user()->isAdmin())
<div class="table-scroll">
<table>
    <thead><tr><th>Request</th>@if ($admin)<th>Student</th>@endif<th>Equipment</th><th>Borrow</th><th>Return by</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>
    @foreach ($records as $record)
        <tr>
            <td><a class="record-id" href="{{ route('requests.show', $record->record_id) }}">#{{ $record->record_id }}</a></td>
            @if ($admin)<td data-label="Student"><span>{{ $record->user->displayName() }}@if ($record->user->secondaryId())<small>{{ $record->user->secondaryId() }}</small>@endif</span></td>@endif
            <td class="item-name">{{ $record->equipment_name }}</td>
            <td class="nowrap" data-label="Borrow"><x-date :value="$record->borrow_date" /></td>
            <td class="nowrap" data-label="Return by"><span><x-date :value="$record->expected_return_date" />@if ($record->dueText())<small @class(['late' => $record->isOverdue()])>{{ $record->dueText() }}</small>@endif</span></td>
            <td data-label="Status"><x-status :record="$record" /></td>
            <td class="row-action">
                @can('process', $record)
                    <a class="button secondary small" href="{{ route('requests.review', $record->record_id) }}" aria-label="Review request #{{ $record->record_id }}">Review</a>
                @else
                    <a class="button secondary small" href="{{ route('requests.show', $record->record_id) }}" aria-label="View request #{{ $record->record_id }}">View</a>
                @endcan
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>
