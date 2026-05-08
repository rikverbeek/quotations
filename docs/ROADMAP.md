# Roadmap — sba_quotations

The standalone Quotations service is the destination. The legacy
`quotation.php` page and the Cadre `Quotation` namespace inside
`sba_developer` will be migrated **to** this service. This document
plans that migration as a sequence of GO/NO-GO gates.

```
Phase 0     Phase 1            Phase 2          Phase 3         Phase 4         Phase 5
Standalone  Real integrations  Migration        Read            Write           Decommission
runnable    (HTTP, queues,     cutover          switchover      switchover      legacy
(DONE)      Postgres, PDF)     (dual-write)     (legacy reads   (legacy writes  (delete legacy
                                                from this svc)  go away)        code + tables)
   │            │                  │                │               │               │
   ▼            ▼                  ▼                ▼               ▼               ▼
  GO          GO/NOGO            GO/NOGO          GO/NOGO         GO/NOGO         GO/NOGO
```

---

## Phase 0 — Standalone runnable scaffold (DONE — 2026-05-08)

**Outcome:** A standalone Laravel 13 service that runs end-to-end on a
clean machine with `composer install` + `php artisan migrate` +
`php artisan serve`, with a passing test suite and the Quotations
domain implemented.

**Done when:**

- [x] Laravel 13 + Sanctum installed and configured.
- [x] 11 quotation REST endpoints registered + 1 payment webhook
      (16 routes total including framework / Sanctum / storage).
- [x] 5 `quotation_*` migrations + `webhook_events` +
      `quotation_idempotency_keys` + Sanctum personal-access-tokens.
- [x] Real Eloquent models: `Quotation`, `QuotationProduct`,
      `QuotationContact`, `QuotationStatusLog`,
      `QuotationProductAttribute`.
- [x] Real services: `QuotationService` (recomputes totals correctly),
      `QuotationQueryService`, `QuotationAccessTokenService`,
      `QuotationPdfService`.
- [x] Real listeners writing to `webhook_events`:
      `FanOutWebhookEvent`, `LogQuotationStatusChange`,
      `SendPublishedQuotationEmail`.
- [x] `QuotationPublishedMail` mailable rendered through the `log`
      mail driver in dev.
- [x] Signed-URL public view via `ValidateQuotationAccess` middleware.
- [x] `Idempotency-Key` enforced on `POST /api/quotations/{uuid}/convert`.
- [x] In-process fake Orders client used when
      `services.orders.base_url` is empty.
- [x] `LegacyCustomerClient` + `LegacyProductClient` interfaces in
      place (Phase 1 ships HTTP implementations).
- [x] SQLite dev DB (`database/database.sqlite`, gitignored).
- [x] 9 / 9 feature tests passing (32 assertions): anonymous RFQ,
      unauthenticated index rejected, public-view signed-token gating,
      publish dispatches event + emails customer, update recomputes
      totals, PDF endpoint, payment webhook records event + advances
      status.
- [x] `docs/{README,ARCHITECTURE,ROADMAP,API}.md` describe the
      standalone-first reality.

**GO → Phase 1:** Rik signs off on PostgreSQL vs MySQL and the mail /
queue / PDF library choices (see Open questions at the bottom).

**Rollback:** N/A — this is the starting state.

---

## Phase 1 — Real integrations

**Outcome:** Service is production-shaped: real DB, real outbound
clients, real mail, real queue, real PDF.

**Done when:**

- [ ] PostgreSQL or MySQL configured (Rik to choose); migrations run
      cleanly on the chosen engine; SQLite remains the test DB.
- [ ] `HttpLegacyCustomerClient` + `HttpLegacyProductClient` implemented
      against the legacy storefront's REST surface, with a circuit
      breaker and per-process cache.
- [ ] Real `OrdersClient` (Guzzle + retry + Idempotency-Key forwarding);
      `FakeOrdersClient` retired or kept as a test double only.
- [ ] PDF rendering through a real engine (spatie/laravel-pdf or
      barryvdh/laravel-dompdf — Rik to choose). `/pdf` endpoint returns
      `application/pdf`.
- [ ] Real mail driver (SMTP or SES); `QuotationPublishedMail` lands in
      a real inbox in staging.
- [ ] All listeners (`SendPublishedQuotationEmail`, `FanOutWebhookEvent`,
      `LogQuotationStatusChange`) declare `ShouldQueue`; Redis queue
      backend wired; failed-jobs table + DLQ visibility.
- [ ] CORS configured for the legacy storefront origin.
- [ ] Health-check endpoint (`/up` already exists; verify it touches DB
      + Redis when Phase 1 ships).

**GO → Phase 2:** Staging environment runs the service for ≥ 7 days
with no manual intervention; webhook fan-out succeeds against a real
subscriber.

**Rollback:** Revert config to Phase 0 defaults (SQLite, log mailer,
fake Orders client). The service still runs.

---

## Phase 2 — Migration cutover (dual-write)

**Outcome:** Every quotation written through the legacy storefront also
lands in this service. Reads still come from the legacy DB.

**Done when:**

- [ ] Legacy `quotation.php` and the Cadre Quotation surfaces in
      `cadre/application/Http/Controllers/SurfaceApi/Quotation/*` mirror
      every write to this service via REST (best-effort, logged on
      failure, never blocks the legacy write).
- [ ] Mirror includes: RFQ submit, edit, publish, accept, convert,
      delete, status changes.
- [ ] Backfill job copies historical quotations from the legacy DB into
      this service's DB; checksums confirm parity.
- [ ] Side-by-side parity tests: PHPUnit feature tests in this repo,
      Playwright tests in `sba_developer` exercise the legacy UI and
      assert that this service's DB matches.
- [ ] Mirror failures are surfaced in the `webhook_events`-style ledger
      (or equivalent) for investigation.

**GO → Phase 3:** Mirror parity ≥ 99.9 % over 30 days; backfill
checksums clean.

**Rollback:** Disable the mirror. Legacy continues as sole source of
truth. This service retains its data but stops receiving new writes.

---

## Phase 3 — Read switchover

**Outcome:** The legacy storefront reads quotations from this service.
Cadre's `QuotationRouter` becomes a thin pass-through.

**Done when:**

- [ ] `quotation.php` proxies all reads (list, show, public-view,
      PDF) to this service.
- [ ] `cadre/application/Routes/Http/SurfaceApi/QuotationRouter.php`
      forwards to this service's REST endpoints.
- [ ] Page-load latency for legacy quotation views is within budget
      (Rik to set the threshold).
- [ ] Legacy DB still receives writes (via the Phase 2 dual-write
      path); reads are fully out of the legacy DB.

**GO → Phase 4:** 14 days of read traffic served from this service with
zero customer-visible regressions.

**Rollback:** Flip the read flag back to the legacy DB. Dual-write
keeps the data in sync, so rollback is a config change.

---

## Phase 4 — Write switchover

**Outcome:** This service is the sole writer. Legacy `quotation.php`
and the Cadre Quotation controllers no longer write to the legacy DB.

**Done when:**

- [ ] Storefront submits RFQs directly to this service (either via
      CORS-allowed POSTs from the browser, or via a thin storefront BFF
      — see Open questions).
- [ ] Admin actions (publish / edit / convert / delete) are issued from
      the legacy admin against this service's REST endpoints.
- [ ] Legacy `quotation.php` and the Cadre controllers stop writing to
      the legacy quotation tables.
- [ ] Dual-write is removed; mirror code deleted.

**GO → Phase 5:** 30 days of production traffic with this service as
sole writer, zero rollback events.

**Rollback:** Re-enable dual-write from Phase 2; route writes back to
legacy. Investigate, fix, retry.

---

## Phase 5 — Decommission legacy

**Outcome:** The legacy quotation code is gone. Quotation tables move
out of the legacy DB.

**Done when:**

- [ ] Delete `quotation.php` from the storefront root.
- [ ] Delete `includes/Vendre/Admin/Page/Quotations.php`.
- [ ] Delete `cadre/application/Concepts/Quotation/`.
- [ ] Delete `cadre/application/Models/Eloquent/Quotation*.php`.
- [ ] Delete `cadre/application/Routes/Http/SurfaceApi/QuotationRouter.php`.
- [ ] Delete `cadre/application/Http/Controllers/SurfaceApi/Quotation/*`.
- [ ] Archive the Cadre Quotation namespace (tag the last commit).
- [ ] Drop the legacy quotation tables from the legacy DB; this
      service's DB is now the only home for quotation data.
- [ ] Update internal docs and runbooks to remove references.

**GO → done.** Ship the deletion PR. Tag the release.

**Rollback:** Restore the deleted code from the archive tag and
re-enable dual-write. (Don't.)

---

## Open questions for Rik

1. **Database engine** — PostgreSQL or MySQL for Phase 1?
2. **Mail driver** — SMTP (which host?) or AWS SES?
3. **PDF library** — spatie/laravel-pdf (Chromium-backed, modern) or
   barryvdh/laravel-dompdf (pure PHP, lighter ops)?
4. **Queue backend** — confirm Redis, or use the database driver to
   keep ops simple in Phase 1?
5. **Public RFQ endpoint at Phase 4** — direct CORS POST from the
   storefront browser to this service, or a thin Laravel storefront
   BFF that forwards?
