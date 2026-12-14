<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_trips', function (Blueprint $table) {
            $table->id();
            $table->date('trip_date');
            $table->foreignId('zone_id')->constrained('zones')->cascadeOnDelete();
            $table->unsignedInteger('vehicle_no');
            $table->decimal('total_load', 10, 2)->default(0);
            $table->string('status', 20)->default('planned');
            $table->timestamps();
        });

        Schema::table('shipments', function (Blueprint $table) {
            $table->foreignId('delivery_trip_id')->nullable()->after('delivered_at')
                ->constrained('delivery_trips')->nullOnDelete();
            $table->unsignedInteger('stop_sequence')->nullable()->after('delivery_trip_id');
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('delivery_trip_id');
            $table->dropColumn('stop_sequence');
        });

        Schema::dropIfExists('delivery_trips');
    }
};
