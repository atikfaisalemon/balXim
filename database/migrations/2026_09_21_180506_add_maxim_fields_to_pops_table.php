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
        Schema::table('pops', function (Blueprint $table) {
            $table->foreignId('zone_id')->nullable()->constrained('zones')->nullOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('pops')->nullOnDelete();
            $table->string('pop_type')->default('pop');
            $table->foreignId('router_id')->nullable()->constrained('routers')->nullOnDelete();
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('mac_require')->default(true);
            $table->boolean('mac_auth')->default(false);
            $table->string('uplink_type')->nullable(); // cat5, opticfiber
            $table->string('core_color')->nullable(); // 12 colors
            $table->decimal('uplink_length', 8, 2)->nullable();
            $table->string('latitude')->nullable();
            $table->string('longitude')->nullable();
            $table->string('customer_prefix', 4)->nullable();
            $table->boolean('enable_expiry')->default(true);
            $table->boolean('is_store')->default(false);
            $table->string('store_name')->nullable();
            $table->text('remarks')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pops', function (Blueprint $table) {
            $table->dropForeign(['zone_id']);
            $table->dropForeign(['parent_id']);
            $table->dropForeign(['router_id']);
            $table->dropForeign(['manager_id']);
            $table->dropColumn([
                'zone_id',
                'parent_id',
                'pop_type',
                'router_id',
                'manager_id',
                'mac_require',
                'mac_auth',
                'uplink_type',
                'core_color',
                'uplink_length',
                'latitude',
                'longitude',
                'customer_prefix',
                'enable_expiry',
                'is_store',
                'store_name',
                'remarks',
            ]);
        });
    }
};
