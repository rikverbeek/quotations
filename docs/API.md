# API — Quotations service

Contract sketch. Not OpenAPI. Authoritative once Phase 4 (extraction) starts.

## Conventions

- **Base path:** `/api/quotations`
- **Content type:** `application/json` for request + response.
- **IDs:** `uuid` is the public identifier; integer `id` is internal.
- **Timestamps:** ISO 8601 UTC (`2026-05-08T14:23:00Z`).
- **Money:** decimal strings with 4 fractional digits (`"129.0000"`).
- **Pagination:** `?page=N&per_page=M` → response includes `meta.{current_page,last_page,total}`.
- **Idempotency:** mutating endpoints accept `Idempotency-Key: <uuid>` header. Same key + same payload returns the original response; same key + different payload returns `409 Conflict`.

### Auth legend

| Tag | Meaning |
|---|---|
| `sanctum` | `Authorization: Bearer <sanctum-token>` |
| `sanctum:admin` | Sanctum token with `admin` ability |
| `oauth2:quotations.read` | OAuth2 client-credentials with scope (Phase 4+) |
| `signed-token:<scope>` | `?token=<jwt>` or `Authorization: Bearer <jwt>`, scope claim must include `<scope>` |
| `public` | No auth |

### Error envelope

All non-2xx responses share this shape:

```json
{
  "error": {
    "code": "QUOTATION_NOT_FOUND",
    "message": "Human-friendly message.",
    "details": { "uuid": "…" }
  }
}
```

Status code mapping: `400` validation, `401` missing/invalid auth, `403` policy denied, `404` not found, `409` idempotency or state conflict, `422` semantic validation, `429` rate-limit, `5xx` server.

---

## Authentication endpoints

### `POST /api/auth/register`

Create a user and return a Sanctum personal access token.

- **Auth:** `public`
- **Request:**
  ```json
  {
    "name": "Jane Doe",
    "email": "jane@example.com",
    "password": "Password123!",
    "password_confirmation": "Password123!",
    "device_name": "my-app"
  }
  ```
- **Response 201:**
  ```json
  {
    "data": {
      "user": {"id": 1, "name": "Jane Doe", "email": "jane@example.com"},
      "token": "1|..."
    }
  }
  ```

### `POST /api/auth/login`

Authenticate with email/password and return a Sanctum personal access token.

- **Auth:** `public`
- **Request:**
  ```json
  {
    "email": "jane@example.com",
    "password": "Password123!",
    "device_name": "my-app"
  }
  ```
- **Response 200:** same payload shape as register.

### `GET /api/auth/me`

Return the authenticated user profile.

- **Auth:** `sanctum`
- **Response 200:**
  ```json
  {
    "data": {"id": 1, "name": "Jane Doe", "email": "jane@example.com"}
  }
  ```

### `POST /api/auth/logout`

Revoke the current bearer token.

- **Auth:** `sanctum`
- **Response 204:** empty body.

---

## Endpoints

### 1. `GET /api/quotations`

List quotations the caller can see. Filterable.

- **Auth:** `sanctum` (admin sees all in market; customer sees own).
- **Query:** `status`, `customer_id`, `expires_before`, `market_id`, `search`, `page`, `per_page`.
- **Response 200:** `{ "data": [QuotationResource…], "meta": {…}, "links": {…} }`

### 2. `POST /api/quotations/request`

Anonymous or authenticated RFQ submission.

- **Auth:** `public`. Heavy rate-limit per IP + email.
- **Idempotency:** supported.
- **Request:**
  ```json
  {
    "lines": [{"product_id": 123, "quantity": 2, "comment": "engrave with 'AC'"}],
    "contact": {"email_address": "buyer@x.com", "first_name": "…", "company_name": "…"},
    "customer_id": null,
    "language_id": 1,
    "currency_id": 1,
    "market_id": 1,
    "note": "We need this before June."
  }
  ```
- **Response 201:** `QuotationResource` with `status: "draft"`.

### 3. `GET /api/quotations/{uuid}`

Fetch a single quotation (admin/customer-owned).

- **Auth:** `sanctum`. Policy: customer must own it; admin must share market.
- **Response 200:** `QuotationResource` with `products`, `contact`, `statusLogs` eager-loaded.

### 4. `GET /api/quotations/{uuid}/public`

Public-link view (used by the URL emailed to the customer).

- **Auth:** `signed-token:view`.
- **Response 200:** `QuotationResource` (sensitive admin fields stripped).

### 5. `PATCH /api/quotations/{uuid}`

Edit a draft / published quotation. Recomputes totals.

- **Auth:** `sanctum:admin`.
- **Idempotency:** supported.
- **Request:** any subset of `{lines, expires_at, currency_id, note, status}`. Status is restricted to `draft`/`published`/`withdrawn`.
- **Response 200:** updated `QuotationResource`.

### 6. `POST /api/quotations/{uuid}/publish`

Transition `draft → published`. Sends the public-link email.

- **Auth:** `sanctum:admin`.
- **Idempotency:** publishing an already-published quotation is a no-op `200`.
- **Response 200:** `QuotationResource` with `status: "published"`.
- **Side effects:** `QuotationPublished` event → `SendPublishedQuotationEmail` + `FanOutWebhookEvent`.

### 7. `POST /api/quotations/{uuid}/accept`

Customer accepts a published quotation.

- **Auth:** `signed-token:accept` OR `sanctum` (the owning customer).
- **Idempotency:** accepting an already-accepted quotation is a no-op `200`.
- **Request body:** empty (the token + URL identify the quotation and the actor).
- **Response 200:** `QuotationResource` with `status: "accepted"`.
- **Side effects:** `QuotationStatusChanged` event.

### 8. `POST /api/quotations/{uuid}/convert`

Convert an accepted quotation into an order.

- **Auth:** `sanctum` (customer or admin).
- **Idempotency:** **required.** Same `Idempotency-Key` returns the original `order_id`.
- **Request:**
  ```json
  {
    "shipping_address_id": 12,
    "billing_address_id": 12,
    "payment_method": "briqpay",
    "shipping_method": "dhl_express",
    "customer_note": "Leave at reception."
  }
  ```
- **Response 201:** `{ "data": { "order_id": "ord_…", "quotation_uuid": "…" } }`
- **Errors:** `422 QUOTATION_NOT_ACCEPTED` if status ≠ accepted; `502 ORDERS_SERVICE_UNAVAILABLE` if downstream failure (status remains `accepted` — safe to retry).
- **Side effects:** `QuotationConvertedToOrder` event.

### 9. `DELETE /api/quotations/{uuid}`

Soft-delete a quotation (admin only).

- **Auth:** `sanctum:admin`.
- **Response 204:** no body.

### 10. `GET /api/quotations/{uuid}/pdf` (binary, not strictly REST/JSON but part of the surface)

Stream the rendered PDF.

- **Auth:** `sanctum` OR `signed-token:view`.
- **Response 200:** `application/pdf` binary.

---

## Webhook ingress

### `POST /webhooks/payments/{provider}`

Inbound payment provider callback.

- **Auth:** per-provider HMAC signature header, verified inside the controller.
- **Providers:** `briqpay`, `klarna`, `svea` (extensible).
- **Response:** provider-specific format (most expect `200 OK` to acknowledge).
