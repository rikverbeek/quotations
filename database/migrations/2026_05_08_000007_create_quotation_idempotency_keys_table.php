<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `quotation_idempotency_keys` — replay protection for /convert.
 *
 * The convert endpoint requires `Idempotency-Key`; the same key + the
 * same quotation returns the cached response without calling the
 * downstream Orders service a second time.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('quotation_idempotency_keys', function (Blueprint $table) {
            $table->id();
            $table->string('idempotency_key', 128);
            $table->string('quotation_uuid', 64);
            $table->string('order_id', 64)->nullable();
            $table->json('response_payload')->nullable();
            $table->timestamps();
            $table->unique(['idempotency_key', 'quotation_uuid']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotation_idempotency_keys');
    }
};
