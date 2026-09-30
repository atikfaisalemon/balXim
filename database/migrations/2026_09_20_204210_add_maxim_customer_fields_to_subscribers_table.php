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
            $table->string('customer_id')->nullable()->unique()->after('id');
            $table->decimal('balance', 12, 2)->default(0.00)->after('expiry_date');
            $table->decimal('monthly_discount', 12, 2)->default(0.00)->after('balance');
            $table->string('connection_type')->default('home_pppoe')->after('monthly_discount');
            $table->unsignedTinyInteger('billing_cycle_day')->default(10)->after('billing_cycle');
            $table->string('nid_number')->nullable()->after('phone');
            $table->string('father_name')->nullable()->after('nid_number');
            $table->string('mother_name')->nullable()->after('father_name');
            $table->string('occupation')->nullable()->after('mother_name');
            $table->date('date_of_birth')->nullable()->after('occupation');
            $table->string('house_no')->nullable()->after('address');
            $table->string('road_no')->nullable()->after('house_no');
            $table->string('flat_level')->nullable()->after('road_no');
            $table->string('district')->nullable()->after('flat_level');
            $table->string('thana')->nullable()->after('district');
            $table->string('static_ip')->nullable()->after('pppoe_password');
            $table->string('mac_address')->nullable()->after('static_ip');
            $table->dateTime('last_logout')->nullable()->after('mac_address');
            $table->boolean('is_locked')->default(false)->after('status');
            $table->boolean('is_free')->default(false)->after('is_locked');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subscribers', function (Blueprint $table) {
            $table->dropColumn([
                'customer_id',
                'balance',
                'monthly_discount',
                'connection_type',
                'billing_cycle_day',
                'nid_number',
                'father_name',
                'mother_name',
                'occupation',
                'date_of_birth',
                'house_no',
                'road_no',
                'flat_level',
                'district',
                'thana',
                'static_ip',
                'mac_address',
                'last_logout',
                'is_locked',
                'is_free',
            ]);
        });
    }
};
