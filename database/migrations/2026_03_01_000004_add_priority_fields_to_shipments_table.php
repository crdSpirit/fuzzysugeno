<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->string('priority_label', 20)->nullable()->after('fuzzy_score');
            $table->json('fuzzy_detail')->nullable()->after('priority_label');
            $table->timestamp('calculated_at')->nullable()->after('fuzzy_detail');
            $table->timestamp('shipped_at')->nullable()->after('shipping_cost');
            $table->timestamp('delivered_at')->nullable()->after('shipped_at');
        });

        // Pindahkan nilai lama (Cepat/Normal/Lambat) ke label baru.
        DB::table('shipments')->where('delivery_decision', 'Cepat')->update(['priority_label' => 'Tinggi']);
        DB::table('shipments')->where('delivery_decision', 'Normal')->update(['priority_label' => 'Sedang']);
        DB::table('shipments')->where('delivery_decision', 'Lambat')->update(['priority_label' => 'Rendah']);

        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn('delivery_decision');
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->enum('delivery_decision', ['Cepat', 'Normal', 'Lambat'])->nullable()->after('fuzzy_score');
        });

        DB::table('shipments')->where('priority_label', 'Tinggi')->update(['delivery_decision' => 'Cepat']);
        DB::table('shipments')->whereIn('priority_label', ['Sedang', 'Mendesak'])->update(['delivery_decision' => 'Normal']);
        DB::table('shipments')->where('priority_label', 'Rendah')->update(['delivery_decision' => 'Lambat']);

        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn([
                'priority_label',
                'fuzzy_detail',
                'calculated_at',
                'shipped_at',
                'delivered_at',
            ]);
        });
    }
};
