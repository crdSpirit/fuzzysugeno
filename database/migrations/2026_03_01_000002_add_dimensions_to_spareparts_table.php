<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spareparts', function (Blueprint $table) {
            $table->decimal('width_mm', 6, 2)->nullable()->after('size');
            $table->decimal('aspect_ratio', 6, 2)->nullable()->after('width_mm');
            $table->decimal('rim_inch', 5, 2)->nullable()->after('aspect_ratio');
            $table->decimal('outer_diameter_mm', 8, 2)->nullable()->after('rim_inch');
            $table->decimal('volume_m3', 10, 6)->nullable()->after('outer_diameter_mm');
            $table->dropColumn('fuzzy_weight_value');
        });
    }

    public function down(): void
    {
        Schema::table('spareparts', function (Blueprint $table) {
            $table->tinyInteger('fuzzy_weight_value')->nullable()->after('weight');
            $table->dropColumn([
                'width_mm',
                'aspect_ratio',
                'rim_inch',
                'outer_diameter_mm',
                'volume_m3',
            ]);
        });
    }
};
