<?php

namespace App\Http\Requests;

use App\Enums\CanvassRequestStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCanvassRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isMember();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $minimum = (int) config('canvass.min_stores', 3);
        $maximum = (int) config('canvass.max_stores', 5);

        return [
            'item_id' => [
                'required',
                'integer',
                Rule::exists('items', 'id')->where('is_active', true),
            ],
            'canvass_request_id' => [
                'nullable',
                'integer',
                Rule::exists('canvass_requests', 'id')->where(function ($query) {
                    $query->where('status', CanvassRequestStatus::Open->value)
                        ->where('item_id', $this->integer('item_id'));
                }),
            ],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'location_label' => ['nullable', 'string', 'max:255'],
            'quantity' => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'store_ids' => ['required', 'array', "min:{$minimum}", "max:{$maximum}"],
            'store_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('stores', 'id')->where('is_active', true),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $minimum = (int) config('canvass.min_stores', 3);
        $maximum = (int) config('canvass.max_stores', 5);

        return [
            'item_id.required' => 'Choose the item you want to canvass.',
            'canvass_request_id.exists' => 'That head request is closed or no longer matches this item.',
            'store_ids.required' => "Select at least {$minimum} nearby stores.",
            'store_ids.min' => "Select at least {$minimum} nearby stores.",
            'store_ids.max' => "You can select up to {$maximum} stores only.",
            'store_ids.*.distinct' => 'Each store may only be selected once.',
            'store_ids.*.exists' => 'One of the selected stores is no longer available.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'store_ids' => 'stores',
            'location_label' => 'location',
            'canvass_request_id' => 'head request',
        ];
    }
}
