# Architecture — sba_quotations

A standalone Laravel 13 service. It owns the Quotations bounded context
end-to-end and runs independently of the legacy `sba_developer` storefront.

## 1. Service responsibilities

**In scope:**

- Quotation lifecycle and persistence (draft, published, accepted,
  converted, withdrawn, expired).
- Anonymous RFQ ingestion and admin-driven quotation editing.
- Signed-URL public view + accept for end customers.
- Synchronous handoff to the Orders service when a quotation is
  converted.
- Emitting domain events (in-process listeners) and recording outbound
  webhook fan-out attempts in a local ledger.
- Quotation PDF rendering.

**Out of scope:**

- Customer accounts / authentication (legacy storefront owns this).
- Product catalogue (read-only consumer of the legacy storefront).
- Order creation and order lifecycle (Orders service owns this).
- Admin UI — there is no admin UI in this service. Admin actions are
  driven by Sanctum-authenticated REST calls from a separate admin
  client (legacy admin during cutover, replacement TBD).
- Payment processing — only webhook ingestion of provider callbacks.

## 2. Bounded context & data ownership

This service owns the following tables in its own database:

| Table | Purpose |
|---|---|
| `quotations` | Header row: status, totals, currency, market, expiry, contact + customer FKs, generated UUID, signed-URL token nonce. |
| `quotation_products` | Line items with snapshotted `model`, `name`, `unit_price`. |
| `quotation_product_attributes` | Per-line option / personalisation attributes. |
| `quotation_contacts` | Anonymous-RFQ contact details (used when no `customer_id`). |
| `quotation_status_log` | Append-only status-transition audit. |
| `webhook_events` | Outbound-event ledger (one row per emission, with delivery state). |
| `quotation_idempotency_keys` | `Idempotency-Key` → original-response cache for `/convert`. |

**Read-only dependencies on the legacy storefront** (during and after
cutover) are accessed exclusively through two interfaces:

```php
interface LegacyCustomerClient
{
    /** @return array{id:int, email:string, name:string, market_id:?int, customer_group_id:?int}|null */
    public function find(int $customerId): ?array;
}

interface LegacyProductClient
{
    /** @return array{id:int, model:string, name:string, price:float}|null */
    public function find(int $productId): ?array;
}
```

Phase 0 ships interface-only — `quotation_products` snapshots price /
model / name at insert time, so the service is functional without a live
catalogue. Phase 1 introduces concrete HTTP-backed implementations
(circuit-broken, per-request cached).

This service NEVER reads `customers` or `products` tables directly.

## 3. Public surfaces

### REST (11 endpoints under `/api/quotations` + inbound payment webhook)

| Method | Path | Purpose |
|---|---|---|
| GET | `/api/quotations` | List (sanctum). |
| POST | `/api/quotations/request` | Anonymous / authenticated RFQ submit. |
| GET | `/api/quotations/{uuid}` | Show (sanctum, policy-gated). |
| GET | `/api/quotations/{uuid}/public` | Show via signed token. |
| PATCH | `/api/quotations/{uuid}` | Edit, recomputes totals. |
| POST | `/api/quotations/{uuid}/publish` | Draft → published, emails customer. |
| POST | `/api/quotations/{uuid}/accept` | Customer accepts. |
| POST | `/api/quotations/{uuid}/convert` | Accepted → Orders service. `Idempotency-Key` required. |
| GET | `/api/quotations/{uuid}/pdf` | Rendered PDF (HTML in Phase 0). |
| DELETE | `/api/quotations/{uuid}` | Soft-delete (admin). |
| POST | `/api/webhooks/payments/{provider}` | Inbound payment-provider callback. |

Full contracts in [API.md](API.md).

### In-process domain events

`QuotationCreated`, `QuotationPublished`, `QuotationStatusChanged`,
`QuotationConvertedToOrder`, `QuotationExpired`. Wired in
`QuotationServiceProvider`. Listeners run synchronously in Phase 0 and
move to the Redis queue in Phase 1.

### Outbound webhook events

Every domain event is also recorded in the `webhook_events` table by
`FanOutWebhookEvent`. When `FANOUT_WEBHOOK_URL` is set, the listener
POSTs the event (CloudEvents envelope, HMAC signed) to the configured
subscriber. Phase 1 will introduce a multi-subscriber registry.

## 4. Boundary with the future Orders service

`QuotationApiController@convertToOrder` calls a single seam:

- **Synchronous HTTP**: `POST {services.orders.base_url}/orders` with
  the converted quotation payload.
- **`Idempotency-Key`** is required on the inbound `/convert` call AND
  forwarded to the Orders service so the same quotation cannot create
  two orders even on retry storms.
- **Fallback**: when `services.orders.base_url` is empty (Phase 0
  default), the controller uses an in-process `FakeOrdersClient` that
  returns a deterministic `order_id` derived from the quotation UUID and
  marks the quotation converted. This keeps the service runnable and
  testable end-to-end without an Orders deployment.
- **Failure mode**: a real `502` from the Orders service surfaces as
  `502 ORDERS_SERVICE_UNAVAILABLE` to the caller; the quotation stays
  `accepted` and the call is safe to retry with the same key.

## 5. Auth model

| Caller | Mechanism |
|---|---|
| Authenticated REST consumers (admin tooling, legacy storefront BFF) | Sanctum bearer token (`Authorization: Bearer …`). |
| Public quotation view / accept | Signed JWT issued by `QuotationAccessTokenService`, verified by `ValidateQuotationAccess` middleware. Scope claim (`view`, `accept`), short-lived, revocable via JTI. |
| Anonymous RFQ submit | None. Heavily rate-limited per IP + email. |
| Inbound payment webhook | Per-provider HMAC signature, verified inside `PaymentCallbackController`. |

There is no admin UI in this service — Sanctum tokens are issued to
upstream admin clients out-of-band (Phase 0: artisan command; Phase 1:
admin token endpoint).

## 6. Deployment topology

```
              ┌──────────────────────┐
              │  Legacy storefront   │
              │  (sba_developer)     │
              └──────────┬───────────┘
                         │  REST (Sanctum)
                         ▼
              ┌──────────────────────┐    REST (Idempotency-Key)
              │   sba_quotations     │ ─────────────────────────►  ┌──────────────┐
              │   (this service)     │                              │ Orders svc   │
              │                      │ ◄─── webhooks (payments) ─── └──────────────┘
              └──────┬─────────┬─────┘
                     │         │
       outbound      │         │  log mailer (dev) / SMTP (prod)
       webhooks      ▼         ▼
              ┌────────────┐  ┌────────────┐
              │ subscribers│  │  customer  │
              │  (Phase 1) │  │   email    │
              └────────────┘  └────────────┘
```

Each box is a separate process. This service is stateless except for
its own DB. Horizontal scaling is one config knob away once Phase 1 puts
listeners on Redis.

## 7. Observability hooks

- **`webhook_events` ledger** — one row per emitted domain event with
  delivery state (`pending` / `delivered` / `failed`), payload, target
  URL, attempt count. Operational dashboard fodder; also the audit
  source-of-truth.
- **`quotation_status_log`** — every status transition with actor and
  timestamp.
- **Log mailer in dev** — `MAIL_MAILER=log` writes
  `QuotationPublishedMail` straight to `storage/logs/laravel.log` so you
  can verify publish flows without an SMTP server.
- **Queued listeners (Phase 1)** — moving to Redis lets us add tracing
  spans across event → listener → webhook attempt without reworking
  call sites.
