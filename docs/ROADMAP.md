# Roadmap — Quotations service path

> Adapted from Holden's 5-phase plan for the in-monolith module, reframed
> for the standalone-service path. The standalone repo (this one) is the
> **destination**; the in-monolith module is the **vehicle** that gets us
> there safely.

## Timeline (target — illustrative, not committed)

```
                       ┌──────────────────────────── this repo gets real ──────────┐
Phase 0   Phase 1            Phase 2              Phase 3            Phase 4   Phase 5
Scaffold  Module-in-monolith Module hardens       Promotion triggers Extract   Decommission
(now)     (next 1-2 sprints) (until triggers fire)evaluation         ↓         monolith module
   │         │                  │                     │              ↓             │
   │         │                  │                     │           cut-over         │
   ▼         ▼                  ▼                     ▼              ▼             ▼
  GO       GO/NOGO           GO/NOGO              GO/NOGO         GO/NOGO        GO/NOGO
```

## Phase 0 — Scaffold (this commit)

**Outcome:** This repo exists with the future-state shape sketched.

**Done when:**

- [x] Laravel 13 project scaffolded.
- [x] Models, services, DTOs, events, listeners, policies, controllers,
      requests, resources, middleware, provider, repository all sketched.
- [x] 5 migrations land canonical schema.
- [x] 9 REST endpoints registered in `routes/api.php`.
- [x] `composer dump-autoload` resolves all namespaces.
- [x] `docs/{README,ROADMAP,ARCHITECTURE,API}.md` published.

**GO → Phase 1:** Holden's module-in-monolith design accepted by Rik.
**NO-GO:** Different bounded context wins the next extraction slot.

---

## Phase 1 — Build the module inside the monolith

**Outcome:** Quotations lives as `App\Modules\Quotations\…` in
`sba_developer/laravel/`, behind a feature flag, dual-writing if needed.

**Work:**

- Create the module tree inside `sba_developer/laravel/` mirroring this
  repo's `app/` layout (with the `Modules/Quotations/` namespace prefix).
- Re-implement the existing 8 cadre Quotation endpoints behind the
  module's controllers — the cadre routes proxy to the module.
- Add `QuotationServiceProvider` to the monolith's bootstrap.
- Domain events fire; FanOutWebhookEvent is feature-flagged off until
  Phase 2.

**This sandbox during Phase 1:** **design-reference only.** No code is
copied here. Schema/contract changes flow monolith → this repo as
documentation updates.

**GO → Phase 2:**
- All legacy quotation surfaces routed through the module.
- Zero regressions in `tests/Browser/quotation*` (Playwright).
- Customer-visible behaviour unchanged.

**NO-GO:** Significant test failures or behavioural drift. Hold here.

---

## Phase 2 — Module hardens, GA in monolith

**Outcome:** The module is the only quotation code path. The legacy
controllers/routes are deleted from `cadre/`.

**Work:**

- Delete `cadre/application/Http/Controllers/SurfaceApi/Quotation/*`.
- Delete `cadre/application/Routes/Http/SurfaceApi/QuotationRouter.php`.
- Move quotation Eloquent models into the module namespace.
- Turn on FanOutWebhookEvent with at least one real subscriber.
- Add module-level metrics + tracing.

**GO → Phase 3:** Module has been GA for ≥ 1 quarter without rollback.
Domain events are consumed by ≥ 2 internal subscribers.

---

## Phase 3 — Promotion trigger evaluation

**Outcome:** A YES/NO decision on extracting the module into this repo.

**Promotion triggers — extract when ANY of these fires** (Holden's list):

1. Quotation traffic forces independent scaling decisions (autoscaling
   the monolith just to absorb RFQ spikes).
2. A separate team owns Quotations end-to-end and friction in the shared
   monolith repo measurably slows them.
3. Compliance / data-residency requires a dedicated Quotations DB.
4. A non-PHP consumer (mobile, partner integration, BI) needs a stable
   public REST contract that's awkward to expose from the monolith.
5. Deploy cadence for Quotations needs to diverge from the monolith
   (faster or slower) and feature flags can no longer paper over it.
6. The blast radius of a quotation bug now affects unrelated checkout
   flows — physical isolation is cheaper than continued coupling.

**GO → Phase 4:** ≥ 1 trigger fires; cost/benefit accepted by Rik + Lead.
**NO-GO:** Stay at Phase 2 indefinitely. This repo remains a sandbox.

---

## Phase 4 — Extract module → standalone service (this repo)

**Outcome:** This repo is the production Quotations service.

**Work (in order):**

1. **Parity tests**: copy module's feature tests here, ensure they pass
   against the standalone DB schema.
2. **Dual-write**: monolith module writes to BOTH cadre DB and this
   service (via REST). Read still served from cadre DB.
3. **Read cut-over**: storefront BFF + admin UI read from this service.
   Monolith module becomes a thin proxy for backwards compatibility.
4. **Write cut-over**: monolith module stops writing to cadre DB. This
   service is sole writer.
5. **Backfill**: one-shot migration of historical rows into this
   service's DB.

**GO → Phase 5:** 30 days of production traffic with this service as
sole writer, zero rollback events, error budget healthy.

**NO-GO:** Roll back to dual-write or read-cut-over previous step.
Investigate, fix, retry. Never skip a step.

---

## Phase 5 — Decommission monolith module

**Outcome:** `sba_developer/laravel/app/Modules/Quotations/` deleted.

**Work:**

- Remove the module directory and its provider registration.
- Replace the monolith's quotation BFF endpoints with thin proxies to
  this service (or remove if the FE talks to this service directly).
- Update internal docs.

**GO → done.** Ship the deletion PR. Tag the release. Celebrate.
