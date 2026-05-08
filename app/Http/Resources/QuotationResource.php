<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Quotation
 */
class QuotationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'status' => $this->status,
            'customer_id' => $this->customer_id,
            'admin_id' => $this->admin_id,
            'language_id' => $this->language_id,
            'currency_id' => $this->currency_id,
            'market_id' => $this->market_id,
            'expires_at' => $this->expires_at?->toIso8601String(),
            'totals' => [
                'subtotal' => (string) ($this->subtotal ?? '0.0000'),
                'tax_total' => (string) ($this->tax_total ?? '0.0000'),
                'grand_total' => (string) ($this->grand_total ?? '0.0000'),
            ],
            'products' => QuotationProductResource::collection($this->whenLoaded('products')),
            'contact' => $this->whenLoaded('contact'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
