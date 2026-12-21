@php($free = $item->availableToday())
{{-- Sedikit = kurang separuh unit masih ada. --}}
<span @class(['stock', 'none' => $free === 0, 'short' => $free > 0 && $free < $item->quantity / 2])><span>{{ $free }} of {{ $item->quantity }} free</span><span class="bar" aria-hidden="true"><i style="width: {{ round($free / $item->quantity * 100) }}%"></i></span></span>
