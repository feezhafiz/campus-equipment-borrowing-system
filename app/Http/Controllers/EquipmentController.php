<?php

namespace App\Http\Controllers;

use App\Http\Requests\EquipmentRequest;
use App\Models\Equipment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class EquipmentController extends Controller
{
    public function index(Request $request)
    {
        $search = $this->filter($request, 'q');
        $category = $this->filter($request, 'category');
        // Pelajar hanya melihat peralatan yang masih ditawarkan.
        $visible = fn () => Equipment::query()->when(! $request->user()->isAdmin(), fn ($query) => $query->where('is_active', true));

        return view('equipment.index', [
            'equipment' => $visible()->with('activeBookings')
                ->when($search, fn ($query) => $query->where('name', 'like', "%{$search}%"))
                ->when($category, fn ($query) => $query->where('category', $category))
                ->orderBy('name')->paginate(config($request->user()->isAdmin() ? 'borrowing.per_page' : 'borrowing.cards_per_page'))->withQueryString(),
            'categories' => $visible()->distinct()->orderBy('category')->pluck('category'),
            'search' => $search,
            'category' => $category,
        ]);
    }

    public function create()
    {
        Gate::authorize('manage', Equipment::class);

        return view('equipment.form', ['equipment' => new Equipment(['quantity' => 1, 'is_active' => true]), 'categories' => $this->categories()]);
    }

    public function store(EquipmentRequest $request)
    {
        $equipment = Equipment::create([...$request->details(), ...$this->uploadedImage($request)]);

        return redirect()->route('equipment.index')->with('status', "{$equipment->name} added to the inventory.");
    }

    /** Butiran peralatan dengan kalendar unit yang tersedia bagi sebulan. */
    public function show(Request $request, Equipment $equipment)
    {
        $admin = $request->user()->isAdmin();
        abort_unless($admin || $equipment->is_active, 404);
        $first = today()->startOfMonth();
        $last = $first->copy()->addMonths(6);
        $month = $this->filter($request, 'month');
        $month = $month && Carbon::canBeCreatedFromFormat($month, 'Y-m') ? Carbon::createFromFormat('!Y-m', $month) : $first->copy();
        // Bulan lampau atau terlalu jauh dibawa ke bulan terdekat yang dibenarkan.
        $month = $month->lt($first) ? $first->copy() : ($month->gt($last) ? $last->copy() : $month);

        $days = [];
        for ($day = $month->copy(); $day->month === $month->month; $day->addDay()) {
            $date = $day->toDateString();
            $days[] = ['date' => $date, 'day' => $day->day, 'label' => $day->format('l, j F'), 'free' => $date < today()->toDateString() ? null : $equipment->availableBetween($date, $date)];
        }

        return view('equipment.show', [
            'equipment' => $equipment,
            'month' => $month,
            'days' => $days,
            'previous' => $month->gt($first) ? $month->copy()->subMonth()->format('Y-m') : null,
            'next' => $month->lt($last) ? $month->copy()->addMonth()->format('Y-m') : null,
            'bookings' => $admin ? $equipment->activeBookings()->with('user')->where(fn ($query) => $query
                ->where('status', 'Collected')->orWhere('expected_return_date', '>=', today()->toDateString()))
                ->orderBy('borrow_date')->limit(20)->get() : collect(),
        ]);
    }

    public function edit(Equipment $equipment)
    {
        Gate::authorize('manage', Equipment::class);

        return view('equipment.form', ['equipment' => $equipment, 'deletable' => ! $equipment->borrowingRecords()->exists(), 'categories' => $this->categories()]);
    }

    public function update(EquipmentRequest $request, Equipment $equipment)
    {
        $oldImage = DB::transaction(function () use ($request, $equipment) {
            $item = Equipment::lockForUpdate()->findOrFail($equipment->equipment_id);
            $booked = $item->peakBooked(today()->toDateString(), '9999-12-31');
            // Hanya semak apabila kuantiti dikurangkan, supaya data lama masih boleh diedit.
            if ($request->integer('quantity') < $item->quantity && $request->integer('quantity') < $booked) {
                throw ValidationException::withMessages(['quantity' => "{$booked} unit(s) are already on loan or booked. The quantity cannot be lower than that."]);
            }
            $oldImage = $item->image_path;
            $item->update([...$request->details(), ...$this->uploadedImage($request)]);

            return $item->wasChanged('image_path') ? $oldImage : null;
        });
        Equipment::deleteUpload($oldImage);

        return redirect()->route('equipment.index')->with('status', "{$request->validated('name')} updated.");
    }

    public function destroy(Equipment $equipment)
    {
        Gate::authorize('manage', Equipment::class);
        abort_if($equipment->borrowingRecords()->exists(), 409, 'This equipment has borrowing history, so it can only be withdrawn from students.');
        $equipment->delete();
        Equipment::deleteUpload($equipment->image_path);

        return redirect()->route('equipment.index')->with('status', "{$equipment->name} deleted.");
    }

    /** Dipanggil oleh borang permohonan untuk memaparkan stok sebelum dihantar. */
    public function availability(Request $request, Equipment $equipment)
    {
        abort_unless($equipment->is_active, 404);
        $dates = $request->validate([
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        return response()->json([
            'available' => $equipment->availableBetween($dates['from'], $dates['to']),
            'quantity' => $equipment->quantity,
        ]);
    }

    /** Nilai image_path baharu, atau array kosong jika gambar tidak berubah. */
    private function uploadedImage(EquipmentRequest $request): array
    {
        if ($request->hasFile('image')) {
            return ['image_path' => 'uploads/'.$request->file('image')->store('equipment', 'uploads')];
        }

        return $request->boolean('remove_image') ? ['image_path' => null] : [];
    }

    private function categories()
    {
        return Equipment::distinct()->orderBy('category')->pluck('category');
    }
}
