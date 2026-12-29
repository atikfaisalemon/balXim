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
        Schema::table('areas', function (Blueprint $table) {
            $table->dropUnique(['name']);
            $table->foreignId('zone_id')->nullable()->after('id')->constrained('zones')->nullOnDelete();
            $table->unique(['zone_id', 'name'], 'areas_zone_id_name_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('areas', function (Blueprint $table) {
            $table->dropUnique('areas_zone_id_name_unique');
            $table->dropConstrainedForeignId('zone_id');
            $table->unique('name');
        });
    }
};
