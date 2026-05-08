<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Conversion-path tests: accepted quotation -> order via Orders service.
 *
 * SCAFFOLD: incomplete; documents the contract the service layer must honour.
 */
class QuotationConversionTest extends TestCase
{
    public function test_only_accepted_quotation_can_be_converted(): void
    {
        $this->markTestIncomplete('TODO: status != accepted -> 422.');
    }

    public function test_convert_returns_order_id_and_marks_quotation_converted(): void
    {
        $this->markTestIncomplete('TODO: 201 + order_id, status transitions to converted, event dispatched.');
    }

    public function test_convert_is_idempotent_under_retry(): void
    {
        $this->markTestIncomplete('TODO: same Idempotency-Key -> same order_id, no duplicate Orders call.');
    }

    public function test_convert_failure_does_not_advance_quotation_status(): void
    {
        $this->markTestIncomplete('TODO: Orders service 5xx -> quotation stays accepted, retry possible.');
    }
}
