<?php

namespace App\Http\Requests\Admin;

use App\Models\Item;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ItemRequest extends FormRequest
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
        /** @var Item|null $item */
        $item = $this->route('item');

        return [
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('items', 'name')->ignore($item?->id ?? 0),
            ],
            'sku' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('items', 'sku')->ignore($item?->id ?? 0),
            ],
            'unit' => ['required', 'string', 'max:20'],
            'category' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'sku' => 'SKU / item code',
            'unit' => 'unit of measure',
            'is_active' => 'item status',
        ];
    }
}
