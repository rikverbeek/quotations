<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateQuotationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // policy gate enforced in controller / service.
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'lines' => ['sometimes', 'array'],
            'lines.*.id' => ['nullable', 'integer'],
            'lines.*.product_id' => ['required_with:lines', 'integer'],
            'lines.*.quantity' => ['required_with:lines', 'integer', 'min:1'],
            'lines.*.price' => ['nullable', 'numeric', 'min:0'],
            'lines.*.discount_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
            'lines.*.comment' => ['nullable', 'string', 'max:2000'],
            'expires_at' => ['nullable', 'date'],
            'currency_id' => ['nullable', 'integer'],
            'note' => ['nullable', 'string', 'max:5000'],
            'status' => ['nullable', Rule::in(['draft', 'published', 'withdrawn'])],
        ];
    }
}
