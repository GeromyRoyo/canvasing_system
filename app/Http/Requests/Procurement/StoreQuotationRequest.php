<?php

namespace App\Http\Requests\Procurement;

use App\Http\Requests\Procurement\Concerns\QuotationRules;
use App\Support\Permissions;
use Illuminate\Foundation\Http\FormRequest;

class StoreQuotationRequest extends FormRequest
{
    use QuotationRules;

    public function authorize(): bool
    {
        return (bool) $this->user()?->can(Permissions::QUOTATIONS_CREATE);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge([
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
        ], $this->quotationRules());
    }
}
