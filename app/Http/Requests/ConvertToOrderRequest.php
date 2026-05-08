<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConvertToOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'shipping_address_id' => ['nullable', 'integer'],
            'billing_address_id' => ['nullable', 'integer'],
            'payment_method' => ['nullable', 'string', 'max:64'],
            'shipping_method' => ['nullable', 'string', 'max:64'],
            'customer_note' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
