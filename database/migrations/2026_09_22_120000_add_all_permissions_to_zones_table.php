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
            if (! Schema::hasColumn('zones', 'menu_permissions')) {
                $table->json('menu_permissions')->nullable()->after('permissions');
            }
            if (! Schema::hasColumn('zones', 'action_permissions')) {
                $table->json('action_permissions')->nullable()->after('menu_permissions');
            }
            if (! Schema::hasColumn('zones', 'account_heads')) {
                $table->json('account_heads')->nullable()->after('action_permissions');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('zones', function (Blueprint $table) {
            $table->dropColumn(['menu_permissions', 'action_permissions', 'account_heads']);
        });
    }
};
