<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `quotation_products` — line items.
 * Derived from legacy `quotation_products`. `product_id` is intentionally
 * NOT a foreign key in the standalone-service shape (cross-service ref).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('quotation_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quotation_id')->constrained('quotations')->cascadeOnDelete();
            $table->unsignedInteger('product_id');
            $table->string('product_model', 60)->nullable();
            $table->string('product_name', 250)->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('price', 15, 4)->default(0);
            $table->unsignedTinyInteger('discount_percent')->default(0);
            $table->text('comment')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotation_products');
    }
};
