<?php

namespace App\Http\Requests\Procurement;

use App\Support\Permissions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(Permissions::SUPPLIERS_EDIT);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $supplierId = $this->route('supplier')?->id;

        return [
            'business_name' => [
                'required', 'string', 'max:255',
                Rule::unique('suppliers', 'business_name')->ignore($supplierId),
            ],
            'trade_name' => ['nullable', 'string', 'max:255'],
            'registration_no' => [
                'nullable', 'string', 'max:100',
                Rule::unique('suppliers', 'registration_no')->ignore($supplierId),
            ],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:supplier_categories,id'],
            'documents' => ['nullable', 'array'],
            'documents.*.type' => ['required_with:documents.*.file', 'string', 'max:50'],
            'documents.*.file' => ['required_with:documents.*.type', 'file', 'mimes:pdf,jpeg,jpg,png', 'max:5120'],
        ];
    }
}
