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
        Schema::table('zone_payments', function (Blueprint $table) {
            if (! Schema::hasColumn('zone_payments', 'bank_name')) {
                $table->string('bank_name')->nullable()->after('cheque_bank');
            }
            if (! Schema::hasColumn('zone_payments', 'cash_bank_account_id')) {
                $table->unsignedBigInteger('cash_bank_account_id')->nullable()->after('bank_name');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('zone_payments', function (Blueprint $table) {
            if (Schema::hasColumn('zone_payments', 'cash_bank_account_id')) {
                $table->dropColumn('cash_bank_account_id');
            }
            if (Schema::hasColumn('zone_payments', 'bank_name')) {
                $table->dropColumn('bank_name');
            }
        });
    }
};
