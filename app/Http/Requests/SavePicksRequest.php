<?php

namespace App\Http\Requests;

use App\Models\Bill;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use LogicException;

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
                Rule::exists('items', 'id')->where('bill_id', $this->bill()->id),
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

    /**
     * The bill whose items may be picked: found by the shared link
     * (/p/{bill}) or by the host's secret link (/kelola/{token}).
     */
    private function bill(): Bill
    {
        $bill = $this->route('bill');
        $hostToken = $this->route('token');

        return match (true) {
            $bill instanceof Bill => $bill,
            is_string($hostToken) => Bill::findByHostTokenOrFail($hostToken),
            default => throw new LogicException('SavePicksRequest needs a {bill} or {token} in the route.'),
        };
    }
}
