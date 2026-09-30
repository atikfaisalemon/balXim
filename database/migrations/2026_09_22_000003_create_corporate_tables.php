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
            $table->boolean('is_corporate')->default(false)->after('status');
            $table->string('company_name')->nullable()->after('is_corporate');
            $table->string('contact_person')->nullable()->after('company_name');
            $table->string('contact_number')->nullable()->after('contact_person');
            $table->string('payment_terms')->nullable()->default('Prepaid')->after('contact_number'); // Prepaid, 30/3, 30/7, 30/10, 30/15, 30/30
            $table->decimal('corporate_package_rate', 10, 2)->nullable()->after('payment_terms');
            $table->text('sla_details')->nullable()->after('corporate_package_rate');
        });

        Schema::create('corporate_packages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('bandwidth_cir')->default('10 Mbps');
            $table->string('rate_type')->default('Monthly');
            $table->decimal('price', 10, 2);
            $table->string('unit')->default('Mbps');
            $table->string('frequency')->default('Monthly');
            $table->text('remarks')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('corporate_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique();
            $table->foreignId('subscriber_id')->constrained('subscribers')->cascadeOnDelete();
            $table->string('invoice_for_month'); // e.g. 2026-09
            $table->decimal('amount', 10, 2);
            $table->decimal('vat_amount', 10, 2)->default(0.00);
            $table->decimal('total_amount', 10, 2);
            $table->decimal('paid_amount', 10, 2)->default(0.00);
            $table->decimal('due_amount', 10, 2)->default(0.00);
            $table->string('payment_terms')->default('Prepaid');
            $table->string('status')->default('unpaid'); // unpaid, paid, partial
            $table->date('due_date')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('corporate_invoices');
        Schema::dropIfExists('corporate_packages');
        Schema::table('subscribers', function (Blueprint $table) {
            $table->dropColumn([
                'is_corporate',
                'company_name',
                'contact_person',
                'contact_number',
                'payment_terms',
                'corporate_package_rate',
                'sla_details',
            ]);
        });
    }
};
