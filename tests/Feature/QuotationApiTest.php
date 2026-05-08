<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\QuotationCreated;
use App\Events\QuotationPublished;
use App\Listeners\SendPublishedQuotationEmail;
use App\Models\Quotation;
use App\Models\User;
use App\Services\QuotationAccessTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class QuotationApiTest extends TestCase
{
    use RefreshDatabase;

    private function rfqPayload(): array
    {
        return [
            'lines' => [
                ['product_id' => 101, 'quantity' => 2, 'price' => 50.00, 'comment' => 'engrave AC'],
            ],
            'contact' => [
                'email_address' => 'buyer@example.test',
                'first_name' => 'Bo',
                'company_name' => 'Bo Industries',
            ],
            'language_id' => 1,
            'currency_id' => 1,
            'note' => 'Need before June.',
        ];
    }

    public function test_anonymous_can_submit_request_for_quotation(): void
    {
        Event::fake([QuotationCreated::class]);

        $response = $this->postJson('/api/quotations/request', $this->rfqPayload());

        $response->assertStatus(201)
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonStructure(['data' => ['uuid', 'status', 'totals' => ['grand_total']]]);

        $this->assertSame(1, Quotation::count());
        $q = Quotation::first();
        $this->assertSame('100.0000', (string) $q->subtotal);
        $this->assertSame('100.0000', (string) $q->grand_total);

        Event::assertDispatched(QuotationCreated::class);
    }

    public function test_unauthenticated_index_is_rejected(): void
    {
        $this->getJson('/api/quotations')->assertStatus(401);
    }

    public function test_public_view_requires_valid_signed_token(): void
    {
        $q = Quotation::create([
            'language_id' => 1,
            'status' => 'published',
        ]);

        $this->getJson("/api/quotations/{$q->uuid}/public")->assertStatus(401);
        $this->getJson("/api/quotations/{$q->uuid}/public?token=garbage.deadbeef")->assertStatus(401);

        $tokens = app(QuotationAccessTokenService::class);
        $valid = $tokens->issue($q, ['view']);
        $this->getJson("/api/quotations/{$q->uuid}/public?token={$valid}")
            ->assertStatus(200)
            ->assertJsonPath('data.uuid', $q->uuid);
    }

    public function test_publish_dispatches_published_event_and_emails_customer(): void
    {
        Event::fake([QuotationPublished::class]);

        $user = User::factory()->create();
        Sanctum::actingAs($user, ['admin']);

        $create = $this->postJson('/api/quotations/request', $this->rfqPayload())->assertStatus(201);
        $uuid = $create->json('data.uuid');

        $this->postJson("/api/quotations/{$uuid}/publish")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'published');

        Event::assertDispatched(QuotationPublished::class);

        // Verify the listener mails the contact when invoked directly.
        Mail::fake();
        $q = Quotation::where('uuid', $uuid)->firstOrFail()->load('contact');
        (new SendPublishedQuotationEmail())
            ->handle(new QuotationPublished($q, 'http://example/p'));
        Mail::assertSent(\App\Mail\QuotationPublishedMail::class, function (\App\Mail\QuotationPublishedMail $mail) {
            $tos = collect($mail->to ?? [])->pluck('address')->all();
            return in_array('buyer@example.test', $tos, true);
        });
    }

    public function test_update_recomputes_totals(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['admin']);

        $create = $this->postJson('/api/quotations/request', $this->rfqPayload())->assertStatus(201);
        $uuid = $create->json('data.uuid');

        $resp = $this->patchJson("/api/quotations/{$uuid}", [
            'lines' => [
                ['product_id' => 101, 'quantity' => 5, 'price' => 20.00, 'discount_percent' => 10],
            ],
        ])->assertStatus(200);

        // 5 * 20 * 0.9 = 90.0000
        $this->assertSame('90.0000', $resp->json('data.totals.grand_total'));
    }

    public function test_pdf_endpoint_returns_html_for_now(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $create = $this->postJson('/api/quotations/request', $this->rfqPayload())->assertStatus(201);
        $uuid = $create->json('data.uuid');

        $resp = $this->get("/api/quotations/{$uuid}/pdf");
        $resp->assertStatus(200);
        $this->assertStringContainsString('Quotation', (string) $resp->getContent());
    }

    public function test_payment_webhook_records_event_and_advances_status(): void
    {
        $q = Quotation::create(['language_id' => 1, 'status' => 'published']);

        $this->postJson('/api/webhooks/payments/briqpay', [
            'quotation_uuid' => $q->uuid,
            'status' => 'accepted',
        ])->assertStatus(200);

        $this->assertDatabaseHas('webhook_events', [
            'direction' => 'inbound',
            'source' => 'briqpay',
            'quotation_uuid' => $q->uuid,
        ]);
        $this->assertSame('accepted', $q->fresh()->status);
    }
}
