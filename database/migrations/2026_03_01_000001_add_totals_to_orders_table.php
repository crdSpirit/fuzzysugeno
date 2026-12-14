<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('submitted_at')->nullable()->after('order_date');
            $table->decimal('total_volume', 10, 6)->nullable()->after('total_weight');
            $table->decimal('total_load', 10, 2)->nullable()->after('total_volume');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['submitted_at', 'total_volume', 'total_load']);
        });
    }
};
