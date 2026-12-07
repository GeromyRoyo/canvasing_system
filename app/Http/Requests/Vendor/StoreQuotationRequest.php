<?php

namespace App\Http\Requests\Vendor;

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

    public function rules(): array
    {
        return $this->quotationRules();
    }
}
