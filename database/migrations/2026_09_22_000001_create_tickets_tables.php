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
        Schema::create('ticket_topics', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type')->default('complain'); // complain, task
            $table->boolean('is_active')->default(true);
            $table->string('team')->nullable();
            $table->timestamps();
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number')->unique();
            $table->foreignId('subscriber_id')->nullable()->constrained('subscribers')->nullOnDelete();
            $table->foreignId('topic_id')->nullable()->constrained('ticket_topics')->nullOnDelete();
            $table->string('topic_name')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('opened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('details');
            $table->text('instructions')->nullable();
            $table->string('status')->default('open'); // open, in_progress, resolved, closed
            $table->string('priority')->default('medium'); // low, medium, high, urgent
            $table->text('last_comment')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ticket_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('comment');
            $table->string('attachment')->nullable();
            $table->timestamps();
        });

        Schema::create('sales_queries', function (Blueprint $table) {
            $table->id();
            $table->string('sq_number')->unique();
            $table->string('customer_name');
            $table->string('mobile');
            $table->text('address')->nullable();
            $table->string('connection_type')->default('PPPoE');
            $table->date('expected_date')->nullable();
            $table->decimal('cost', 10, 2)->default(0.00);
            $table->string('status')->default('new'); // new, contacted, feasibility_check, connected, cancelled
            $table->text('details')->nullable();
            $table->text('comments')->nullable();
            $table->foreignId('pop_id')->nullable()->constrained('pops')->nullOnDelete();
            $table->foreignId('zone_id')->nullable()->constrained('zones')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('entry_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales_queries');
        Schema::dropIfExists('ticket_comments');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('ticket_topics');
    }
};
