<?php

namespace Tests\Feature;

use App\Models\MobileBankingLog;
use App\Models\Pop;
use App\Models\ScheduledAction;
use App\Models\Subscriber;
use App\Models\Task;
use App\Models\User;
use App\Models\VendorInvoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsAndVendorModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_can_record_mobile_banking_log(): void
    {
        $sub = Subscriber::first();
        $pop = Pop::first();

        $log = MobileBankingLog::create([
            'gateway' => 'BKASH',
            'channel' => 'PGW',
            'trx_id' => 'BKH112233AA',
            'sender_number' => '01711895223',
            'amount' => 1200.00,
            'subscriber_id' => $sub->id,
            'customer_username' => $sub->pppoe_username,
            'pop_id' => $pop->id,
            'status' => 'completed',
            'received_at' => now(),
        ]);

        $this->assertDatabaseHas('mobile_banking_logs', [
            'trx_id' => 'BKH112233AA',
            'amount' => 1200.00,
            'status' => 'completed',
        ]);
    }

    public function test_vendor_invoice_calculates_due_and_status(): void
    {
        $inv = VendorInvoice::create([
            'vendor_name' => 'BTCL Bandwidth Lease',
            'invoice_for' => '2026-09',
            'invoice_amount' => 50000.00,
            'paid_amount' => 20000.00,
        ]);

        $this->assertEquals(30000.00, $inv->due_amount);
        $this->assertEquals('Partial', $inv->status);

        $inv->update(['paid_amount' => 50000.00]);
        $this->assertEquals(0.00, $inv->fresh()->due_amount);
        $this->assertEquals('Paid', $inv->fresh()->status);
    }

    public function test_can_manage_tasks_and_scheduled_actions(): void
    {
        $admin = User::first();
        $sub = Subscriber::first();

        $task = Task::create([
            'title' => 'Replace faulty SFP transceiver on OLT-1',
            'assigned_to' => $admin->id,
            'priority' => 'high',
            'status' => 'pending',
            'due_date' => now()->addDay(),
        ]);

        $this->assertEquals('pending', $task->status);
        $task->update(['status' => 'completed']);
        $this->assertEquals('completed', $task->fresh()->status);

        $action = ScheduledAction::create([
            'subscriber_id' => $sub->id,
            'action' => 'Disconnect',
            'scheduled_date' => now()->addDays(2),
            'status' => 'Pending',
            'entry_by' => $admin->id,
        ]);

        $this->assertEquals('Pending', $action->status);
    }
}
