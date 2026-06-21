<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropForeign(['bottle_variant_id']);
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->foreign('bottle_variant_id')
                ->references('id')
                ->on('bottle_variants')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropForeign(['bottle_variant_id']);
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->foreign('bottle_variant_id')
                ->references('id')
                ->on('bottle_variants')
                ->restrictOnDelete();
        });
    }
};
