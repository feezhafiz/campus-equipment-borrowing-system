<?php

namespace App\Http\Requests;

use App\Models\Equipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class BorrowingRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isStudent();
    }

    public function rules(): array
    {
        return [
            'equipment_id' => ['required', 'integer', Rule::exists('equipment', 'equipment_id')->where('is_active', true)],
            'borrow_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'expected_return_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:borrow_date'],
            'purpose' => ['required', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'equipment_id.required' => 'Please choose the equipment you need.',
            'equipment_id.exists' => 'The selected equipment is no longer available for borrowing.',
            'borrow_date.after_or_equal' => 'The borrowing date cannot be in the past.',
            'expected_return_date.after_or_equal' => 'The return date cannot be earlier than the borrowing date.',
        ];
    }

    /** Semakan yang memerlukan semua medan sah dahulu: tempoh dan stok. */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $from = $this->input('borrow_date');
            $to = $this->input('expected_return_date');
            $maxDays = config('borrowing.max_days');

            if ($to > Carbon::parse($from)->addDays($maxDays)->toDateString()) {
                $validator->errors()->add('expected_return_date', "Equipment can be borrowed for up to {$maxDays} days.");

                return;
            }
            if (Equipment::findOrFail($this->input('equipment_id'))->availableBetween($from, $to) < 1) {
                $validator->errors()->add('equipment_id', 'This equipment is fully booked for the selected dates. Try other dates or another item.');
            }
        }];
    }
}
