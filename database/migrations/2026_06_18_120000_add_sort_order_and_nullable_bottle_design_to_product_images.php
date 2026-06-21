<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_images', function (Blueprint $table): void {
            $table->dropForeign(['bottle_design_id']);
        });

        Schema::table('product_images', function (Blueprint $table): void {
            $table->foreignId('bottle_design_id')->nullable()->change();
            $table->unsignedTinyInteger('sort_order')->default(0)->after('is_default');
            $table->foreign('bottle_design_id')->references('id')->on('bottle_designs')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('product_images', function (Blueprint $table): void {
            $table->dropForeign(['bottle_design_id']);
        });

        Schema::table('product_images', function (Blueprint $table): void {
            $table->dropColumn('sort_order');
            $table->foreignId('bottle_design_id')->nullable(false)->change();
            $table->foreign('bottle_design_id')->references('id')->on('bottle_designs')->cascadeOnDelete();
        });
    }
};
