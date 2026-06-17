<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bottle_variants', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('bottle_design_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('volume_ml');
            $table->decimal('bottle_price', 8, 2);
            $table->unsignedInteger('stock')->default(0)->index();
            $table->timestamps();

            $table->unique(['bottle_design_id', 'volume_ml']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bottle_variants');
    }
};
