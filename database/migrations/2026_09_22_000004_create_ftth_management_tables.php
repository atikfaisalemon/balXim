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
        Schema::create('optical_power_rules', function (Blueprint $table) {
            $table->id();
            $table->string('rule_name')->nullable();
            $table->decimal('high_power', 8, 3);
            $table->decimal('low_power', 8, 3);
            $table->string('color_code')->default('green'); // green, orange, red
            $table->string('remarks')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('olt_traps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('olt_id')->nullable()->constrained('olts')->nullOnDelete();
            $table->foreignId('onu_id')->nullable()->constrained('onus')->nullOnDelete();
            $table->string('pon_port')->nullable();
            $table->string('trap_type');
            $table->string('severity')->default('warning'); // normal, warning, critical
            $table->text('info')->nullable();
            $table->string('mac_address')->nullable();
            $table->string('serial_number')->nullable();
            $table->boolean('is_online')->default(false);
            $table->timestamp('occurred_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('olt_traps');
        Schema::dropIfExists('optical_power_rules');
    }
};
