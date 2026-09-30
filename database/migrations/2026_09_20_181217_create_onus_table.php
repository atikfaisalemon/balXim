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
        Schema::create('onus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('olt_id')->constrained('olts')->cascadeOnDelete();
            $table->foreignId('subscriber_id')->nullable()->constrained('subscribers')->nullOnDelete();
            $table->string('pon_port'); // e.g. EPON0/1 or GPON0/1/1
            $table->unsignedInteger('onu_id'); // e.g. 1, 2, 3
            $table->string('mac_or_sn')->nullable();
            $table->string('name')->nullable();
            $table->decimal('last_rx_power', 6, 2)->nullable(); // e.g. -19.45 dBm
            $table->decimal('last_tx_power', 6, 2)->nullable(); // e.g. 2.10 dBm
            $table->string('status')->default('unknown'); // online, offline, los, unknown
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('onus');
    }
};
