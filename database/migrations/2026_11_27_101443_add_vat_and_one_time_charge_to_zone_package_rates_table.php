<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('zone_package_rates', function (Blueprint $table) {
            $table->decimal('vat_percent', 5, 2)->default(0);
            $table->decimal('one_time_charge', 10, 2)->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('zone_package_rates', function (Blueprint $table) {
            $table->dropColumn(['vat_percent', 'one_time_charge']);
        });
    }
};
