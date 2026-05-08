# Architecture — Quotations service (standalone shape)

## Anatomy

```
app/
├── Http/
│   ├── Controllers/Api/QuotationApiController.php   ← 9 REST actions
│   ├── Controllers/Webhook/PaymentCallbackController.php
│   ├── Middleware/ValidateQuotationAccess.php       ← signed-token gate
│   ├── Requests/{Store,Update,Convert}…             ← FormRequest validators
│   └── Resources/{Quotation,QuotationProduct}…      ← JSON serialisers
├── Services/
│   ├── QuotationService.php          ← write side, owns transitions
│   ├── QuotationQueryService.php     ← read side, list/find
│   ├── QuotationPdfService.php       ← rendering
│   └── QuotationAccessTokenService.php ← signed JWT for public links
├── Repositories/QuotationRepository.php  ← persistence boundary
├── DTOs/                                  ← inbound value objects
├── Models/                                ← Eloquent (5 tables)
├── Events/                                ← 5 domain events
├── Listeners/                             ← email, webhook fan-out, audit log
├── Policies/QuotationPolicy.php
└── Providers/QuotationServiceProvider.php ← wires events, policies
```

The shape is identical to the in-monolith module Holden recommended,
minus the `App\Modules\Quotations\…` prefix (this is *the* app).

## Public surfaces

| Kind | Surface | Notes |
|---|---|---|
| **REST** | 9 endpoints under `/api/quotations` | See [API.md](API.md). |
| **Domain events** (in-process) | `QuotationCreated`, `QuotationPublished`, `QuotationStatusChanged`, `QuotationConvertedToOrder`, `QuotationExpired` | Listeners are queued. |
| **Webhook fan-out** | All five events POST to subscribers via `FanOutWebhookEvent` | CloudEvents envelope, HMAC signed. Subscriber registry TBD. |
| **Payment callbacks** | `POST /webhooks/payments/{provider}` | Inbound from Briqpay / Klarna / Svea. |

## Auth model

| Caller | Mechanism | Notes |
|---|---|---|
| **Storefront via BFF** | Sanctum personal token | The Vue/PHP storefront talks to a thin BFF; the BFF carries a Sanctum token to this service. |
| **Admin UI** | Sanctum personal token + `admin` ability | Same mechanism, broader scope. |
| **External integrators** | OAuth2 client-credentials | Future — `passport` / `socialite` provider stub planned. |
| **Public quotation share link** | Signed JWT (`QuotationAccessTokenService`) — verified by `ValidateQuotationAccess` middleware | Scoped (`view`, `accept`), short-lived, revocable via jti cache. |
| **Anonymous RFQ submission** | None | One endpoint only: `POST /api/quotations/request`. Heavy rate limit + captcha planned. |
| **Inbound payment webhook** | Per-provider HMAC signature | Verified inside `PaymentCallbackController`. |

## Data boundary

| Phase | Where the data lives |
|---|---|
| Phase 1–2 (in-monolith module) | Shares `cadre` MariaDB. The module reads/writes via Eloquent. **No schema duplication.** |
| Phase 4+ (extracted) | This service owns its own DB (MariaDB or PostgreSQL). 5 tables: `quotations`, `quotation_products`, `quotation_contacts`, `quotation_status_logs`, `quotation_product_attributes`. |

The migrations in this repo are the **future state** schema. They drop
the legacy `quotation_comments` table (admin commentary moves to a
generic `notes` cross-cutting service or stays in the monolith) and add
`status` + totals columns that the legacy monolith reconstructs from
joins.

## Cross-service contracts

| This service needs… | Today (in monolith) | Tomorrow (extracted) |
|---|---|---|
| **Customer profile** (id, name, group, market) | Direct read of `customers` + `customer_groups` tables. | `GET /customers/{id}` against the Customers service, with circuit breaker. |
| **Product catalogue** (price, model, name, options) | Direct read of `products`, `products_description`, `products_attributes`. | `GET /products/{id}` against the Products service, results cached per-quotation in `quotation_products` snapshot columns. |
| **Order creation** (convert to order) | Direct INSERT into `orders` + `orders_products` (transactional). | `POST /orders` against the Orders service, idempotent via `Idempotency-Key`. |
| **Email delivery** | Laravel `Mail::send` via SMTP. | Same — owns its mail queue. |

## Risks (carried over from Holden, restated for the standalone shape)

1. **Schema drift between monolith DB and this service's DB during dual-write.** Mitigation: schema parity test in CI, dual-write feature-flagged, single source of truth (this repo's migrations) once cut over.
2. **Cross-service joins disappear.** Listing quotations no longer joins customer name + product image cheaply. Mitigation: snapshot fields on `quotations`/`quotation_products` (already present); BFF composes views.
3. **Auth model fragmentation.** Sanctum + OAuth2 + signed JWT + provider-HMAC is four mechanisms. Mitigation: each is documented and isolated to one entry point; one middleware per mechanism.
4. **Event-loss between in-process listeners and webhook subscribers.** Mitigation: all listeners queued + DLQ, webhook fan-out has retry-with-backoff and dead-letter visibility.
5. **PDF rendering memory pressure.** A separate process / FaaS could be needed for high-volume periods. Mitigation: `QuotationPdfService` is a contract — swap implementation without touching callers.
6. **Backfill bugs corrupting historical quotations.** Mitigation: backfill is one-shot, gated, with full pre/post checksums; runs into a shadow DB first; cut-over is a config flip, not a data flip.
