<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `quotation_status_logs` — append-only audit trail.
 * Adds `from_status`/`to_status` strings for richer audit (legacy only had numeric status_id).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('quotation_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quotation_id')->constrained('quotations')->cascadeOnDelete();
            $table->unsignedInteger('customer_id')->nullable();
            $table->unsignedInteger('admin_id')->nullable();
            $table->unsignedInteger('status_id')->default(0);
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['quotation_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotation_status_logs');
    }
};
