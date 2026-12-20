<?php

namespace App\Http\Controllers;

use App\Models\BorrowingRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        [$from, $to] = $this->period($request);
        $records = $this->records($from, $to)->get();
        $loans = $records->whereIn('status', ['Collected', 'Returned']);
        $returned = $records->where('status', 'Returned')->whereNotNull('returned_at');
        $onTime = $returned->filter(fn ($record) => $record->returned_at->toDateString() <= $record->expected_return_date);

        $months = [];
        for ($month = Carbon::parse($from)->startOfMonth(); $month->toDateString() <= $to; $month->addMonth()) {
            $months[$month->format('Y-m')] = ['label' => $month->format('M'), 'title' => $month->format('F Y'), 'loans' => 0];
        }
        foreach ($loans as $record) {
            $months[substr($record->borrow_date, 0, 7)]['loans']++;
        }

        return view('reports.index', [
            'from' => $from,
            'to' => $to,
            'total' => $records->count(),
            'loans' => $loans->count(),
            'onTime' => $returned->isEmpty() ? null : (int) round($onTime->count() / $returned->count() * 100),
            'problems' => $records->whereIn('return_condition', ['Damaged', 'Incomplete'])->values(),
            'months' => array_values($months),
            'popular' => $loans->countBy('equipment_name')->sortDesc()->take(8),
        ]);
    }

    public function export(Request $request)
    {
        [$from, $to] = $this->period($request);

        return response()->streamDownload(function () use ($from, $to) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF"); // Supaya Excel membaca UTF-8 dengan betul.
            fputcsv($file, ['Request', 'Matric No.', 'Name', 'Equipment', 'Borrow date', 'Return by', 'Status', 'Collected', 'Returned', 'Condition', 'Return note', 'Purpose'], escape: '');
            foreach ($this->records($from, $to)->with('user')->lazy() as $record) {
                fputcsv($file, array_map($this->safeCell(...), [
                    $record->record_id, $record->user->matric_staff_no, $record->user->name, $record->equipment_name,
                    $record->borrow_date, $record->expected_return_date, $record->statusLabel(),
                    $record->collected_at?->format('Y-m-d H:i'), $record->returned_at?->format('Y-m-d H:i'),
                    $record->return_condition, $record->return_note, $record->purpose,
                ]), escape: '');
            }
            fclose($file);
        }, "borrowing-report-{$from}-to-{$to}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function records(string $from, string $to)
    {
        return BorrowingRecord::whereBetween('borrow_date', [$from, $to])->orderBy('record_id');
    }

    /** Teks daripada pengguna yang bermula seperti formula boleh dijalankan oleh Excel; jadikannya teks biasa. */
    private function safeCell(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }

    /** Tempoh laporan; lalai 6 bulan terkini, dan paling lama 24 bulan. */
    private function period(Request $request): array
    {
        $date = function (string $key, Carbon $default) use ($request) {
            $value = $this->filter($request, $key);

            return $value && Carbon::canBeCreatedFromFormat($value, 'Y-m-d') ? Carbon::createFromFormat('!Y-m-d', $value) : $default;
        };
        $from = $date('from', today()->startOfMonth()->subMonths(5));
        $to = $date('to', today()->endOfMonth());
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }
        $earliest = $to->copy()->subMonthsNoOverflow(24);

        return [($from->lt($earliest) ? $earliest : $from)->toDateString(), $to->toDateString()];
    }
}
