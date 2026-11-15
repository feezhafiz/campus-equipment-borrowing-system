<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
class BorrowingRecordRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->role === 'Student'; }
    public function rules(): array {
        return [
            'equipment_name' => ['required', 'string', 'max:150'],
            'borrow_date' => ['required', 'date_format:Y-m-d'],
            'expected_return_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:borrow_date'],
            'purpose' => ['required', 'string', 'max:2000'],
        ];
    }
}
