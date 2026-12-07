<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePricesRequest extends FormRequest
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
            'prices' => ['required', 'array'],
            'prices.*' => ['array'],
            'prices.*.price' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'prices.*.available' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'prices.*.price.numeric' => 'Prices must be valid numbers.',
            'prices.*.price.min' => 'Prices cannot be negative.',
        ];
    }
}
