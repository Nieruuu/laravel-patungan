<?php

namespace App\Http\Requests;

use App\Support\BillFromRoute;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePicksRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // An empty list is fine: it means "I picked nothing".
            'item_ids' => ['present', 'array'],
            'item_ids.*' => [
                'integer',
                'distinct',
                // Only items on this bill, never someone else's.
                Rule::exists('items', 'id')->where('bill_id', BillFromRoute::of($this)->id),
            ],
        ];
    }

    /**
     * @return list<int>
     */
    public function itemIds(): array
    {
        return array_map(intval(...), array_values($this->array('item_ids')));
    }
}
