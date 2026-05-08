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
use App\Services\QuotationQueryService;
use App\Services\QuotationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * REST surface for the Quotations service.
 *
 * Endpoints (mirrors the legacy 8-endpoint cadre surface in
 * sba_developer/cadre/application/Routes/Http/SurfaceApi/QuotationRouter.php
 * plus a 9th `accept` endpoint introduced for the standalone shape):
 *
 *   GET    /api/quotations                       index
 *   POST   /api/quotations/request               storeRequestForQuotation  (anonymous OK)
 *   GET    /api/quotations/{uuid}                show
 *   PATCH  /api/quotations/{uuid}                update
 *   POST   /api/quotations/{uuid}/publish        publish
 *   POST   /api/quotations/{uuid}/accept         accept   (signed token / customer)
 *   POST   /api/quotations/{uuid}/convert        convertToOrder
 *   DELETE /api/quotations/{uuid}                destroy
 *   GET    /api/quotations/{uuid}/pdf            pdf
 */
class QuotationApiController extends Controller
{
    public function __construct(
        private readonly QuotationService $service,
        private readonly QuotationQueryService $queries,
    ) {}

    public function index(Request $request): JsonResponse
    {
        // TODO: $this->queries->paginate($request->validated(), $request->integer('per_page', 25));
        throw new \LogicException('Not implemented');
    }

    public function storeRequestForQuotation(StoreRequestForQuotationRequest $request): JsonResponse
    {
        $dto = new CreateRequestForQuotationDTO(
            lines: $request->input('lines', []),
            contact: $request->input('contact', []),
            customerId: $request->input('customer_id'),
            languageId: $request->input('language_id'),
            currencyId: $request->input('currency_id'),
            marketId: $request->input('market_id'),
            note: $request->input('note'),
        );

        $quotation = $this->service->createFromRequest($dto);

        return (new QuotationResource($quotation))
            ->response()
            ->setStatusCode(201);
    }

    public function show(string $uuid): QuotationResource
    {
        $q = $this->queries->findByUuid($uuid) ?? abort(404);

        return new QuotationResource($q);
    }

    public function update(UpdateQuotationRequest $request, string $uuid): QuotationResource
    {
        $q = $this->queries->findByUuid($uuid) ?? abort(404);
        $dto = new UpdateQuotationDTO(
            lines: $request->input('lines'),
            expiresAt: $request->input('expires_at'),
            currencyId: $request->input('currency_id'),
            note: $request->input('note'),
            status: $request->input('status'),
        );

        return new QuotationResource($this->service->update($q, $dto));
    }

    public function publish(string $uuid): QuotationResource
    {
        $q = $this->queries->findByUuid($uuid) ?? abort(404);

        return new QuotationResource($this->service->publish($q));
    }

    public function accept(Request $request, string $uuid): QuotationResource
    {
        $q = $this->queries->findByUuid($uuid) ?? abort(404);

        return new QuotationResource(
            $this->service->accept($q, $request->user()?->id),
        );
    }

    public function convertToOrder(ConvertToOrderRequest $request, string $uuid): JsonResponse
    {
        $q = $this->queries->findByUuid($uuid) ?? abort(404);
        $dto = new ConvertToOrderDTO(
            shippingAddressId: $request->input('shipping_address_id'),
            billingAddressId: $request->input('billing_address_id'),
            paymentMethod: $request->input('payment_method'),
            shippingMethod: $request->input('shipping_method'),
            customerNote: $request->input('customer_note'),
        );

        $orderId = $this->service->convertToOrder($q, $dto);

        return new JsonResponse([
            'data' => ['order_id' => $orderId, 'quotation_uuid' => $q->uuid],
        ], 201);
    }

    public function destroy(string $uuid): JsonResponse
    {
        $q = $this->queries->findByUuid($uuid) ?? abort(404);
        $this->service->delete($q);

        return new JsonResponse(status: 204);
    }

    public function pdf(string $uuid)
    {
        // TODO: stream binary PDF via QuotationPdfService.
        throw new \LogicException('Not implemented');
    }
}
