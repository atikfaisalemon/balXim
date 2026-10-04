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
        Schema::create('unauthorized_customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('router_id')->constrained('routers')->cascadeOnDelete();
            $table->string('username')->index();
            $table->string('password')->nullable();
            $table->string('profile')->nullable();
            $table->string('service')->default('pppoe');
            $table->string('caller_id')->nullable();
            $table->string('remote_address')->nullable();
            $table->string('local_address')->nullable();
            $table->string('connected_ip')->nullable();
            $table->boolean('is_disabled')->default(false);
            $table->boolean('is_online')->default(false);
            $table->string('uptime')->nullable();
            $table->string('last_logout')->nullable();
            $table->string('disconnect_reason')->nullable();
            $table->text('comment')->nullable();
            $table->timestamp('detected_on')->nullable();
            $table->timestamp('last_seen_online')->nullable();
            $table->string('status')->default('unauthorized'); // 'unauthorized', 'registered'
            $table->timestamps();

            $table->unique(['router_id', 'username']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('unauthorized_customers');
    }
};
