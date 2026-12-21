<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLES = ['Student', 'Administrator'];

    protected $primaryKey = 'user_id';

    public $timestamps = false;

    protected $fillable = ['matric_staff_no', 'name', 'password_hash', 'role', 'is_active', 'must_change_password'];

    protected $attributes = ['is_active' => true, 'must_change_password' => false];

    protected $casts = ['is_active' => 'boolean', 'must_change_password' => 'boolean'];

    protected $hidden = ['password_hash'];

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function borrowingRecords(): HasMany
    {
        return $this->hasMany(BorrowingRecord::class, 'user_id', 'user_id');
    }

    public function isStudent(): bool
    {
        return $this->role === 'Student';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'Administrator';
    }

    /** Nama untuk paparan; akaun lama mungkin belum ada nama. */
    public function displayName(): string
    {
        return $this->name ?: $this->matric_staff_no;
    }

    /** Matric / staff no. untuk baris kedua, hanya jika nama sudah dipaparkan di atas. */
    public function secondaryId(): ?string
    {
        return $this->name ? $this->matric_staff_no : null;
    }
}
