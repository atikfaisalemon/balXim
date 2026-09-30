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
            $table->string('reseller_id')->nullable()->after('sdt_id');
            $table->string('cid')->nullable()->after('reseller_id');
            $table->string('parent_name')->default('Signal Icon')->after('pop_id');
            $table->foreignId('account_manager_id')->nullable()->constrained('users')->nullOnDelete()->after('parent_name');
            $table->string('account_manager_name')->nullable()->after('account_manager_id');
            $table->decimal('od_after_withdraw', 12, 2)->default(0.00)->nullable()->after('overdraft_limit');
            $table->date('withdraw_date')->nullable()->after('od_after_withdraw');
            $table->string('lock_reason')->nullable()->after('status');
            $table->string('gps_coordinates')->nullable()->after('zip_code');
            $table->json('reseller_settings')->nullable()->after('notes');
        });

        Schema::table('zone_overdraft_histories', function (Blueprint $table) {
            $table->decimal('od_after_withdraw', 12, 2)->default(0.00)->nullable()->after('new_od');
            $table->date('withdraw_date')->nullable()->after('od_after_withdraw');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('zones', function (Blueprint $table) {
            $table->dropForeign(['account_manager_id']);
            $table->dropColumn([
                'reseller_id',
                'cid',
                'parent_name',
                'account_manager_id',
                'account_manager_name',
                'od_after_withdraw',
                'withdraw_date',
                'lock_reason',
                'gps_coordinates',
                'reseller_settings',
            ]);
        });

        Schema::table('zone_overdraft_histories', function (Blueprint $table) {
            $table->dropColumn(['od_after_withdraw', 'withdraw_date']);
        });
    }
};
