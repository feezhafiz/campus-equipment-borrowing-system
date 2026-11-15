<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class BorrowingRecord extends Model
{
    protected $primaryKey = 'record_id';
    public $timestamps = false;
    protected $fillable = ['equipment_name', 'borrow_date', 'expected_return_date', 'purpose'];
    public function user(): BelongsTo { return $this->belongsTo(User::class, 'user_id', 'user_id'); }
    public function reviewVersion(): string {
        $fields = ['record_id', 'user_id', 'equipment_name', 'borrow_date', 'expected_return_date', 'purpose', 'status'];
        $values = [];
        foreach ($fields as $field) { $values[$field] = (string) $this->getAttribute($field); }
        return hash_hmac('sha256', json_encode($values, JSON_THROW_ON_ERROR), config('app.key'));
    }
}
