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
        Schema::create('account_heads', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->enum('type', ['asset', 'liability', 'equity', 'income', 'cogs', 'expense']);
            $table->foreignId('parent_id')->nullable()->constrained('account_heads')->nullOnDelete();
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('cash_bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type')->default('cash'); // cash, bank, mobile_banking
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('pop_id')->nullable()->constrained('pops')->nullOnDelete();
            $table->string('account_number')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('branch_name')->nullable();
            $table->decimal('current_balance', 15, 2)->default(0);
            $table->decimal('cash_limit', 15, 2)->default(0);
            $table->foreignId('account_head_id')->nullable()->constrained('account_heads')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('voucher_no')->unique();
            $table->string('voucher_type')->default('journal'); // receipt, payment, journal, contra, expense
            $table->dateTime('date');
            $table->decimal('amount', 15, 2);
            $table->foreignId('from_account_id')->nullable()->constrained('cash_bank_accounts')->nullOnDelete();
            $table->foreignId('to_account_id')->nullable()->constrained('cash_bank_accounts')->nullOnDelete();
            $table->foreignId('account_head_id')->nullable()->constrained('account_heads')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['raw', 'checked', 'approved'])->default('raw');
            $table->enum('category', ['inflow', 'outflow', 'expense', 'internal'])->default('internal');
            $table->text('description')->nullable();
            $table->foreignId('pop_id')->nullable()->constrained('pops')->nullOnDelete();
            $table->foreignId('subscriber_id')->nullable()->constrained('subscribers')->nullOnDelete();
            $table->foreignId('zone_id')->nullable()->constrained('zones')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voucher_id')->constrained('vouchers')->cascadeOnDelete();
            $table->foreignId('account_head_id')->nullable()->constrained('account_heads')->nullOnDelete();
            $table->foreignId('cash_bank_account_id')->nullable()->constrained('cash_bank_accounts')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('subscriber_id')->nullable()->constrained('subscribers')->nullOnDelete();
            $table->foreignId('zone_id')->nullable()->constrained('zones')->nullOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->foreignId('zone_payment_id')->nullable()->constrained('zone_payments')->nullOnDelete();
            $table->dateTime('date');
            $table->decimal('debit', 15, 2)->default(0);
            $table->decimal('credit', 15, 2)->default(0);
            $table->decimal('balance', 15, 2)->default(0);
            $table->text('description')->nullable();
            $table->string('entry_by')->nullable();
            $table->foreignId('pop_id')->nullable()->constrained('pops')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('vendor_bills', function (Blueprint $table) {
            $table->id();
            $table->string('bill_no')->nullable();
            $table->string('vendor_name');
            $table->foreignId('account_head_id')->nullable()->constrained('account_heads')->nullOnDelete();
            $table->date('bill_date');
            $table->date('due_date')->nullable();
            $table->date('period_from')->nullable();
            $table->date('period_to')->nullable();
            $table->decimal('amount', 15, 2);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->enum('status', ['unpaid', 'partially_paid', 'paid'])->default('unpaid');
            $table->text('remarks')->nullable();
            $table->foreignId('pop_id')->nullable()->constrained('pops')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('cheque_records', function (Blueprint $table) {
            $table->id();
            $table->string('customer_name');
            $table->foreignId('subscriber_id')->nullable()->constrained('subscribers')->nullOnDelete();
            $table->string('bank_name');
            $table->string('cheque_no');
            $table->date('cheque_date');
            $table->date('received_date');
            $table->date('deposit_date')->nullable();
            $table->decimal('amount', 15, 2);
            $table->enum('status', ['received', 'deposited', 'cleared', 'bounced', 'canceled'])->default('received');
            $table->text('remarks')->nullable();
            $table->string('image_path')->nullable();
            $table->foreignId('cash_bank_account_id')->nullable()->constrained('cash_bank_accounts')->nullOnDelete();
            $table->foreignId('pop_id')->nullable()->constrained('pops')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('bank_mappings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_bank_account_id')->constrained('cash_bank_accounts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('can_deposit')->default(true);
            $table->boolean('can_withdraw')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bank_mappings');
        Schema::dropIfExists('cheque_records');
        Schema::dropIfExists('vendor_bills');
        Schema::dropIfExists('ledger_entries');
        Schema::dropIfExists('vouchers');
        Schema::dropIfExists('cash_bank_accounts');
        Schema::dropIfExists('account_heads');
    }
};
