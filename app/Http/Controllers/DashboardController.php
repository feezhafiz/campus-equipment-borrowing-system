<?php

namespace App\Http\Controllers;

use App\Models\BorrowingRecord;
use App\Models\Equipment;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $records = fn () => BorrowingRecord::with('user')->visibleTo($user);
        $stats = [
            'pending' => $records()->where('status', 'Pending')->count(),
            'approved' => $records()->where('status', 'Approved')->count(),
            'loans' => $records()->where('status', 'Collected')->count(),
            'overdue' => $records()->overdue()->count(),
        ];

        if (! $user->isAdmin()) {
            // Permohonan terbuka dipaparkan sebagai tiket; yang sudah selesai sebagai sejarah ringkas.
            $open = ['Pending', 'Approved', 'Collected'];

            return view('dashboard.student', [
                'stats' => $stats,
                'hasRequests' => $records()->exists(),
                'tickets' => $records()->whereIn('status', $open)->orderBy('borrow_date')->orderBy('record_id')->get(),
                'history' => $records()->whereNotIn('status', $open)->orderByDesc('record_id')->limit(5)->get(),
            ]);
        }

        return view('dashboard.admin', [
            'stats' => $stats,
            // Permohonan paling lama menunggu didahulukan.
            'queue' => $records()->where('status', 'Pending')->orderBy('record_id')->limit(5)->get(),
            'due' => $records()->where('status', 'Collected')->orderBy('expected_return_date')->limit(5)->get(),
            'equipment' => Equipment::with('activeBookings')->where('is_active', true)->orderBy('name')->get()
                ->sortBy(fn (Equipment $item) => $item->availableToday() / $item->quantity)->take(5),
        ]);
    }
}
