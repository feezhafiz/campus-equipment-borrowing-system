@props(['value', 'time' => false])
@if ($value)
<time datetime="{{ $value }}">{{ \Illuminate\Support\Carbon::parse($value)->format($time ? 'j M Y, g:i A' : 'j M Y') }}</time>
@else
<span class="muted">&ndash;</span>
@endif
