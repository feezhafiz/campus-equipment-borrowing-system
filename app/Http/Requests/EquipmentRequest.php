<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EquipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150', Rule::unique('equipment', 'name')->ignore($this->route('equipment'), 'equipment_id')],
            'category' => ['required', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:500'],
            'quantity' => ['required', 'integer', 'min:1', 'max:9999'],
            'is_active' => ['required', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'image.image' => 'The picture must be a JPG, PNG or WebP file.',
            'image.mimes' => 'The picture must be a JPG, PNG or WebP file.',
            'image.max' => 'The picture must be 2 MB or smaller.',
        ];
    }

    /** Medan jadual sahaja; fail gambar diuruskan oleh controller. */
    public function details(): array
    {
        return $this->safe()->except(['image', 'remove_image']);
    }
}
