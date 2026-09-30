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
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('pop_id')->nullable()->constrained('pops')->nullOnDelete();
        });

        Schema::table('subscribers', function (Blueprint $table) {
            $table->foreignId('pop_id')->nullable()->constrained('pops')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pop_id');
        });

        Schema::table('subscribers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pop_id');
        });
    }
};
