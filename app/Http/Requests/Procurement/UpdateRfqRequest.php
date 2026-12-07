<?php

namespace App\Http\Requests\Procurement;

use App\Support\Permissions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRfqRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(Permissions::RFQS_EDIT);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'supplier_ids' => ['required', 'array', 'min:1'],
            'supplier_ids.*' => [
                'integer',
                Rule::exists('suppliers', 'id')->where(fn ($query) => $query
                    ->where('status', 'active')
                    ->where('accreditation_status', 'accredited')),
            ],
            'rfq_date' => ['required', 'date'],
            'deadline' => ['required', 'date', 'after:rfq_date'],
            'delivery_requirements' => ['nullable', 'string', 'max:1000'],
            'payment_terms' => ['nullable', 'string', 'max:255'],
        ];
    }
}
