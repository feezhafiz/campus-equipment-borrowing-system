<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Edit request #{{ $record->record_id }} | Campus Equipment</title><link rel="stylesheet" href="{{ asset('style.css') }}"><script src="{{ asset('script.js') }}" defer></script></head><body>
<header class="topbar"><a class="brand" href="{{ route('dashboard') }}"><span class="brand-icon">CE</span> CAMPUS EQUIPMENT</a><span class="muted">{{ auth()->user()->matric_staff_no }}</span></header>
<main class="workspace narrow"><a class="back-link" href="{{ route('dashboard') }}">&larr; Back to dashboard</a><div class="page-heading"><div><h1>Edit request #{{ $record->record_id }}</h1></div><span class="badge pending">Pending</span></div>
@if ($errors->any())<div class="notice error" role="alert"><strong>Please check your changes:</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<section class="panel"><form method="post" action="{{ route('requests.update', $record->record_id) }}">@method('PUT')
@csrf<input type="hidden" name="record_id" value="{{ $record->record_id }}">@include('requests.fields')<div class="form-footer"><a class="button secondary" href="{{ route('dashboard') }}">Cancel</a><button class="button" type="submit">Save changes</button></div></form></section>
</main></body></html>
