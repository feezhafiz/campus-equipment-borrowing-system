<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Equipment extends Model
{
    protected $table = 'equipment';

    protected $primaryKey = 'equipment_id';

    protected $fillable = ['name', 'category', 'description', 'quantity', 'is_active', 'image_path'];

    protected $casts = ['quantity' => 'integer', 'is_active' => 'boolean'];

    public function imageUrl(): ?string
    {
        return $this->image_path ? asset($this->image_path) : null;
    }

    /** Padam fail yang dimuat naik sahaja; ilustrasi contoh dikongsi dan tidak disentuh. */
    public static function deleteUpload(?string $path): void
    {
        if ($path && str_starts_with($path, 'uploads/')) {
            Storage::disk('uploads')->delete(Str::after($path, 'uploads/'));
        }
    }

    public function borrowingRecords(): HasMany
    {
        return $this->hasMany(BorrowingRecord::class, 'equipment_id', 'equipment_id');
    }

    /** Pinjaman yang sedang menggunakan atau menempah unit. */
    public function activeBookings(): HasMany
    {
        return $this->hasMany(BorrowingRecord::class, 'equipment_id', 'equipment_id')
            ->whereIn('status', ['Approved', 'Collected']);
    }

    /** Bilangan unit paling banyak digunakan serentak pada mana-mana hari dalam tempoh ini. */
    public function peakBooked(string $from, string $to): int
    {
        $bookings = $this->activeBookings
            ->map(fn (BorrowingRecord $record) => [
                'start' => $record->borrow_date,
                // Barang lewat masih di luar, jadi unitnya kekal digunakan sehingga dipulangkan.
                'end' => $record->isOverdue() ? '9999-12-31' : $record->expected_return_date,
            ])
            ->filter(fn (array $booking) => $booking['start'] <= $to && $booking['end'] >= $from);

        // Penggunaan hanya meningkat pada hari pinjaman bermula, jadi cukup semak hari-hari itu.
        return (int) $bookings
            ->map(fn (array $booking) => max($booking['start'], $from))
            ->unique()
            ->map(fn (string $day) => $bookings->filter(fn (array $b) => $b['start'] <= $day && $b['end'] >= $day)->count())
            ->max();
    }

    public function availableBetween(string $from, string $to): int
    {
        return max(0, $this->quantity - $this->peakBooked($from, $to));
    }

    public function availableToday(): int
    {
        return $this->availableBetween(today()->toDateString(), today()->toDateString());
    }
}
