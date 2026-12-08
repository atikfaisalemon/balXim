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
            $table->string('mobile2')->nullable()->after('phone');
            $table->string('gender')->nullable()->after('nid_number');
            $table->string('other_service')->nullable()->after('connection_type');
            $table->string('facebook_id')->nullable()->after('other_service');
            $table->string('town')->nullable()->after('area_id');
            $table->string('postcode')->nullable()->after('thana');
            $table->string('internal_reference')->nullable()->after('postcode');
            $table->integer('otp_count')->default(0)->after('internal_reference');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subscribers', function (Blueprint $table) {
            $table->dropColumn([
                'mobile2',
                'gender',
                'other_service',
                'facebook_id',
                'town',
                'postcode',
                'internal_reference',
                'otp_count',
            ]);
        });
    }
};
