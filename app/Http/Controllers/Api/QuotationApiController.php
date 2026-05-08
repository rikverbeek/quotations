<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\DTOs\ConvertToOrderDTO;
use App\DTOs\CreateRequestForQuotationDTO;
use App\DTOs\UpdateQuotationDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\ConvertToOrderRequest;
use App\Http\Requests\StoreRequestForQuotationRequest;
use App\Http\Requests\UpdateQuotationRequest;
use App\Http\Resources\QuotationResource;
use App\Models\Quotation;
use App\Services\QuotationAccessTokenService;
use App\Services\QuotationPdfService;
use App\Services\QuotationQueryService;
use App\Services\QuotationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * REST surface for the Quotations service.
 *
 * Endpoints (registered in routes/api.php):
 *
 *   GET    /api/quotations                       index
 *   POST   /api/quotations/request               storeRequestForQuotation  (anonymous OK)
 *   GET    /api/quotations/{uuid}                show                       (sanctum)
 *   GET    /api/quotations/{uuid}/public         show                       (signed token)
 *   PATCH  /api/quotations/{uuid}                update
 *   POST   /api/quotations/{uuid}/publish        publish
 *   POST   /api/quotations/{uuid}/accept         accept                     (signed token)
 *   POST   /api/quotations/{uuid}/convert        convertToOrder
 *   DELETE /api/quotations/{uuid}                destroy
 *   GET    /api/quotations/{uuid}/pdf            pdf
 */
class QuotationApiController extends Controller
{
    public function __construct(
        private readonly QuotationService $service,
        private readonly QuotationQueryService $queries,
        private readonly QuotationAccessTokenService $tokens,
        private readonly QuotationPdfService $pdf,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->integer('per_page', 25);
        $perPage = max(1, min(100, $perPage));

        $callerCustomerId = $request->user()?->id;
        $page = $this->queries->paginate(
            $request->only(['status', 'customer_id', 'expires_before', 'market_id', 'search']),
            $perPage,
            $callerCustomerId,
        );

        return QuotationResource::collection($page)->response();
    }

    public function storeRequestForQuotation(StoreRequestForQuotationRequest $request): JsonResponse
    {
        $dto = new CreateRequestForQuotationDTO(
            lines: $request->input('lines', []),
            contact: (array) $request->input('contact', []),
            customerId: $request->input('customer_id'),
            languageId: $request->input('language_id'),
            currencyId: $request->input('currency_id'),
            marketId: $request->input('market_id'),
            note: $request->input('note'),
        );

        $quotation = $this->service->createFromRequest($dto);
        $publicUrl = $this->tokens->publicViewUrl($quotation);

        return (new QuotationResource($quotation))
            ->additional(['data_extra' => ['public_url' => $publicUrl]])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, string $uuid): QuotationResource
    {
        $quotation = $this->queries->findByUuid($uuid) ?? abort(404, 'Quotation not found.');

        // Signed-token route: middleware enforces uuid match against claims.
        $claims = $request->attributes->get('quotation_token_claims');
        if (! $claims && $request->user()) {
            // Authenticated route — light policy guard.
            $request->user()->can('view', $quotation) ?: abort(403);
        }

        return new QuotationResource($quotation);
    }

    public function update(UpdateQuotationRequest $request, string $uuid): QuotationResource
    {
        $quotation = $this->queries->findByUuid($uuid) ?? abort(404, 'Quotation not found.');

        $dto = new UpdateQuotationDTO(
            lines: $request->input('lines'),
            expiresAt: $request->input('expires_at'),
            currencyId: $request->input('currency_id'),
            note: $request->input('note'),
            status: $request->input('status'),
        );

        return new QuotationResource($this->service->update($quotation, $dto));
    }

    public function publish(Request $request, string $uuid): QuotationResource
    {
        $quotation = $this->queries->findByUuid($uuid) ?? abort(404, 'Quotation not found.');

        return new QuotationResource($this->service->publish($quotation));
    }

    public function accept(Request $request, string $uuid): QuotationResource
    {
        $quotation = $this->queries->findByUuid($uuid) ?? abort(404, 'Quotation not found.');

        $claims = $request->attributes->get('quotation_token_claims');
        if (! $claims && $request->user()) {
            $request->user()->can('accept', $quotation) ?: abort(403);
        }
        if ($claims && (string) ($claims['quotation_uuid'] ?? '') !== $quotation->uuid) {
            abort(403, 'Token does not match quotation.');
        }

        return new QuotationResource(
            $this->service->accept($quotation, $request->user()?->id),
        );
    }

    public function convertToOrder(ConvertToOrderRequest $request, string $uuid): JsonResponse
    {
        $quotation = $this->queries->findByUuid($uuid) ?? abort(404, 'Quotation not found.');

        $idempotencyKey = (string) $request->header('Idempotency-Key', '');

        // Replay protection.
        if ($idempotencyKey !== '') {
            $existing = DB::table('quotation_idempotency_keys')
                ->where('idempotency_key', $idempotencyKey)
                ->where('quotation_uuid', $quotation->uuid)
                ->first();
            if ($existing && $existing->order_id) {
                return new JsonResponse([
                    'data' => [
                        'order_id' => $existing->order_id,
                        'quotation_uuid' => $quotation->uuid,
                        'idempotent_replay' => true,
                    ],
                ], 200);
            }
        }

        $dto = new ConvertToOrderDTO(
            shippingAddressId: $request->input('shipping_address_id'),
            billingAddressId: $request->input('billing_address_id'),
            paymentMethod: $request->input('payment_method'),
            shippingMethod: $request->input('shipping_method'),
            customerNote: $request->input('customer_note'),
        );

        $orderId = $this->service->convertToOrder($quotation, $dto, $idempotencyKey ?: null);

        if ($idempotencyKey !== '') {
            DB::table('quotation_idempotency_keys')->updateOrInsert(
                ['idempotency_key' => $idempotencyKey, 'quotation_uuid' => $quotation->uuid],
                [
                    'order_id' => $orderId,
                    'response_payload' => json_encode(['order_id' => $orderId]),
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            );
        }

        return new JsonResponse([
            'data' => ['order_id' => $orderId, 'quotation_uuid' => $quotation->uuid],
        ], 201);
    }

    public function destroy(string $uuid): JsonResponse
    {
        $quotation = $this->queries->findByUuid($uuid) ?? abort(404, 'Quotation not found.');
        $this->service->delete($quotation);

        return new JsonResponse(status: 204);
    }

    public function pdf(string $uuid): Response
    {
        $quotation = $this->queries->findByUuid($uuid) ?? abort(404, 'Quotation not found.');

        // Phase 1: swap to spatie-laravel-pdf and return application/pdf binary.
        $body = $this->pdf->render($quotation);

        return new Response($body, 200, [
            'Content-Type' => $this->pdf->contentType(),
        ]);
    }
}
