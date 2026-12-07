<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCanvassRequestRequest extends FormRequest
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
        return [
            'item_id' => [
                'required',
                'integer',
                Rule::exists('items', 'id')->where('is_active', true),
            ],
            'min_price' => ['required', 'numeric', 'min:0.01', 'max:9999999'],
            'quantity' => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'item_id.required' => 'Choose the item members should canvass.',
            'item_id.exists' => 'That item is no longer active in the catalog.',
            'min_price.required' => 'Enter the minimum price for this request.',
            'min_price.min' => 'The minimum price must be at least 0.01.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'item_id' => 'item',
            'min_price' => 'minimum price',
        ];
    }
}
