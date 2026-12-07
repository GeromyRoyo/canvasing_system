<?php

namespace App\Http\Requests\Procurement;

use App\Support\Permissions;
use Illuminate\Foundation\Http\FormRequest;

class GeneratePurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(Permissions::PURCHASE_ORDERS_CREATE);
    }

    public function rules(): array
    {
        return [
            'abstract_id' => ['required', 'integer', 'exists:abstracts_of_canvass,id'],
        ];
    }
}
