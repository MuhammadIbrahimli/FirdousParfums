<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('note_product', function (Blueprint $table): void {
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('note_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['top', 'heart', 'base'])->index();

            $table->unique(['product_id', 'note_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('note_product');
    }
};
