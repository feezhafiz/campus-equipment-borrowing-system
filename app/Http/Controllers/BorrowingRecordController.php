<?php

namespace App\Http\Controllers;

use App\Http\Requests\BorrowingRecordRequest;
use App\Models\BorrowingRecord;
use App\Models\Equipment;
use App\Notifications\RequestUpdated;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class BorrowingRecordController extends Controller
{
    public function index(Request $request)
    {
        $search = $this->filter($request, 'q');
        $status = $this->filter($request, 'status');
        // Status yang tidak dikenali diabaikan.
        $status = in_array($status, BorrowingRecord::FILTERS, true) ? $status : null;

        // Carian yang sama digunakan untuk senarai dan bilangan pada tab status.
        $base = fn () => BorrowingRecord::visibleTo($request->user())
            ->when($search, fn ($query) => $query->where(fn ($group) => $group
                ->where('equipment_name', 'like', "%{$search}%")
                ->orWhereHas('user', fn ($user) => $user
                    ->where('matric_staff_no', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%"))));

        $records = $base()->with('user')
            ->when($status === 'Overdue', fn ($query) => $query->overdue())
            ->when($status && $status !== 'Overdue', fn ($query) => $query->where('status', $status))
            ->orderByDesc('record_id')
            ->paginate(config('borrowing.per_page'))->withQueryString();

        $counts = $base()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->map(fn ($total) => (int) $total)->all();
        $counts['Overdue'] = $base()->overdue()->count();

        return view('requests.index', compact('records', 'search', 'status', 'counts'));
    }

    public function create(Request $request)
    {
        Gate::authorize('create', BorrowingRecord::class);

        return view('requests.create', [
            'record' => new BorrowingRecord([
                'equipment_id' => $request->integer('equipment') ?: null,
                // Tarikh daripada kalendar peralatan; nilai lain diabaikan.
                'borrow_date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $this->filter($request, 'from')) ? $this->filter($request, 'from') : null,
            ]),
            'equipment' => $this->equipmentOptions(),
        ]);
    }

    public function store(BorrowingRecordRequest $request)
    {
        Gate::authorize('create', BorrowingRecord::class);
        $record = new BorrowingRecord($request->validated());
        $record->equipment_name = $record->equipment->name;
        $record->user_id = $request->user()->user_id;
        $record->status = 'Pending';
        $record->save();

        return $this->showWithStatus($record, 'submitted. It is now waiting for approval.');
    }

    public function show(Request $request, int $record)
    {
        $record = BorrowingRecord::with(['user', 'equipment', 'processor', 'canceller'])->visibleTo($request->user())->findOrFail($record);

        return view('requests.show', compact('record'));
    }

    public function edit(Request $request, int $record)
    {
        $record = $this->ownPending($request, $record);

        return view('requests.edit', ['record' => $record, 'equipment' => $this->equipmentOptions()]);
    }

    public function update(BorrowingRecordRequest $request, int $record)
    {
        $item = DB::transaction(function () use ($request, $record) {
            $item = $this->ownPending($request, $record, true);
            $item->fill($request->validated());
            $item->equipment_name = $item->equipment->name;
            $item->save();

            return $item;
        });

        return $this->showWithStatus($item, 'updated.');
    }

    public function confirmDelete(Request $request, int $record)
    {
        return view('requests.delete', ['record' => $this->ownPending($request, $record)]);
    }

    public function destroy(Request $request, int $record)
    {
        DB::transaction(fn () => $this->ownPending($request, $record, true)->delete());

        return redirect()->route('requests.index')->with('status', "Request #{$record} deleted.");
    }

    public function review(Request $request, int $record)
    {
        return $this->reviewView($this->reviewable($request, $record));
    }

    public function process(Request $request, int $record)
    {
        abort_unless($request->user()->isAdmin(), 403);
        $data = $request->validate([
            'decision' => ['required', 'in:Approved,Rejected'],
            'version' => ['required', 'string'],
            'admin_remark' => ['nullable', 'required_if:decision,Rejected', 'string', 'max:500'],
        ], ['admin_remark.required_if' => 'Please give the student a reason for the rejection.']);

        return DB::transaction(function () use ($request, $record, $data) {
            $item = $this->reviewable($request, $record, true);
            if (! hash_equals($item->reviewVersion(), $data['version'])) {
                return $this->reviewView($item, 'The request changed. Review the latest details before deciding.');
            }
            if ($data['decision'] === 'Approved' && $problem = $this->approvalProblem($item)) {
                return $this->reviewView($item, $problem);
            }
            $item->status = $data['decision'];
            $item->admin_remark = $data['admin_remark'] ?? null;
            $item->processed_by = $request->user()->user_id;
            $item->processed_at = now();
            $item->save();
            $item->user->notify(new RequestUpdated($item));

            return $this->showWithStatus($item, strtolower($data['decision']).'.');
        });
    }

    public function cancel(Request $request, int $record)
    {
        $item = DB::transaction(function () use ($request, $record) {
            $item = BorrowingRecord::visibleTo($request->user())->lockForUpdate()->findOrFail($record);
            abort_unless($item->status === 'Approved', 409, 'Only an approved request that has not been collected can be cancelled.');
            Gate::authorize('cancel', $item);
            $item->status = 'Cancelled';
            $item->cancelled_by = $request->user()->user_id;
            $item->cancelled_at = now();
            $item->save();
            if ($request->user()->isAdmin()) {
                $item->user->notify(new RequestUpdated($item));
            }

            return $item;
        });

        return $this->showWithStatus($item, 'cancelled.');
    }

    public function collect(Request $request, int $record)
    {
        return $this->recordHandover($request, $record, function (BorrowingRecord $item) {
            abort_unless($item->canBeCollectedToday(), 409, 'Equipment can only be handed over for an approved request, during its borrowing dates.');
            $item->status = 'Collected';
            $item->collected_at = now();
        }, 'marked as collected.');
    }

    public function returned(Request $request, int $record)
    {
        abort_unless($request->user()->isAdmin(), 403);
        $data = $request->validate([
            'condition' => ['required', Rule::in(BorrowingRecord::CONDITIONS)],
            'return_note' => ['nullable', 'required_unless:condition,Good', 'string', 'max:500'],
        ], ['return_note.required_unless' => 'Please describe what is damaged or missing.']);

        return $this->recordHandover($request, $record, function (BorrowingRecord $item) use ($data) {
            abort_unless($item->status === 'Collected', 409, 'Only equipment that is on loan can be returned.');
            $item->status = 'Returned';
            $item->returned_at = now();
            $item->return_condition = $data['condition'];
            $item->return_note = $data['return_note'] ?? null;
            $item->user->notify(new RequestUpdated($item));
        }, 'marked as returned.');
    }

    private function recordHandover(Request $request, int $id, callable $change, string $message)
    {
        abort_unless($request->user()->isAdmin(), 403);
        $item = DB::transaction(function () use ($id, $change) {
            $item = BorrowingRecord::lockForUpdate()->findOrFail($id);
            $change($item);
            $item->save();

            return $item;
        });

        return $this->showWithStatus($item, $message);
    }

    private function ownPending(Request $request, int $id, bool $lock = false): BorrowingRecord
    {
        abort_unless($request->user()->isStudent(), 403);
        $record = BorrowingRecord::visibleTo($request->user())->when($lock, fn ($query) => $query->lockForUpdate())->findOrFail($id);
        abort_unless($record->status === 'Pending', 409, 'This request has already been processed and is read-only.');
        Gate::authorize('update', $record);

        return $record;
    }

    private function reviewable(Request $request, int $id, bool $lock = false): BorrowingRecord
    {
        abort_unless($request->user()->isAdmin(), 403);
        $record = BorrowingRecord::when($lock, fn ($query) => $query->lockForUpdate())->findOrFail($id);
        abort_unless($record->status === 'Pending', 409, 'This request has already been processed.');
        Gate::authorize('process', $record);

        return $record;
    }

    /**
     * Sebab permohonan tidak boleh diluluskan, atau null jika boleh.
     * Baris peralatan dikunci supaya dua admin tidak meluluskan unit terakhir serentak.
     */
    private function approvalProblem(BorrowingRecord $record): ?string
    {
        $equipment = Equipment::lockForUpdate()->find($record->equipment_id);

        return match (true) {
            ! $equipment?->is_active => 'This equipment is not available for borrowing. The request cannot be approved.',
            $record->datesHavePassed() => 'The requested dates have already passed. The request cannot be approved.',
            $equipment->availableBetween($record->borrow_date, $record->expected_return_date) < 1 => 'All units are already booked for these dates. The request cannot be approved.',
            default => null,
        };
    }

    private function reviewView(BorrowingRecord $record, ?string $errorMessage = null)
    {
        $record->load(['user', 'equipment']);
        $available = $record->equipment?->availableBetween($record->borrow_date, $record->expected_return_date);

        return response()->view('requests.review', compact('record', 'errorMessage', 'available'), $errorMessage ? 409 : 200);
    }

    private function showWithStatus(BorrowingRecord $record, string $message)
    {
        return redirect()->route('requests.show', $record->record_id)->with('status', "Request #{$record->record_id} {$message}");
    }

    private function equipmentOptions()
    {
        return Equipment::where('is_active', true)->orderBy('category')->orderBy('name')->get()->groupBy('category');
    }
}
