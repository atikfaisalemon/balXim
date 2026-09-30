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
        Schema::table('payments', function (Blueprint $table) {
            $table->string('receipt_no')->nullable()->index()->after('transaction_id');
            $table->decimal('discount', 10, 2)->default(0.00)->after('amount');
            $table->foreignId('collector_id')->nullable()->after('received_by')->constrained('users')->nullOnDelete();
            $table->boolean('is_credit')->default(false)->after('payment_method');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['collector_id']);
            $table->dropColumn(['receipt_no', 'discount', 'collector_id', 'is_credit']);
        });
    }
};
