@props(['record'])
<span class="badge {{ Str::slug($record->statusLabel()) }}">{{ $record->statusLabel() }}</span>
