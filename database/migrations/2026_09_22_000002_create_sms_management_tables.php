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
        Schema::create('sms_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type')->default('custom'); // billing, payment, welcome, ticket_open, ticket_close, custom
            $table->text('message');
            $table->boolean('is_unicode')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('sms_providers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('provider_type')->default('SMS'); // SMS, WAPP
            $table->string('api_url')->nullable();
            $table->string('api_key')->nullable();
            $table->string('sender_id')->nullable();
            $table->decimal('rate_per_sms', 8, 4)->default(0.2500);
            $table->decimal('balance', 10, 2)->default(0.00);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('sms_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pop_id')->nullable()->constrained('pops')->nullOnDelete();
            $table->boolean('billing_alert_enabled')->default(true);
            $table->integer('billing_alert_days_before')->default(2);
            $table->text('billing_alert_template')->nullable();
            $table->boolean('payment_alert_enabled')->default(true);
            $table->text('payment_alert_template')->nullable();
            $table->boolean('welcome_alert_enabled')->default(true);
            $table->text('welcome_alert_template')->nullable();
            $table->boolean('ticket_open_alert_enabled')->default(true);
            $table->text('ticket_open_alert_template')->nullable();
            $table->boolean('ticket_close_alert_enabled')->default(true);
            $table->text('ticket_close_alert_template')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sms_settings');
        Schema::dropIfExists('sms_providers');
        Schema::dropIfExists('sms_templates');
    }
};
