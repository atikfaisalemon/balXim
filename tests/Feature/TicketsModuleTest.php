<?php

namespace Tests\Feature;

use App\Models\Pop;
use App\Models\SalesQuery;
use App\Models\Subscriber;
use App\Models\Ticket;
use App\Models\TicketTopic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketsModuleTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Pop $pop;

    protected Subscriber $subscriber;

    protected TicketTopic $topic;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->admin = User::where('username', 'signal@icon')->first() ?? User::factory()->create();
        $this->pop = Pop::where('is_main', true)->first();
        $this->subscriber = Subscriber::first();
        $this->topic = TicketTopic::firstOrCreate(['name' => 'ONU Red Signal'], [
            'type' => 'complain',
            'team' => 'Fiber Team',
            'is_active' => true,
        ]);
    }

    public function test_can_create_ticket_with_auto_numbering(): void
    {
        $ticket = Ticket::create([
            'subscriber_id' => $this->subscriber->id,
            'topic_id' => $this->topic->id,
            'assigned_to' => $this->admin->id,
            'opened_by' => $this->admin->id,
            'details' => 'Loss of signal on fiber patch',
            'instructions' => 'Clean optical connector and check power',
            'status' => 'open',
            'priority' => 'high',
        ]);

        $this->assertNotNull($ticket->ticket_number);
        $this->assertStringStartsWith('TKT-', $ticket->ticket_number);
        $this->assertEquals('ONU Red Signal', $ticket->topic_name);
        $this->assertEquals('open', $ticket->status);
    }

    public function test_can_add_comment_to_ticket(): void
    {
        $ticket = Ticket::create([
            'subscriber_id' => $this->subscriber->id,
            'topic_id' => $this->topic->id,
            'opened_by' => $this->admin->id,
            'details' => 'Slow internet reported',
            'status' => 'open',
        ]);

        $comment = $ticket->comments()->create([
            'user_id' => $this->admin->id,
            'comment' => 'Technician visited premises, checked router.',
        ]);

        $this->assertDatabaseHas('ticket_comments', [
            'ticket_id' => $ticket->id,
            'comment' => 'Technician visited premises, checked router.',
        ]);
        $this->assertEquals(1, $ticket->comments()->count());
    }

    public function test_ticket_list_renders_an_open_ticket_without_a_close_date(): void
    {
        $ticket = Ticket::where('status', 'open')->whereNull('closed_at')->firstOrFail();

        $this->actingAs($this->admin)
            ->get(route('filament.admin.resources.tickets.index'))
            ->assertOk()
            ->assertSee($ticket->ticket_number);
    }

    public function test_can_resolve_and_close_ticket(): void
    {
        $ticket = Ticket::create([
            'subscriber_id' => $this->subscriber->id,
            'topic_id' => $this->topic->id,
            'opened_by' => $this->admin->id,
            'details' => 'Fiber break near railway crossing',
            'status' => 'open',
        ]);

        $ticket->close($this->admin, 'Splice completed, laser restored to -19 dBm');

        $this->assertEquals('closed', $ticket->status);
        $this->assertEquals($this->admin->id, $ticket->closed_by);
        $this->assertNotNull($ticket->closed_at);
        $this->assertEquals('Splice completed, laser restored to -19 dBm', $ticket->last_comment);
    }

    public function test_can_create_and_manage_sales_query(): void
    {
        $sq = SalesQuery::create([
            'customer_name' => 'Al-Hera Madrasha',
            'mobile' => '01712998877',
            'connection_type' => 'PPPoE',
            'cost' => 1500.00,
            'status' => 'new',
            'details' => 'Inquiry for 20 Mbps package with Wi-Fi router setup',
            'pop_id' => $this->pop->id,
            'entry_by' => $this->admin->id,
        ]);

        $this->assertNotNull($sq->sq_number);
        $this->assertStringStartsWith('SQ-', $sq->sq_number);
        $this->assertEquals('new', $sq->status);
    }
}
