<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePaymentInfoRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Free text such as "BCA 1234567890 a.n. Ani". Empty clears it.
            'payment_info' => ['nullable', 'string', 'max:500'],
        ];
    }
}
