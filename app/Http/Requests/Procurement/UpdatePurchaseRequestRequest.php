<?php

namespace App\Http\Requests\Procurement;

use App\Support\Permissions;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePurchaseRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(Permissions::PURCHASE_REQUESTS_EDIT);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'budget_id' => ['nullable', 'integer', 'exists:budgets,id'],
            'required_date' => ['nullable', 'date', 'after_or_equal:today'],
            'purpose' => ['required', 'string', 'max:255'],
            'justification' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['nullable', 'integer', 'exists:purchase_request_items,id'],
            'items.*.item_name' => ['required', 'string', 'max:255'],
            'items.*.category' => ['nullable', 'string', 'max:100'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'items.*.unit' => ['required', 'string', 'max:30'],
            'items.*.specifications' => ['nullable', 'string', 'max:1000'],
            'items.*.estimated_unit_price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'items.*.notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
