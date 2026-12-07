<?php

namespace App\Http\Requests\Procurement\Concerns;

trait QuotationRules
{
    /**
     * @return array<string, mixed>
     */
    protected function quotationRules(): array
    {
        return [
            'delivery_fee' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'discount_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'lead_time_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'payment_terms' => ['nullable', 'string', 'max:255'],
            'validity_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.rfq_item_id' => ['required', 'integer', 'exists:rfq_items,id'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'items.*.quantity' => ['required', 'numeric', 'min:0', 'max:100000'],
            'items.*.tax_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'items.*.specs_offered' => ['nullable', 'string', 'max:1000'],
            'items.*.is_compliant' => ['nullable', 'boolean'],
            'items.*.notes' => ['nullable', 'string', 'max:1000'],
            'documents' => ['nullable', 'array'],
            'documents.*.type' => ['required_with:documents.*.file', 'string', 'max:50'],
            'documents.*.file' => ['required_with:documents.*.type', 'file', 'mimes:pdf,jpeg,jpg,png', 'max:5120'],
        ];
    }
}
