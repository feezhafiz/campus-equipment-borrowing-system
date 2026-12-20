@php($free = $item->availableToday())
<span @class(['stock', 'none' => $free === 0])><span>{{ $free }} of {{ $item->quantity }} free</span><span class="bar" aria-hidden="true"><i style="width: {{ round($free / $item->quantity * 100) }}%"></i></span></span>
