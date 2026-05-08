<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Smoke tests for the QuotationApiController surface.
 *
 * SCAFFOLD: every test is currently marked incomplete — they document the
 * intended assertions for the engineer who implements the service layer.
 */
class QuotationApiTest extends TestCase
{
    public function test_anonymous_can_submit_request_for_quotation(): void
    {
        $this->markTestIncomplete('TODO: POST /api/quotations/request returns 201 + uuid.');
    }

    public function test_unauthenticated_index_is_rejected(): void
    {
        $this->markTestIncomplete('TODO: GET /api/quotations without sanctum token -> 401.');
    }

    public function test_public_view_requires_valid_signed_token(): void
    {
        $this->markTestIncomplete('TODO: GET /api/quotations/{uuid}/public?token=… happy + bad-sig + expired.');
    }

    public function test_publish_dispatches_published_event_and_emails_customer(): void
    {
        $this->markTestIncomplete('TODO: Event::fake / Mail::fake assertions.');
    }

    public function test_update_recomputes_totals(): void
    {
        $this->markTestIncomplete('TODO: PATCH lines -> grand_total recalculated.');
    }
}
