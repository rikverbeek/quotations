<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRequestForQuotationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // anonymous + authenticated allowed
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.product_id' => ['required', 'integer'],
            'lines.*.quantity' => ['required', 'integer', 'min:1'],
            'lines.*.comment' => ['nullable', 'string', 'max:2000'],
            'contact' => ['required', 'array'],
            'contact.email_address' => ['required', 'email'],
            'contact.first_name' => ['nullable', 'string', 'max:255'],
            'contact.last_name' => ['nullable', 'string', 'max:255'],
            'contact.company_name' => ['nullable', 'string', 'max:255'],
            'contact.phone_number' => ['nullable', 'string', 'max:64'],
            'customer_id' => ['nullable', 'integer'],
            'language_id' => ['nullable', 'integer'],
            'currency_id' => ['nullable', 'integer'],
            'market_id' => ['nullable', 'integer'],
            'note' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
