# sba_quotations

Standalone-service **scaffold** for the Quotations bounded context that
today lives inside the [`sba_developer`](../sba_developer) monolith.

## What this is

A Laravel 13 sketch of the future-state Quotations microservice. It exists
as a **sandbox + design target** — not a runnable service. Every PHP class
under `app/` is a typed signature with a `// TODO` body or a
`throw new \LogicException('Not implemented')` stub. Migrations are real
Laravel blueprints; routes resolve to controller stubs; tests are
`markTestIncomplete()`.

## Why a sibling repo, not a fork

The Squad's recommendation (Holden, 2026-05-07) is **module-in-monolith
first**: build Quotations as `App\Modules\Quotations\…` inside the
existing `laravel/` workspace, prove the boundaries in production, and
**only then** extract into this repo when the promotion triggers fire
(see [docs/ROADMAP.md](docs/ROADMAP.md#phase-3-promotion-trigger-evaluation)).

This repo is the **target shape** of that extraction. Keeping it visible
now means:

- We can pressure-test the design (events, public surface, auth model)
  without committing to extraction.
- The eventual `git filter-repo` / cherry-pick of the module folder has a
  pre-agreed destination layout to land into.
- Cross-team conversations have a concrete artefact instead of a doc.

## Status

| | |
|---|---|
| Phase | **0 — Scaffold** |
| Runnable | No |
| Tests pass | All `markTestIncomplete()` |
| DB migrations applied | No (intentional — no DB configured) |

## Get started locally

```bash
composer install
cp .env.example .env
php artisan key:generate
# Optional — only if you want to render structure in tinker:
php artisan migrate           # uses sqlite by default; see .env.example
```

You will not get a working API. You will get a project that boots.

## Layout

```
app/
├── DTOs/              Inbound payload value objects
├── Events/            Domain events (QuotationCreated, *Published, *StatusChanged, ...)
├── Http/
│   ├── Controllers/   Api\QuotationApiController (9 endpoints), Webhook\PaymentCallback
│   ├── Middleware/    ValidateQuotationAccess (signed-token gate)
│   ├── Requests/      FormRequest validators
│   └── Resources/     JSON serialisers
├── Listeners/         Email, webhook fan-out, status audit
├── Models/            Quotation, QuotationProduct, QuotationContact, ...
├── Policies/          QuotationPolicy
├── Providers/         QuotationServiceProvider (event wiring)
├── Repositories/      Persistence boundary
└── Services/          QuotationService (write), QuotationQueryService (read), Pdf, AccessToken
database/migrations/   5 quotation-domain tables
routes/api.php         9 REST endpoints + payment webhook
tests/Feature/         Behavioural intent (incomplete)
docs/                  README · ROADMAP · ARCHITECTURE · API
```

## Pointers

- **Plan & gates** → [docs/ROADMAP.md](docs/ROADMAP.md)
- **Shape & risks** → [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md)
- **Endpoint contracts** → [docs/API.md](docs/API.md)

## Parent repo

The legacy implementation that this scaffold mirrors lives at
`../sba_developer` — see in particular:

- `cadre/application/Models/Eloquent/Quotation*.php`
- `cadre/application/Routes/Http/SurfaceApi/QuotationRouter.php`
- `cadre/application/Http/Controllers/SurfaceApi/Quotation/`
- `cadre/application/Concepts/Quotation/`
- `_sba.sql` — `CREATE TABLE quotations` + 5 sibling tables.
