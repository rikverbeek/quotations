<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `webhook_events` — outbound + inbound webhook audit log.
 *
 * Outbound: every domain event that FanOutWebhookEvent processes lands
 * here as a row, regardless of whether a remote subscriber is configured.
 * Inbound: PaymentCallbackController persists every callback payload so
 * we have a tamper-resistant record of what each provider sent.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('direction', 16); // 'outbound' | 'inbound'
            $table->string('source', 64);    // event class or provider slug
            $table->string('event_type', 128);
            $table->string('quotation_uuid', 64)->nullable()->index();
            $table->json('payload');
            $table->string('delivery_status', 32)->default('recorded');
            $table->text('delivery_error')->nullable();
            $table->timestamps();
            $table->index(['direction', 'event_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_events');
    }
};
