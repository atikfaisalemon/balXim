<?php

namespace Tests\Feature;

use App\Models\SmsLog;
use App\Models\SmsProvider;
use App\Models\SmsTemplate;
use App\Models\Subscriber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmsModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_can_render_sms_template_with_placeholders(): void
    {
        $template = SmsTemplate::create([
            'name' => 'Custom Bill Test',
            'type' => 'billing',
            'message' => 'Dear #NAME#, account #CUSTOMER_ID# bill is #AMOUNT# tk. Exp: #EXPIRY_DATE#.',
            'is_unicode' => false,
            'is_active' => true,
        ]);

        $sub = Subscriber::first();
        $rendered = $template->render($sub, 800.00);

        $this->assertStringContainsString($sub->name, $rendered);
        $this->assertStringContainsString($sub->customer_id ?? $sub->pppoe_username, $rendered);
        $this->assertStringContainsString('800.00', $rendered);
    }

    public function test_can_manage_sms_provider_and_deduct_balance(): void
    {
        $provider = SmsProvider::create([
            'name' => 'Test OnnoRokom SMS',
            'provider_type' => 'SMS',
            'rate_per_sms' => 0.2500,
            'balance' => 100.00,
            'is_active' => true,
        ]);

        $provider->deductBalance(4); // 4 * 0.25 = 1.00
        $this->assertEquals(99.00, $provider->fresh()->balance);

        $provider->topUp(50.00);
        $this->assertEquals(149.00, $provider->fresh()->balance);
    }

    public function test_can_store_sms_log(): void
    {
        $sub = Subscriber::first();
        $log = SmsLog::create([
            'subscriber_id' => $sub->id,
            'phone' => '01711895223',
            'message' => 'Your internet recharge has been confirmed.',
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        $this->assertDatabaseHas('sms_logs', [
            'id' => $log->id,
            'phone' => '01711895223',
            'status' => 'sent',
        ]);
    }
}
