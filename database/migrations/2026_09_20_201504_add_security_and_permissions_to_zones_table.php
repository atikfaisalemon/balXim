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
        Schema::table('zones', function (Blueprint $table) {
            $table->string('password')->nullable()->after('login_username');
            $table->string('plain_password_hint')->nullable()->after('password');
            $table->json('permissions')->nullable()->after('billing_cycle_change_allowed');
            $table->date('billing_date')->nullable()->after('permissions');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('zones', function (Blueprint $table) {
            $table->dropColumn(['password', 'plain_password_hint', 'permissions', 'billing_date']);
        });
    }
};
