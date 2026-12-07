<?php

namespace App\Http\Requests\Procurement;

use App\Support\Permissions;
use Illuminate\Foundation\Http\FormRequest;

class GenerateAbstractRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(Permissions::ABSTRACTS_CREATE);
    }

    public function rules(): array
    {
        return [
            'rfq_id' => ['required', 'integer', 'exists:rfqs,id'],
            'sole_source_justification' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
