<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `quotations` — aggregate root.
 *
 * Derived from sba_developer/_sba.sql `CREATE TABLE quotations`. Differences vs legacy:
 *   - Adds `status` (denormalised; legacy reconstructed it from quotation_status_logs).
 *   - Adds totals (subtotal/tax_total/grand_total) so list views don't need joins.
 *   - Keeps integer `id` for legacy parity; `uuid` is the public identifier.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('quotations', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('request_for_quotation_id')->nullable();
            $table->uuid('uuid')->unique();
            $table->unsignedInteger('customer_id')->nullable()->index();
            $table->unsignedInteger('admin_id')->nullable()->index();
            $table->unsignedInteger('language_id');
            $table->unsignedInteger('currency_id')->nullable();
            $table->unsignedInteger('customer_group_id')->nullable();
            $table->unsignedInteger('market_id')->nullable()->index();
            $table->string('status', 32)->default('draft')->index();
            $table->date('expires_at')->nullable()->index();
            $table->decimal('subtotal', 15, 4)->default(0);
            $table->decimal('tax_total', 15, 4)->default(0);
            $table->decimal('grand_total', 15, 4)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotations');
    }
};
