<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'matric_staff_no' => ['required', 'string', 'max:50', Rule::unique('users', 'matric_staff_no')->ignore($this->route('user'), 'user_id')],
            'role' => ['required', Rule::in(User::ROLES)],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['matric_staff_no' => 'matric / staff no.'];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $account = $this->route('user');
            if (! $account || $validator->errors()->isNotEmpty()) {
                return;
            }
            // Admin tidak boleh mengunci dirinya sendiri, jadi sentiasa ada sekurang-kurangnya seorang admin.
            if ($account->is($this->user()) && ($this->input('role') !== 'Administrator' || ! $this->boolean('is_active'))) {
                $validator->errors()->add('role', 'You cannot remove your own administrator access or deactivate your own account.');
            }
            if ($this->input('role') !== $account->role && $account->borrowingRecords()->exists()) {
                $validator->errors()->add('role', 'The role cannot be changed because this account has borrowing records.');
            }
        }];
    }
}
