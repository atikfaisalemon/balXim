<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('cash_bank_accounts', function (Blueprint $table) {
            $table->foreignId('zone_id')->nullable()->after('id')->constrained('zones')->cascadeOnDelete();
            $table->boolean('is_default')->default(false)->after('is_active');
        });

        // Backfill zone_id for existing accounts tied to a zone POP
        $zonePops = DB::table('pops')->whereNotNull('zone_id')->pluck('zone_id', 'id');
        foreach ($zonePops as $popId => $zoneId) {
            DB::table('cash_bank_accounts')
                ->where('pop_id', $popId)
                ->whereNull('zone_id')
                ->update(['zone_id' => $zoneId]);
        }

        // Ensure every existing Zone has a non-deletable default bank/cash account in its name
        $zones = DB::table('zones')->get();
        foreach ($zones as $zone) {
            $existing = DB::table('cash_bank_accounts')
                ->where('zone_id', $zone->id)
                ->orderBy('id')
                ->first();

            if ($existing) {
                DB::table('cash_bank_accounts')
                    ->where('id', $existing->id)
                    ->update(['is_default' => true]);
            } else {
                DB::table('cash_bank_accounts')->insert([
                    'zone_id' => $zone->id,
                    'name' => $zone->name,
                    'type' => 'cash',
                    'pop_id' => $zone->pop_id,
                    'current_balance' => 0.00,
                    'cash_limit' => 0.00,
                    'is_active' => true,
                    'is_default' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cash_bank_accounts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('zone_id');
            $table->dropColumn('is_default');
        });
    }
};
