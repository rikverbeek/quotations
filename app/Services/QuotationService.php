<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\ConvertToOrderDTO;
use App\DTOs\CreateRequestForQuotationDTO;
use App\DTOs\UpdateQuotationDTO;
use App\Events\QuotationConvertedToOrder;
use App\Events\QuotationCreated;
use App\Events\QuotationExpired;
use App\Events\QuotationPublished;
use App\Events\QuotationStatusChanged;
use App\Models\Quotation;
use App\Models\QuotationContact;
use App\Models\QuotationProduct;
use App\Models\QuotationProductAttribute;
use App\Repositories\QuotationRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Write-side application service for the Quotation lifecycle.
 *
 * Owns transitions: rfq → draft → published → accepted → converted/expired.
 * Emits domain events on every transition so listeners can email,
 * audit, and fan out webhooks asynchronously.
 *
 * The Orders integration in convertToOrder() is the seam for the
 * future Orders microservice: when `services.orders.base_url` is
 * configured, we POST there; otherwise we mint a deterministic local
 * order id and mark the quotation converted. See docs/API.md.
 */
class QuotationService
{
    public function __construct(
        private readonly QuotationRepository $repository,
        private readonly QuotationAccessTokenService $tokens,
    ) {}

    public function createFromRequest(CreateRequestForQuotationDTO $dto): Quotation
    {
        return DB::transaction(function () use ($dto) {
            $quotation = new Quotation();
            $quotation->uuid = (string) Str::uuid();
            $quotation->customer_id = $dto->customerId;
            $quotation->language_id = $dto->languageId;
            $quotation->currency_id = $dto->currencyId;
            $quotation->market_id = $dto->marketId;
            $quotation->status = 'draft';
            $quotation->note = $dto->note;
            $quotation->expires_at = Carbon::now()->addDays(
                (int) config('quotations.default_expiry_days', 30)
            );
            $this->repository->save($quotation);

            $this->replaceLines($quotation, $dto->lines);

            if (! empty($dto->contact['email_address'])) {
                QuotationContact::create([
                    'quotation_id' => $quotation->id,
                    'email_address' => $dto->contact['email_address'] ?? null,
                    'first_name' => $dto->contact['first_name'] ?? null,
                    'last_name' => $dto->contact['last_name'] ?? null,
                    'company_name' => $dto->contact['company_name'] ?? null,
                    'phone_number' => $dto->contact['phone_number'] ?? null,
                ]);
            }

            $this->recomputeTotals($quotation);
            $quotation->load(['products.attributes', 'contact']);

            Event::dispatch(new QuotationCreated($quotation));

            return $quotation;
        });
    }

    public function update(Quotation $quotation, UpdateQuotationDTO $dto): Quotation
    {
        return DB::transaction(function () use ($quotation, $dto) {
            $previousStatus = $quotation->status;

            if ($dto->expiresAt !== null) {
                $quotation->expires_at = Carbon::parse($dto->expiresAt);
            }
            if ($dto->currencyId !== null) {
                $quotation->currency_id = $dto->currencyId;
            }
            if ($dto->note !== null) {
                $quotation->note = $dto->note;
            }
            if ($dto->status !== null && $dto->status !== $previousStatus) {
                $quotation->status = $dto->status;
            }

            if ($dto->lines !== null) {
                $this->replaceLines($quotation, $dto->lines);
            }

            $this->repository->save($quotation);
            $this->recomputeTotals($quotation);
            $quotation->load(['products.attributes', 'contact']);

            if ($dto->status !== null && $dto->status !== $previousStatus) {
                Event::dispatch(new QuotationStatusChanged($quotation, $previousStatus, $dto->status));
            }

            return $quotation;
        });
    }

    public function publish(Quotation $quotation): Quotation
    {
        if ($quotation->status === 'published') {
            return $quotation->load(['products.attributes', 'contact']);
        }

        $previous = $quotation->status;
        $quotation->status = 'published';
        $quotation->published_at = Carbon::now();
        $this->repository->save($quotation);
        $quotation->load(['products.attributes', 'contact']);

        $publicUrl = $this->tokens->publicViewUrl($quotation);

        Event::dispatch(new QuotationStatusChanged($quotation, $previous, 'published'));
        Event::dispatch(new QuotationPublished($quotation, $publicUrl));

        return $quotation;
    }

    public function accept(Quotation $quotation, ?int $acceptedByCustomerId = null): Quotation
    {
        if ($quotation->status === 'accepted' || $quotation->status === 'converted') {
            return $quotation->load(['products.attributes', 'contact']);
        }

        if ($quotation->status !== 'published') {
            abort(422, 'Only published quotations can be accepted.');
        }

        $previous = $quotation->status;
        $quotation->status = 'accepted';
        $quotation->accepted_at = Carbon::now();
        if ($acceptedByCustomerId !== null && $quotation->customer_id === null) {
            $quotation->customer_id = $acceptedByCustomerId;
        }
        $this->repository->save($quotation);
        $quotation->load(['products.attributes', 'contact']);

        Event::dispatch(new QuotationStatusChanged($quotation, $previous, 'accepted'));

        return $quotation;
    }

    /**
     * Convert an accepted quotation to an order. Returns the order id.
     *
     * Behaviour depends on whether `services.orders.base_url` is set:
     *   - configured  → POST to the Orders service, propagate
     *     Idempotency-Key, return the remote `order_id`.
     *   - not set     → mint a deterministic local id (`q_{uuid}_ord`)
     *     and mark the quotation converted. This is the dev/standalone
     *     mode and the Phase 0 default.
     */
    public function convertToOrder(Quotation $quotation, ConvertToOrderDTO $dto, ?string $idempotencyKey = null): string
    {
        if ($quotation->status === 'converted' && $quotation->order_id) {
            return $quotation->order_id;
        }

        if ($quotation->status !== 'accepted') {
            abort(422, 'Only accepted quotations can be converted to an order.');
        }

        $orderId = $this->callOrdersService($quotation, $dto, $idempotencyKey);

        $previous = $quotation->status;
        $quotation->status = 'converted';
        $quotation->converted_at = Carbon::now();
        $quotation->order_id = $orderId;
        $this->repository->save($quotation);
        $quotation->load(['products.attributes', 'contact']);

        Event::dispatch(new QuotationStatusChanged($quotation, $previous, 'converted'));
        Event::dispatch(new QuotationConvertedToOrder($quotation, $orderId));

        return $orderId;
    }

    public function expire(Quotation $quotation): Quotation
    {
        if ($quotation->status === 'expired') {
            return $quotation;
        }

        $previous = $quotation->status;
        $quotation->status = 'expired';
        $quotation->expired_at = Carbon::now();
        $this->repository->save($quotation);

        Event::dispatch(new QuotationStatusChanged($quotation, $previous, 'expired'));
        Event::dispatch(new QuotationExpired($quotation));

        return $quotation;
    }

    public function delete(Quotation $quotation): void
    {
        $quotation->delete();
    }

    public function recomputeTotals(Quotation $quotation): Quotation
    {
        // Force-reload — replaceLines() may have just deleted the cached collection.
        $quotation->load('products.attributes');

        $subtotal = 0.0;
        foreach ($quotation->products as $line) {
            $linePrice = (float) $line->price;
            foreach ($line->attributes as $attr) {
                $modifier = (float) $attr->price;
                $linePrice += $attr->price_prefix === '-' ? -$modifier : $modifier;
            }
            $discount = (int) ($line->discount_percent ?? 0);
            $effective = $linePrice * (1 - $discount / 100);
            $subtotal += $effective * (int) $line->quantity;
        }

        $taxRate = (float) config('quotations.default_tax_rate', 0.0);
        $taxTotal = round($subtotal * $taxRate, 4);
        $grand = round($subtotal + $taxTotal, 4);

        $quotation->subtotal = round($subtotal, 4);
        $quotation->tax_total = $taxTotal;
        $quotation->grand_total = $grand;
        $this->repository->save($quotation);

        return $quotation;
    }

    /**
     * @param  list<array<string,mixed>>  $lines
     */
    private function replaceLines(Quotation $quotation, array $lines): void
    {
        // Drop existing products + attributes (cascade removes attributes).
        $quotation->products()->delete();

        foreach ($lines as $line) {
            $product = QuotationProduct::create([
                'quotation_id' => $quotation->id,
                'product_id' => (int) ($line['product_id'] ?? 0),
                'product_model' => $line['product_model'] ?? null,
                'product_name' => $line['product_name'] ?? null,
                'quantity' => (int) ($line['quantity'] ?? 1),
                'price' => (float) ($line['price'] ?? 0),
                'discount_percent' => (int) ($line['discount_percent'] ?? 0),
                'comment' => $line['comment'] ?? null,
            ]);

            foreach ((array) ($line['attributes'] ?? []) as $attr) {
                if (! is_array($attr)) {
                    continue;
                }
                QuotationProductAttribute::create([
                    'quotation_product_id' => $product->id,
                    'product_option_id' => (int) ($attr['product_option_id'] ?? 0),
                    'product_option' => (string) ($attr['product_option'] ?? ''),
                    'product_option_value_id' => (int) ($attr['product_option_value_id'] ?? 0),
                    'product_option_value' => (string) ($attr['product_option_value'] ?? ''),
                    'product_option_value_comment' => $attr['product_option_value_comment'] ?? null,
                    'price' => (float) ($attr['price'] ?? 0),
                    'price_prefix' => (string) ($attr['price_prefix'] ?? '+'),
                ]);
            }
        }
    }

    private function callOrdersService(Quotation $quotation, ConvertToOrderDTO $dto, ?string $idempotencyKey): string
    {
        $baseUrl = (string) config('services.orders.base_url', '');

        if ($baseUrl === '') {
            // Standalone dev mode — deterministic local id.
            return 'q_' . $quotation->uuid . '_ord';
        }

        $headers = ['Accept' => 'application/json'];
        if ($idempotencyKey) {
            $headers['Idempotency-Key'] = $idempotencyKey;
        }
        if ($token = (string) config('services.orders.token', '')) {
            $headers['Authorization'] = 'Bearer ' . $token;
        }

        try {
            $response = Http::timeout(10)
                ->withHeaders($headers)
                ->post(rtrim($baseUrl, '/') . '/orders', [
                    'quotation_uuid' => $quotation->uuid,
                    'shipping_address_id' => $dto->shippingAddressId,
                    'billing_address_id' => $dto->billingAddressId,
                    'payment_method' => $dto->paymentMethod,
                    'shipping_method' => $dto->shippingMethod,
                    'customer_note' => $dto->customerNote,
                ]);
        } catch (\Throwable $e) {
            Log::warning('Orders service unreachable', ['error' => $e->getMessage()]);
            abort(502, 'Orders service unreachable.');
        }

        if (! $response->successful()) {
            Log::warning('Orders service returned error', ['status' => $response->status()]);
            abort(502, 'Orders service returned error: ' . $response->status());
        }

        $orderId = (string) ($response->json('data.order_id') ?? $response->json('order_id') ?? '');
        if ($orderId === '') {
            abort(502, 'Orders service returned no order_id.');
        }

        return $orderId;
    }
}
