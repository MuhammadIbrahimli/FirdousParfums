<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('bottle_variants')->update(['bottle_price' => '0.00']);
    }

    public function down(): void
    {
        // Historical bottle prices cannot be restored after zeroing.
    }
};
