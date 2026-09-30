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
        Schema::table('subscribers', function (Blueprint $table) {
            $table->foreignId('zone_id')->nullable()->after('pop_id')->constrained('zones')->nullOnDelete();
            $table->foreignId('box_id')->nullable()->after('zone_id')->constrained('distribution_boxes')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subscribers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('box_id');
            $table->dropConstrainedForeignId('zone_id');
        });
    }
};
