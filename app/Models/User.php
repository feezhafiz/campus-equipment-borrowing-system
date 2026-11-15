<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
class User extends Authenticatable
{
    use HasFactory, Notifiable;
    protected $primaryKey = 'user_id';
    public $timestamps = false;
    protected $fillable = ['matric_staff_no', 'password_hash', 'role'];
    protected $hidden = ['password_hash'];
    public function getAuthPasswordName(): string { return 'password_hash'; }
    public function borrowingRecords(): HasMany { return $this->hasMany(BorrowingRecord::class, 'user_id', 'user_id'); }
}
