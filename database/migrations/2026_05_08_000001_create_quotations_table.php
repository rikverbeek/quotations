<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `quotations` — aggregate root (standalone-service shape, Phase 0).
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
            $table->unsignedInteger('language_id')->nullable();
            $table->unsignedInteger('currency_id')->nullable();
            $table->unsignedInteger('customer_group_id')->nullable();
            $table->unsignedInteger('market_id')->nullable()->index();
            $table->string('status', 32)->default('draft')->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('converted_at')->nullable();
            $table->timestamp('expired_at')->nullable();
            $table->date('expires_at')->nullable()->index();
            $table->decimal('subtotal', 15, 4)->default(0);
            $table->decimal('tax_total', 15, 4)->default(0);
            $table->decimal('grand_total', 15, 4)->default(0);
            $table->string('order_id', 64)->nullable()->index();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotations');
    }
};
