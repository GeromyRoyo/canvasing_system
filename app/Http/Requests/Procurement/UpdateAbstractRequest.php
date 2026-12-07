<?php

namespace App\Http\Requests\Procurement;

use App\Support\Permissions;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAbstractRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(Permissions::ABSTRACTS_EDIT);
    }

    public function rules(): array
    {
        return [
            'selections' => ['required', 'array'],
            'selections.*' => ['integer', 'exists:quotation_items,id'],
            'award_type' => ['required', 'in:single,split'],
            'recommendation' => ['nullable', 'string', 'max:2000'],
            'justification' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
