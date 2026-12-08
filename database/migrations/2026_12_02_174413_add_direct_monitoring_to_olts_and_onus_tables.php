<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('olts', function (Blueprint $table): void {
            $table->boolean('snmp_monitoring_enabled')->default(false);
            $table->timestamp('onu_synced_at')->nullable();
            $table->string('onu_sync_error')->nullable();
            $table->json('discovered_pon_ports')->nullable();
        });

        Schema::table('onus', function (Blueprint $table): void {
            $table->timestamp('olt_last_seen_at')->nullable();
            $table->boolean('olt_reported')->default(false);
            $table->json('olt_telemetry')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('onus', fn (Blueprint $table) => $table->dropColumn(['olt_last_seen_at', 'olt_reported', 'olt_telemetry']));
        Schema::table('olts', fn (Blueprint $table) => $table->dropColumn([
            'snmp_monitoring_enabled', 'onu_synced_at', 'onu_sync_error', 'discovered_pon_ports',
        ]));
    }
};
