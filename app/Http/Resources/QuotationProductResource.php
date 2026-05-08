<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\QuotationProduct
 */
class QuotationProductResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'product_model' => $this->product_model,
            'product_name' => $this->product_name,
            'quantity' => $this->quantity,
            'price' => (string) $this->price,
            'discount_percent' => $this->discount_percent,
            'comment' => $this->comment,
            'attributes' => $this->whenLoaded('attributes'),
        ];
    }
}
