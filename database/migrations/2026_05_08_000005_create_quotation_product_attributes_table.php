<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** `quotation_product_attributes` — configurable-product option snapshots per line. */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('quotation_product_attributes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quotation_product_id')->constrained('quotation_products')->cascadeOnDelete();
            $table->unsignedInteger('product_option_id')->default(0);
            $table->string('product_option', 32);
            $table->unsignedInteger('product_option_value_id')->default(0);
            $table->text('product_option_value');
            $table->text('product_option_value_comment')->nullable();
            $table->decimal('price', 15, 4)->default(0);
            $table->char('price_prefix', 1)->default('+');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotation_product_attributes');
    }
};
