<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('waitlists', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bottle_variant_id')->constrained()->cascadeOnDelete();
            $table->string('customer_phone', 32)->index();
            $table->enum('status', ['pending', 'notified'])->default('pending')->index();
            $table->timestamps();

            $table->index('created_at');
            $table->index(['product_id', 'bottle_variant_id', 'status']);
            $table->index(['customer_phone', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('waitlists');
    }
};
