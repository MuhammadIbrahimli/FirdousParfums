<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('order_number', 32)->unique();
            $table->string('customer_name');
            $table->string('customer_phone', 32)->index();
            $table->string('customer_email')->nullable()->index();
            $table
                ->enum('delivery_method', [
                    'sumgayit_courier',
                    'baku_metro_inside',
                    'baku_metro_outside',
                    'national_post',
                ])
                ->index();
            $table->string('metro_station')->nullable()->index();
            $table->text('delivery_address_notes')->nullable();
            $table->date('delivery_date')->index();
            $table->string('delivery_slot', 32)->index();
            $table->decimal('total_price', 10, 2);
            $table
                ->enum('status', [
                    'new',
                    'confirmed',
                    'in_production',
                    'ready_for_delivery',
                    'dispatched',
                    'completed',
                    'cancelled',
                ])
                ->default('new')
                ->index();
            $table
                ->enum('payment_method', [
                    'cash_on_delivery',
                    'card_transfer_on_delivery',
                    'card_prepayment',
                ])
                ->index();
            $table->enum('payment_status', ['pending', 'paid', 'failed'])->default('pending')->index();
            $table->timestamps();

            $table->index('created_at');
            $table->index(['delivery_date', 'delivery_slot', 'status']);
            $table->index(['customer_phone', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
