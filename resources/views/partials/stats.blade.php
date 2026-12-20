{{-- Setiap kad membuka senarai permohonan dengan tapisan yang sama. --}}
<div class="stats">
    @foreach ([['Pending', 'pending', 'Waiting for approval'], ['Approved', 'approved', 'Approved'], ['Collected', 'loans', 'On loan'], ['Overdue', 'overdue', 'Overdue']] as [$filter, $key, $label])
        <a href="{{ route('requests.index', ['status' => $filter]) }}" @class(['alert' => $key === 'overdue' && $stats[$key] > 0])><span>{{ $label }}</span><strong>{{ $stats[$key] }}</strong></a>
    @endforeach
</div>
