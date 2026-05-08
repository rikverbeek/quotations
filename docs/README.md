# sba_quotations

Standalone Laravel 13 service for the **Quotations** bounded context. The
canonical home for quotation data and behaviour going forward; the legacy
`quotation.php` page and `cadre/application/.../Quotation/*` surfaces in
`sba_developer` will be migrated **to** this service (not the other way
around).

## What this service does

- Owns the quotation lifecycle: RFQ submit → draft → publish → accept →
  convert-to-order → expire / withdraw.
- Exposes 11 REST endpoints under `/api/quotations` plus an inbound
  `/api/webhooks/payments/{provider}` callback.
- Issues signed-URL public links so customers can view and accept a
  published quotation without an account.
- Emits in-process domain events and records every emission in a
  `webhook_events` ledger ready for outbound fan-out.
- Talks to a separate Orders service over HTTP for order creation
  (`Idempotency-Key` enforced); falls back to a deterministic in-process
  fake when `services.orders.base_url` is unset.

## Quick start

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve
```

You now have a working service on `http://127.0.0.1:8000`. The default
`.env` uses SQLite, the `log` mail driver (mail goes to
`storage/logs/laravel.log`), and the in-process fake Orders client.

Run the test suite:

```bash
php artisan test
```

## API smoke test

Anonymous RFQ submit (no auth — public endpoint):

```bash
curl -sS -X POST http://127.0.0.1:8000/api/quotations/request \
  -H 'Content-Type: application/json' \
  -d '{
    "lines": [{"product_id": 1, "quantity": 2}],
    "contact": {"email_address": "buyer@example.com", "first_name": "Ada"},
    "language_id": 1, "currency_id": 1, "market_id": 1
  }'
```

Public-view via signed URL (the URL is what publish emails out — copy
the `public_url` from the published-quotation response):

```bash
curl -sS "http://127.0.0.1:8000/api/quotations/<uuid>/public?token=<jwt>"
```

Simulate a payment-provider webhook (HMAC header per provider — see
`config/quotations.php` and the `PAYMENT_WEBHOOK_SECRET_*` env keys):

```bash
curl -sS -X POST http://127.0.0.1:8000/api/webhooks/payments/briqpay \
  -H 'Content-Type: application/json' \
  -H 'X-Briqpay-Signature: <hmac>' \
  -d '{"quotation_uuid":"<uuid>","status":"paid"}'
```

## Project layout

```
app/
├── DTOs/                         Inbound payload value objects
├── Events/                       5 domain events (Created, Published, …)
├── Http/
│   ├── Controllers/Api/          QuotationApiController (11 actions)
│   ├── Controllers/Webhook/      PaymentCallbackController
│   ├── Middleware/               ValidateQuotationAccess (signed-token gate)
│   ├── Requests/                 FormRequest validators
│   └── Resources/                JSON serialisers
├── Integrations/Legacy/          LegacyCustomerClient + LegacyProductClient
│                                 interfaces (Phase 1: HTTP impls)
├── Listeners/                    SendPublishedQuotationEmail,
│                                 FanOutWebhookEvent, LogQuotationStatusChange
├── Mail/                         QuotationPublishedMail
├── Models/                       Quotation, QuotationProduct,
│                                 QuotationContact, QuotationStatusLog,
│                                 QuotationProductAttribute
├── Policies/                     QuotationPolicy
├── Providers/                    QuotationServiceProvider (event wiring)
├── Repositories/                 QuotationRepository
└── Services/                     QuotationService (write),
                                  QuotationQueryService (read),
                                  QuotationPdfService,
                                  QuotationAccessTokenService
routes/api.php                    11 REST endpoints + payment webhook
database/migrations/              5 quotation_* + webhook_events +
                                  idempotency_keys + sanctum + framework
docs/                             README · ARCHITECTURE · ROADMAP · API
```

## Status — Phase 0 (2026-05-08)

What works **today**:

- 11 REST endpoints + 1 inbound payment webhook (16 total routes
  including `/up`, sanctum CSRF, storage).
- 9 / 9 feature tests passing (32 assertions): anonymous RFQ submit,
  auth gating, signed-token public view, publish-emits-event-and-mail,
  totals recomputation on update, PDF endpoint, payment webhook records
  event + advances status.
- Sanctum bearer-token auth for authenticated callers; signed JWT for
  public quotation view / accept.
- `Idempotency-Key` header enforced on `POST /api/quotations/{uuid}/convert`.
- In-process fake Orders client active when `services.orders.base_url`
  is empty — returns a deterministic `order_id` and marks the quotation
  converted. Real HTTP client kicks in once the base URL is set.
- `QuotationPublishedMail` rendered to `storage/logs/laravel.log` via
  the `log` mail driver (Phase 1 swaps in SMTP/SES).
- `webhook_events` table is the local outbound-event ledger; outbound
  HTTP fan-out is staged behind `FANOUT_WEBHOOK_URL`.
- SQLite for dev. `.env.example` documents every key.

What's deferred — see [ROADMAP.md](ROADMAP.md):

- Real `LegacyCustomerClient` / `LegacyProductClient` HTTP implementations.
- Real Orders client (drop the fake).
- Real PDF (currently the `/pdf` endpoint returns rendered HTML).
- Real mail driver (SMTP / SES).
- Queued listeners on Redis.
- PostgreSQL / MySQL config.

## Pointers

- **Shape & boundaries** → [ARCHITECTURE.md](ARCHITECTURE.md)
- **Migration plan** → [ROADMAP.md](ROADMAP.md)
- **Endpoint contracts** → [API.md](API.md)
