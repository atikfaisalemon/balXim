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
        Schema::create('mobile_banking_logs', function (Blueprint $table) {
            $table->id();
            $table->string('gateway'); // BKASH, NAGAD, MSL, SHURJOPAY, SSLCOMMERZ
            $table->string('channel')->default('PGW'); // PGW, Paybill, webhook, SMSSYNC
            $table->string('trx_id')->index();
            $table->string('sender_number')->nullable();
            $table->decimal('amount', 10, 2);
            $table->foreignId('subscriber_id')->nullable()->constrained('subscribers')->nullOnDelete();
            $table->string('customer_username')->nullable();
            $table->foreignId('pop_id')->nullable()->constrained('pops')->nullOnDelete();
            $table->foreignId('zone_id')->nullable()->constrained('zones')->nullOnDelete();
            $table->string('status')->default('completed'); // completed, pending, failed
            $table->text('remarks')->nullable();
            $table->string('ref')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamps();
        });

        Schema::create('vendor_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('vendor_name');
            $table->string('invoice_for'); // YYYY-MM
            $table->decimal('invoice_amount', 10, 2);
            $table->decimal('paid_amount', 10, 2)->default(0.00);
            $table->decimal('due_amount', 10, 2)->default(0.00);
            $table->string('status')->default('Unpaid'); // Paid, Unpaid, Partial
            $table->date('due_date')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('vendor_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number')->unique();
            $table->string('vendor_name');
            $table->string('topic');
            $table->string('assigned_to')->nullable();
            $table->text('details');
            $table->string('status')->default('Open'); // Open, In Progress, Closed
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendor_tickets');
        Schema::dropIfExists('vendor_invoices');
        Schema::dropIfExists('mobile_banking_logs');
    }
};
