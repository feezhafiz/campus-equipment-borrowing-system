<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class BorrowingRecord extends Model
{
    /** Pilihan tapisan; Overdue dikira daripada tarikh, bukan disimpan dalam database. */
    public const FILTERS = ['Pending', 'Approved', 'Collected', 'Overdue', 'Returned', 'Rejected', 'Cancelled'];

    public const CONDITIONS = ['Good', 'Damaged', 'Incomplete'];

    protected $primaryKey = 'record_id';

    protected $fillable = ['equipment_id', 'borrow_date', 'expected_return_date', 'purpose'];

    protected $casts = [
        'processed_at' => 'datetime',
        'collected_at' => 'datetime',
        'returned_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id', 'equipment_id');
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by', 'user_id');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by', 'user_id');
    }

    /** Pelajar hanya melihat rekod sendiri; admin melihat semua. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->when(! $user->isAdmin(), fn (Builder $q) => $q->where('user_id', $user->user_id));
    }

    public function scopeOverdue(Builder $query): void
    {
        $query->where('status', 'Collected')->where('expected_return_date', '<', today()->toDateString());
    }

    public function isOverdue(): bool
    {
        return $this->status === 'Collected' && $this->expected_return_date < today()->toDateString();
    }

    public function datesHavePassed(): bool
    {
        return $this->expected_return_date < today()->toDateString();
    }

    public function canBeCollectedToday(): bool
    {
        return $this->status === 'Approved'
            && $this->borrow_date <= today()->toDateString()
            && ! $this->datesHavePassed();
    }

    public function statusLabel(): string
    {
        return match (true) {
            $this->isOverdue() => 'Overdue',
            $this->status === 'Collected' => 'On loan',
            default => $this->status,
        };
    }

    /** Baki masa untuk barang yang sedang dipinjam. */
    public function dueText(): ?string
    {
        if ($this->status !== 'Collected') {
            return null;
        }
        $days = (int) round(today()->diffInDays(Carbon::parse($this->expected_return_date)));

        return match (true) {
            $days < 0 => abs($days).' '.Str::plural('day', abs($days)).' late',
            $days === 0 => 'Due today',
            $days === 1 => 'Due tomorrow',
            default => "Due in {$days} days",
        };
    }

    public function reviewVersion(): string
    {
        $fields = ['record_id', 'user_id', 'equipment_id', 'equipment_name', 'borrow_date', 'expected_return_date', 'purpose', 'status'];
        $values = [];
        foreach ($fields as $field) {
            $values[$field] = (string) $this->getAttribute($field);
        }

        return hash_hmac('sha256', json_encode($values, JSON_THROW_ON_ERROR), config('app.key'));
    }
}
