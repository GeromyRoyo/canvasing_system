<?php

namespace App\Http\Requests\Procurement;

use App\Http\Requests\Procurement\Concerns\QuotationRules;
use App\Support\Permissions;
use Illuminate\Foundation\Http\FormRequest;

class UpdateQuotationRequest extends FormRequest
{
    use QuotationRules;

    public function authorize(): bool
    {
        return (bool) $this->user()?->can(Permissions::QUOTATIONS_EDIT);
    }

    public function rules(): array
    {
        return $this->quotationRules();
    }
}
