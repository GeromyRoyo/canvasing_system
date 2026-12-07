<?php

namespace App\Http\Requests\Admin;

use App\Models\Store;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isHead();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Store|null $store */
        $store = $this->route('store');

        return [
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('stores', 'name')->ignore($store?->id ?? 0),
            ],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'contact_number' => ['nullable', 'string', 'max:30'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'latitude' => 'latitude (GPS)',
            'longitude' => 'longitude (GPS)',
            'contact_number' => 'contact number',
            'is_active' => 'store status',
        ];
    }
}
