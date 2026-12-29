<?php

namespace App\Filament\Resources\SubscriberResource\Pages;

use App\Filament\Resources\PaymentResource;
use App\Filament\Resources\SubscriberResource;
use App\Models\CashBankAccount;
use App\Models\DistributionBox;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Pop;
use App\Models\SmsLog;
use App\Models\Subscriber;
use App\Models\Ticket;
use App\Models\TicketTopic;
use App\Models\Zone;
use App\Services\MikrotikService;
use App\Services\OltService;
use App\Services\SmsService;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

class ViewSubscriber extends ViewRecord
{
    protected static string $resource = SubscriberResource::class;

    protected static string $view = 'filament.resources.subscriber-resource.pages.view-subscriber';

    public function getHeading(): string
    {
        return '';
    }

    protected function isMainPanelViewingResellerCustomer(): bool
    {
        $user = Auth::user();
        if (! $user || ! $user->isMainPop()) {
            return false;
        }

        return $this->record->zone_id !== null
            || ($this->record->pop?->zone_id !== null);
    }

    public function executeChangeBillingCycle(
        int $cycleDay,
        string $paymentMethod = 'cash',
        ?int $cashBankAccountId = null,
        ?string $remarks = null,
    ): void {
        abort_unless(SubscriberResource::canChangeBillingCycle(), 403);

        $allowedDays = array_keys(SubscriberResource::billingCycleDayOptions());
        if (! in_array($cycleDay, $allowedDays, true)) {
            Notification::make()
                ->title('Invalid Billing Cycle')
                ->body('The selected billing cycle date is not allowed for your panel.')
                ->danger()
                ->send();

            return;
        }

        if ($cycleDay === (int) $this->record->billing_cycle_day) {
            Notification::make()
                ->title('No Change')
                ->body("Customer is already on Day of {$cycleDay}.")
                ->warning()
                ->send();

            return;
        }

        try {
            $newExpiry = $this->record->changeBillingCycle(
                $this->record->billing_cycle ?? 'monthly_calendar',
                $cycleDay,
                $paymentMethod,
                $cashBankAccountId,
                $remarks,
            );
        } catch (ValidationException $exception) {
            Notification::make()->title($exception->getMessage())->danger()->send();

            return;
        }

        $this->record = $this->record->fresh();
        $this->dispatch('zone-balance-updated');

        Notification::make()
            ->title('Billing Cycle Updated')
            ->body("Billing cycle set to Day of {$cycleDay}. Expiry Date updated to {$newExpiry->format('d/M/y')}.")
            ->success()
            ->send();

        $this->redirect(
            SubscriberResource::getUrl('view', ['record' => $this->record], panel: Auth::user()?->assignedPanelId() ?? 'admin')
        );
    }

    public function executeRecharge(
        int $subscriberId,
        int|float $months = 1,
        float|string $grandTotal = 0,
        string $paymentMethod = 'cash',
        float|string $rcvAmount = 0,
        float|string $discount = 0,
        ?int $collectorId = null,
        ?string $receiptNo = null,
        ?string $remarks = null
    ): void {
        // Handle legacy 4-param invocation: ($months, $grandTotal, $paymentMethod, $remarks)
        if (! is_numeric($grandTotal)) {
            $remarks = is_string($paymentMethod) ? $paymentMethod : null;
            $paymentMethod = (string) $grandTotal;
            $grandTotal = (float) $months;
            $rcvAmount = $grandTotal;
            $months = (int) $subscriberId;
            $subscriberId = $this->record->id;
            $discount = 0;
        } elseif ($rcvAmount !== '' && is_string($rcvAmount) && ! is_numeric($rcvAmount)) {
            // Handle legacy 5-param invocation: ($subId, $months, $grandTotal, $method, $remarks)
            $remarks = $rcvAmount;
            $rcvAmount = $grandTotal;
            $discount = 0;
        }

        abort_unless(Auth::user()?->hasActionPermission('renew_subscriber'), 403);
        abort_unless($subscriberId === $this->getRecord()->getKey(), 404);

        if ($this->isMainPanelViewingResellerCustomer()) {
            Notification::make()
                ->title('Action Restricted')
                ->body('Reseller customers can only be recharged from their Reseller / Zone panel.')
                ->danger()
                ->send();

            return;
        }

        $months = (int) max(1, $months);
        $grandTotal = (float) $grandTotal;
        $isCredit = strtolower($paymentMethod) === 'credit';
        $paidAmount = $isCredit ? 0.0 : (float) $rcvAmount;
        $discount = (float) $discount;

        // 1. Check duplicate money receipt number
        if ($receiptNo && Payment::where('receipt_no', trim($receiptNo))->exists()) {
            Notification::make()
                ->title('Money Receipt Number Already Exists!')
                ->body("Receipt number '{$receiptNo}' has already been registered in the system.")
                ->danger()
                ->send();

            return;
        }

        $collector = SubscriberResource::paymentCollector($collectorId);

        // 2. Check collector cash collection ceiling limit
        if ($collectorId && ! $isCredit && $paidAmount > 0) {
            $collectorAccount = CashBankAccount::mainCollectionAccount($collector);
            if ($collectorAccount && (float) $collectorAccount->cash_limit > 0) {
                if (((float) $collectorAccount->current_balance + $paidAmount) > (float) $collectorAccount->cash_limit) {
                    Notification::make()
                        ->title('Cash Collection Limit Exceeded!')
                        ->body("Collector {$collectorAccount->name} has reached the cash limit of ৳{$collectorAccount->cash_limit}.")
                        ->danger()
                        ->send();

                    return;
                }
            }
        }

        /** @var Subscriber $subscriber */
        $subscriber = $this->getRecord();
        $packageRate = (float) ($subscriber->package?->price ?? 500);
        $totalBill = $months * $packageRate;

        // 3. Check 50% max discount rule
        if ($discount > ($totalBill / 2)) {
            Notification::make()
                ->title('Discount Exceeds 50% Limit!')
                ->body('Maximum allowed discount is ৳'.number_format($totalBill / 2, 2))
                ->danger()
                ->send();

            return;
        }

        $days = $months * ($subscriber->package?->validity_days ?? 30);

        // 4. Perform recharge
        try {
            $payment = $subscriber->recharge(
                days: $days,
                paidAmount: $paidAmount,
                paymentMethod: $paymentMethod,
                discount: $discount,
                remarks: $remarks,
                receivedBy: $collector?->name ?? Auth::user()?->name ?? 'Admin',
                receiptNo: $receiptNo ? trim($receiptNo) : null,
                collectorId: $collectorId,
                isCredit: $isCredit,
                months: $months
            );
        } catch (ValidationException $exception) {
            Notification::make()->title($exception->getMessage())->danger()->send();

            return;
        }

        // 5. Dispatch Customer SMS Notification
        try {
            app(SmsService::class)->sendPaymentReceipt($payment);
        } catch (\Throwable $e) {
            // SMS failover
        }

        Notification::make()
            ->title('Recharge Successful!')
            ->body("Renewed {$subscriber->pppoe_username} for {$months} month(s). New Expiry: {$subscriber->expiry_date?->format('d/m/Y')}. ".($isCredit ? '[CREDIT/DUE]' : "Trx: {$payment->transaction_id}"))
            ->success()
            ->send();

        $this->unmountAction();
        $this->record = $subscriber->fresh();
        $this->dispatch('zone-balance-updated');
    }

    public function executeReceivePayment(
        int $subscriberId,
        float|string $amount,
        string $paymentType = 'cash',
        float|string $discount = 0,
        ?int $collectorId = null,
        ?string $receiptNo = null,
        ?string $remarks = null
    ): void {
        abort_unless(Auth::user()?->canReceiveCustomerPayments(), 403);
        abort_unless($subscriberId === $this->getRecord()->getKey(), 404);

        if ($this->isMainPanelViewingResellerCustomer()) {
            Notification::make()
                ->title('Action Restricted')
                ->body('Cash Receive for reseller customers can only be done from their Reseller / Zone panel.')
                ->danger()
                ->send();

            return;
        }

        $amount = (float) $amount;
        $discount = (float) $discount;
        $isCash = strtolower($paymentType) === 'cash';

        // 1. Check duplicate receipt number if provided
        if ($receiptNo && Payment::where('receipt_no', trim($receiptNo))->exists()) {
            Notification::make()
                ->title('Money Receipt Number Already Exists!')
                ->body("Receipt number '{$receiptNo}' has already been registered in the system.")
                ->danger()
                ->send();

            return;
        }

        $collector = SubscriberResource::paymentCollector($collectorId);

        // 2. Check collector cash limit if cash payment
        if ($collectorId && $isCash && $amount > 0) {
            $collectorAccount = CashBankAccount::mainCollectionAccount($collector);
            if ($collectorAccount && (float) $collectorAccount->cash_limit > 0) {
                if (((float) $collectorAccount->current_balance + $amount) > (float) $collectorAccount->cash_limit) {
                    Notification::make()
                        ->title('Cash Collection Limit Exceeded!')
                        ->body("Collector {$collectorAccount->name} has reached the cash limit of ৳{$collectorAccount->cash_limit}.")
                        ->danger()
                        ->send();

                    return;
                }
            }
        }

        /** @var Subscriber $subscriber */
        $subscriber = $this->getRecord();

        try {
            $payment = $subscriber->receivePayment(
                amount: $amount,
                paymentMethod: $paymentType,
                receiptNo: $receiptNo ? trim($receiptNo) : null,
                receivedBy: $collector?->name ?? Auth::user()?->name ?? 'Staff',
                remarks: $remarks,
                discount: $discount,
                collectorId: $collectorId
            );
        } catch (ValidationException $exception) {
            Notification::make()->title($exception->getMessage())->danger()->send();

            return;
        }

        // Send payment confirmation SMS if cash or digital
        if (in_array(strtolower($paymentType), ['cash', 'other', 'bkash', 'nagad', 'rocket', 'bank'])) {
            try {
                app(SmsService::class)->sendPaymentReceipt($payment);
            } catch (\Throwable $e) {
                // SMS failover
            }
        }

        Notification::make()
            ->title('Payment Received Successfully!')
            ->body('৳'.number_format($amount, 2)." credited to {$subscriber->name}. New balance: ৳".number_format((float) $subscriber->fresh()->balance, 2))
            ->success()
            ->send();

        $this->unmountAction();
        $this->record = $subscriber->fresh();
    }

    protected function getHeaderActions(): array
    {
        return [
            // 1. Reset PPPoE Password (fa-key)
            Actions\Action::make('changePassword')
                ->label('Reset Password')
                ->icon('heroicon-o-key')
                ->color('warning')
                ->authorize(fn (): bool => Auth::user()?->hasActionPermission('reset_passwords') ?? false)
                ->modalHeading(fn (): string => "Reset PPPoE Password: {$this->record->pppoe_username}")
                ->form([
                    Forms\Components\TextInput::make('new_password')
                        ->label('New PPPoE Password')
                        ->password()
                        ->revealable()
                        ->required()
                        ->minLength(4),
                ])
                ->action(function (array $data) {
                    /** @var Subscriber $subscriber */
                    $subscriber = $this->record;
                    $subscriber->update(['pppoe_password' => $data['new_password']]);

                    Notification::make()
                        ->title('PPPoE Password Changed!')
                        ->body("Credentials updated and pushed to MikroTik router {$subscriber->router?->name}.")
                        ->success()
                        ->send();
                }),

            // 2. Recharge Connection (fa-battery-three-quarters)
            Actions\Action::make('recharge')
                ->label('Renew / Recharge')
                ->icon('heroicon-o-arrow-path')
                ->color('success')
                ->authorize(fn (): bool => ! $this->isMainPanelViewingResellerCustomer() && (Auth::user()?->hasActionPermission('renew_subscriber') ?? false))
                ->modalHeading(false)
                ->modalWidth('md')
                ->modalSubmitAction(false)
                ->modalCancelAction(false)
                ->modalContent(fn () => view('filament.resources.subscriber-resource.components.recharge-modal', [
                    'subscriber' => $this->record,
                ]))
                ->action(function (array $data) {
                    $months = (int) ($data['months'] ?? ($data['days'] ? ceil($data['days'] / 30) : 1));
                    $grandTotal = (float) ($data['grand_total'] ?? $data['paid_amount'] ?? $this->record->net_monthly_bill);
                    $paymentMethod = $data['payment_method'] ?? 'cash';
                    $remarks = $data['remarks'] ?? null;

                    $this->executeRecharge($months, $grandTotal, $paymentMethod, $remarks);
                }),

            // 3. Payment Report / History (fa-list)
            Actions\Action::make('paymentReport')
                ->label('Payment Report')
                ->icon('heroicon-o-list-bullet')
                ->color('info')
                ->authorize(fn (): bool => (Auth::user()?->hasAnyActionPermission('view_customer_payment_history', 'view_reports') ?? false)
                    || PaymentResource::canViewAny())
                ->modalHeading(fn (): string => "Customer Payment History: {$this->record->name}")
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close')
                ->form([
                    Forms\Components\Placeholder::make('report_view')
                        ->label('')
                        ->content(function () {
                            $payments = $this->record->payments()->latest('payment_date')->take(20)->get();

                            return view('filament.resources.subscriber-resource.components.ledger-report-modal', [
                                'subscriber' => $this->record,
                            ]);
                        }),
                ]),

            // 4. Ledger Report / Statement (fa-file-alt)
            Actions\Action::make('ledgerReport')
                ->label('Ledger Report')
                ->icon('heroicon-o-document-text')
                ->color('info')
                ->authorize(fn (): bool => (Auth::user()?->hasAnyActionPermission('view_customer_ledger', 'view_reports') ?? false)
                    || (Auth::user()?->hasZoneMenuLinkPermission('ledger_report', false) ?? false))
                ->modalHeading(fn (): string => "Account Statement / Ledger: {$this->record->name}")
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close')
                ->form([
                    Forms\Components\Placeholder::make('ledger_view')
                        ->label('')
                        ->content(fn () => view('filament.resources.subscriber-resource.components.ledger-report-modal', [
                            'subscriber' => $this->record,
                        ])),
                ]),

            // 5. Cash Receive (fas fa-money-bill)
            Actions\Action::make('receivePayment')
                ->label('Receive Payment')
                ->icon('heroicon-o-banknotes')
                ->color('success')
                ->authorize(fn (): bool => ! $this->isMainPanelViewingResellerCustomer() && (Auth::user()?->canReceiveCustomerPayments() ?? false))
                ->modalHeading(false)
                ->modalWidth('md')
                ->modalSubmitAction(false)
                ->modalCancelAction(false)
                ->modalContent(fn () => view('filament.resources.subscriber-resource.components.receive-payment-modal', [
                    'subscriber' => $this->record,
                ])),

            // 6. Kick Session / Disconnect from MikroTik (fa-unlink)
            Actions\Action::make('kickSession')
                ->label('Kick Session')
                ->icon('heroicon-o-no-symbol')
                ->color('danger')
                ->authorize(fn (): bool => Auth::user()?->hasAnyActionPermission('disconnect_session', 'disconnect_customer_mikrotik') ?? false)
                ->requiresConfirmation()
                ->modalHeading(fn (): string => "Disconnect Active Session: {$this->record->pppoe_username}?")
                ->modalDescription('Disconnects active PPPoE interface from MikroTik router immediately. User will automatically reconnect.')
                ->action(function (MikrotikService $mikrotik) {
                    /** @var Subscriber $subscriber */
                    $subscriber = $this->record;
                    if (! $subscriber->router) {
                        Notification::make()->title('No Router Assigned')->warning()->send();

                        return;
                    }

                    $mikrotik->dropActiveSession($subscriber->router, $subscriber->pppoe_username);
                    Notification::make()
                        ->title('Session Disconnected')
                        ->body("Active PPPoE connection dropped for {$subscriber->pppoe_username}.")
                        ->success()
                        ->send();
                }),

            // 7. Create Support Ticket (fa-ticket-alt)
            Actions\Action::make('createTicket')
                ->label('Create Ticket')
                ->icon('heroicon-o-ticket')
                ->color('primary')
                ->authorize(fn (): bool => Auth::user()?->hasActionPermission('create_ticket') ?? false)
                ->modalHeading(fn (): string => "Open Support Ticket: {$this->record->name}")
                ->form([
                    Forms\Components\Select::make('topic_id')
                        ->label('Problem Category / Topic')
                        ->options(fn () => TicketTopic::pluck('name', 'id')->toArray() ?: [
                            1 => 'Slow Speed / High Latency',
                            2 => 'Optical Fiber Break / Link Down',
                            3 => 'ONU Red Signal (LOS)',
                            4 => 'Frequent Disconnection',
                            5 => 'Billing / Recharge Query',
                            6 => 'Wi-Fi Router Configuration',
                        ])
                        ->required()
                        ->searchable(),
                    Forms\Components\Select::make('priority')
                        ->label('Priority Level')
                        ->options([
                            'low' => 'Low',
                            'medium' => 'Normal / Medium',
                            'high' => 'High',
                            'critical' => 'Urgent / Critical',
                        ])
                        ->default('medium')
                        ->required(),
                    Forms\Components\Textarea::make('details')
                        ->label('Problem Symptoms & Details')
                        ->placeholder('e.g. Customer reporting no optical signal since morning')
                        ->rows(3)
                        ->required(),
                    Forms\Components\TextInput::make('instructions')
                        ->label('Field Technician Instructions (Optional)')
                        ->placeholder('e.g. Check optical junction box port 4'),
                ])
                ->action(function (array $data) {
                    /** @var Subscriber $subscriber */
                    $subscriber = $this->record;
                    $topic = TicketTopic::find($data['topic_id']);

                    $ticket = Ticket::create([
                        'subscriber_id' => $subscriber->id,
                        'topic_id' => $data['topic_id'],
                        'topic_name' => $topic?->name ?? 'General Support',
                        'priority' => $data['priority'],
                        'details' => $data['details'],
                        'instructions' => $data['instructions'] ?? null,
                        'assigned_to' => Auth::id(),
                        'opened_by' => Auth::id(),
                        'status' => 'open',
                    ]);

                    Notification::make()
                        ->title('Ticket Created!')
                        ->body("Ticket #{$ticket->ticket_number} created and assigned to technical support.")
                        ->success()
                        ->send();
                }),

            // 8. List Tickets (fa-indent)
            Actions\Action::make('listTickets')
                ->label('List Tickets')
                ->icon('heroicon-o-queue-list')
                ->color('info')
                ->authorize(fn (): bool => (Auth::user()?->hasActionPermission('create_ticket') || Auth::user()?->hasActionPermission('close_ticket') || Auth::user()?->hasActionPermission('view_reports')) ?? false)
                ->modalHeading(fn (): string => "Support Ticket History: {$this->record->name}")
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close')
                ->form([
                    Forms\Components\Placeholder::make('tickets_list')
                        ->label('')
                        ->content(function () {
                            $tickets = Ticket::where('subscriber_id', $this->record->id)->latest()->get();

                            if ($tickets->isEmpty()) {
                                return new HtmlString('<div style="padding:16px; text-align:center; color:#888;">No support tickets recorded for this subscriber.</div>');
                            }

                            $html = '<table style="width:100%; border-collapse:collapse; font-size:12px;">';
                            $html .= '<tr style="background:#f2f2f2; font-weight:bold;"><th style="padding:6px; border:1px solid #ddd;">Ticket #</th><th style="padding:6px; border:1px solid #ddd;">Topic</th><th style="padding:6px; border:1px solid #ddd;">Priority</th><th style="padding:6px; border:1px solid #ddd;">Status</th><th style="padding:6px; border:1px solid #ddd;">Opened</th></tr>';
                            foreach ($tickets as $t) {
                                $badgeColor = $t->status === 'open' ? '#28a745' : ($t->status === 'closed' ? '#6c757d' : '#ffc107');
                                $html .= "<tr><td style='padding:6px; border:1px solid #ddd;'><strong>{$t->ticket_number}</strong></td><td style='padding:6px; border:1px solid #ddd;'>{$t->topic_name}</td><td style='padding:6px; border:1px solid #ddd;'>".ucfirst($t->priority)."</td><td style='padding:6px; border:1px solid #ddd;'><span style='background:{$badgeColor}; color:#fff; padding:2px 6px; border-radius:3px;'>".strtoupper($t->status)."</span></td><td style='padding:6px; border:1px solid #ddd;'>{$t->created_at->format('d-M-Y H:i')}</td></tr>";
                            }
                            $html .= '</table>';

                            return new HtmlString($html);
                        }),
                ]),

            // 9. Connection Link Info (fa-sitemap)
            Actions\Action::make('connectionLinkInfo')
                ->label('Connection Link Info')
                ->icon('heroicon-o-rectangle-group')
                ->color('info')
                ->authorize(fn (): bool => Auth::user()?->hasAnyActionPermission('view_customer_link', 'link_info_edit') ?? false)
                ->modalHeading('Physical & Logical Connection Link')
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close')
                ->form([
                    Forms\Components\Placeholder::make('topology_view')
                        ->label('')
                        ->content(fn () => view('filament.resources.subscriber-resource.components.connection-link-modal', [
                            'subscriber' => $this->record,
                        ])),
                ]),

            // 10. SMS Report & Send SMS (fas fa-list-ol)
            Actions\Action::make('smsReport')
                ->label('SMS Report')
                ->icon('heroicon-o-chat-bubble-bottom-center-text')
                ->color('info')
                ->authorize(fn (): bool => Auth::user()?->hasAnyActionPermission('view_customer_sms', 'sms_send', 'sms_to_all') ?? false)
                ->modalHeading(fn (): string => "SMS Messages: {$this->record->name}")
                ->form([
                    Forms\Components\Textarea::make('custom_message')
                        ->label('Send Custom SMS / Notice')
                        ->visible(fn (): bool => Auth::user()?->hasAnyActionPermission('sms_send', 'sms_to_all') ?? false)
                        ->placeholder('e.g. Dear customer, scheduled maintenance on our optical line tonight from 2AM to 4AM.')
                        ->rows(2)
                        ->helperText('Keywords: #USERNAME#, #CUSTOMER_ID#, #EXPIRY_DATE#, #DUE#, #BALANCE#'),
                    Forms\Components\Placeholder::make('sms_history')
                        ->label('Recent SMS Sent')
                        ->content(function () {
                            $logs = SmsLog::where('subscriber_id', $this->record->id)
                                ->latest()
                                ->take(5)
                                ->get();

                            if ($logs->isEmpty()) {
                                return new HtmlString('<div style="color:#888; font-size:12px;">No SMS logs found for this customer.</div>');
                            }

                            $html = '<div style="font-size:12px;">';
                            foreach ($logs as $l) {
                                $html .= "<div style='border-bottom:1px solid #eee; padding:4px 0;'><span style='color:#007bff; font-weight:bold;'>{$l->created_at->format('d-M-Y h:i A')}:</span> ".e($l->message).'</div>';
                            }
                            $html .= '</div>';

                            return new HtmlString($html);
                        }),
                ])
                ->action(function (array $data, SmsService $smsService) {
                    if (! empty($data['custom_message'])) {
                        abort_unless(Auth::user()?->hasAnyActionPermission('sms_send', 'sms_to_all'), 403);
                        $smsService->send($this->record->phone, $data['custom_message'], $this->record);
                        Notification::make()->title('SMS Dispatched!')->body("Sent to {$this->record->phone}.")->success()->send();
                    }
                }),

            // 11. Real Time Traffic Graph (far fa-chart-bar)
            Actions\Action::make('trafficGraph')
                ->label('Traffic Graph')
                ->icon('heroicon-o-chart-bar')
                ->color('info')
                ->authorize(fn (): bool => Auth::user()?->hasAnyActionPermission('view_customer_traffic', 'view_reports') ?? false)
                ->modalHeading(fn (): string => "Real-Time Bandwidth Monitor: {$this->record->pppoe_username}")
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close')
                ->modalWidth('3xl')
                ->form([
                    Forms\Components\Placeholder::make('graph_view')
                        ->label('')
                        ->content(function (MikrotikService $mikrotik) {
                            $initialTraffic = $mikrotik->getSubscriberTraffic($this->record);

                            return view('filament.resources.subscriber-resource.components.traffic-graph-modal', [
                                'subscriber' => $this->record,
                                'initialTraffic' => $initialTraffic,
                            ]);
                        }),
                ]),

            // 12. Ping !! (fas fa-play-circle)
            Actions\Action::make('pingSubscriber')
                ->label('Ping Test')
                ->icon('heroicon-o-play')
                ->color('gray')
                ->authorize(fn (): bool => Auth::user()?->hasAnyActionPermission('ping_customer', 'manage_olts') ?? false)
                ->modalHeading(fn (): string => "ICMP Ping Test: {$this->record->pppoe_username}")
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close')
                ->form([
                    Forms\Components\Placeholder::make('ping_view')
                        ->label('')
                        ->content(fn () => view('filament.resources.subscriber-resource.components.ping-modal', [
                            'subscriber' => $this->record,
                        ])),
                ]),

            // 13. Check/Sync User in MikroTik (fas fa-search)
            Actions\Action::make('checkRouterStatus')
                ->label('Check MikroTik')
                ->icon('heroicon-o-magnifying-glass')
                ->color('primary')
                ->authorize(fn (): bool => Auth::user()?->hasActionPermission('sync_mikrotik') ?? false)
                ->modalHeading(fn (): string => "MikroTik Router Secret & Session Status: {$this->record->pppoe_username}")
                ->modalSubmitActionLabel('Sync / Re-push Secret')
                ->form([
                    Forms\Components\Placeholder::make('mkt_status')
                        ->label('')
                        ->content(function (MikrotikService $mikrotik) {
                            $sub = $this->record;
                            $router = $sub->router;

                            if (! $router) {
                                return new HtmlString("<div style='color:#ef4444; font-family:monospace; padding:12px; background:#0f172a; border-radius:6px;'>No router assigned to this subscriber.</div>");
                            }

                            $data = $mikrotik->getSecretAndSession($router, $sub->pppoe_username);
                            if (! $data['success']) {
                                return new HtmlString("<div style='color:#ef4444; font-family:monospace; padding:12px; background:#0f172a; border-radius:6px;'>Unable to communicate with MikroTik router ({$router->name}): ".e($data['error']).'</div>');
                            }

                            $sec = $data['secret'];
                            $act = $data['active'];

                            $html = "<div style='font-family:monospace; background:#0f172a; color:#38bdf8; padding:16px; border-radius:6px; font-size:12px; line-height:1.6;'>";
                            $html .= "<div style='color:#94a3b8; font-weight:bold;'>[ROUTER GATEWAY]</div>";
                            $html .= '<div>Router         : <strong>'.e($router->name).'</strong> ('.e($router->ip_address).':'.e((string) $router->api_port).')</div>';
                            $html .= '<div>RouterOS       : '.e((string) $router->routeros_version).' (Identity: '.e((string) $router->identity).')</div>';

                            $html .= "<div style='margin-top:12px; color:#94a3b8; font-weight:bold;'>[PPP SECRET RECORD ON MIKROTIK]</div>";
                            if ($sec) {
                                $isDisabled = ($sec['disabled'] ?? 'false') === 'true' || ($sec['disabled'] ?? '') === 'yes';
                                $statusLabel = $isDisabled ? "<span style='color:#ef4444;'>DISABLED [YES]</span>" : "<span style='color:#22c55e;'>ENABLED [NO]</span>";
                                $html .= "<div>Found on Router: <span style='color:#22c55e; font-weight:bold;'>YES (.id: ".e($sec['.id']).')</span></div>';
                                $html .= '<div>Username       : <strong>'.e($sec['name']).'</strong></div>';
                                $html .= '<div>Profile        : '.e($sec['profile']).'</div>';
                                $html .= '<div>Service        : '.e($sec['service'] ?? 'pppoe').'</div>';
                                $html .= "<div>Status         : {$statusLabel}</div>";
                                $html .= '<div>Comment        : '.e($sec['comment'] ?? 'None').'</div>';
                                $html .= '<div>Caller ID      : '.e($sec['caller-id'] ?: 'Any').'</div>';
                            } else {
                                $html .= "<div>Found on Router: <span style='color:#ef4444; font-weight:bold;'>NO (Secret does not exist on MikroTik)</span></div>";
                                $html .= "<div style='color:#f59e0b;'>Click 'Sync / Re-push Secret' below to create this secret on the router.</div>";
                            }

                            $html .= "<div style='margin-top:12px; color:#94a3b8; font-weight:bold;'>[ACTIVE SESSION STATUS]</div>";
                            if ($act) {
                                $html .= "<div>Session Status : <span style='color:#22c55e; font-weight:bold;'>ONLINE / ACTIVE</span></div>";
                                $html .= "<div>Assigned IP    : <span style='color:#38bdf8;'>".e($act['address'] ?? 'N/A').'</span></div>';
                                $html .= '<div>Caller ID (MAC): '.e($act['caller-id'] ?? ($act['mac-address'] ?? 'N/A')).'</div>';
                                $html .= '<div>Uptime         : '.e($act['uptime'] ?? 'N/A').'</div>';
                            } else {
                                $html .= "<div>Session Status : <span style='color:#94a3b8;'>OFFLINE / DISCONNECTED</span></div>";
                            }

                            $html .= '</div>';

                            return new HtmlString($html);
                        }),
                ])
                ->action(function (MikrotikService $mikrotik) {
                    $sub = $this->record;
                    if ($sub->router && $sub->package) {
                        $synced = $mikrotik->syncSecret(
                            router: $sub->router,
                            username: $sub->pppoe_username,
                            password: $sub->pppoe_password,
                            profile: $sub->getMikrotikProfile(),
                            comment: "Exp: {$sub->expiry_date?->format('Y-m-d')}".($sub->is_locked ? ' [LOCKED]' : ($sub->isExpired() ? ' [EXPIRED]' : '')),
                            disabled: $sub->status === 'disabled'
                        );
                        if ($synced) {
                            Notification::make()
                                ->title('Secret Re-Synchronized')
                                ->body("Pushed {$sub->pppoe_username} to {$sub->router->name}.")
                                ->success()
                                ->send();
                        } else {
                            Notification::make()
                                ->title('Sync Failed')
                                ->body("Failed to push to {$sub->router->name}. Please verify that profile '{$sub->package->mikrotik_profile}' exists on the router.")
                                ->danger()
                                ->send();
                        }
                    }
                }),

            // 14. Print Payment Slip (fas fa-print)
            Actions\Action::make('printInvoice')
                ->label('Print Slip')
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->authorize(fn (): bool => Auth::user()?->hasAnyActionPermission('print_customer_receipt', 'view_reports') ?? false)
                ->modalHeading('Print Money Receipt')
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close')
                ->form([
                    Forms\Components\Placeholder::make('slip_view')
                        ->label('')
                        ->content(fn () => view('filament.resources.subscriber-resource.components.payment-slip-modal', [
                            'subscriber' => $this->record,
                        ])),
                ]),

            // 15. Show Invoice (fa-file-invoice-dollar)
            Actions\Action::make('showInvoice')
                ->label('Show Invoice')
                ->icon('heroicon-o-document-currency-dollar')
                ->color('info')
                ->authorize(fn (): bool => Auth::user()?->hasAnyActionPermission('view_customer_invoice', 'view_reports') ?? false)
                ->modalHeading('Customer Bill Invoice')
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close')
                ->form([
                    Forms\Components\Placeholder::make('inv_view')
                        ->label('')
                        ->content(fn () => view('filament.resources.subscriber-resource.components.invoice-modal', [
                            'subscriber' => $this->record,
                        ])),
                ]),

            // 16. Router Login (fas fa-laptop-code)
            Actions\Action::make('clientRouterLogin')
                ->label('Router Login')
                ->icon('heroicon-o-computer-desktop')
                ->color('info')
                ->authorize(fn (): bool => Auth::user()?->hasAnyActionPermission('open_customer_router', 'manage_olts') ?? false)
                ->modalHeading('Client Router Management')
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close')
                ->form([
                    Forms\Components\Placeholder::make('cpe_view')
                        ->label('')
                        ->content(fn () => view('filament.resources.subscriber-resource.components.router-login-modal', [
                            'subscriber' => $this->record,
                        ])),
                ]),

            // 17. Change MAC Address
            Actions\Action::make('changeMacAddress')
                ->label('Change MAC Address')
                ->icon('heroicon-o-hashtag')
                ->authorize(fn (): bool => (Auth::user()?->hasActionPermission('edit_user_mac')) ?? false)
                ->modalHeading(fn (): string => "Update MAC Address: {$this->record->pppoe_username}")
                ->form([
                    Forms\Components\TextInput::make('mac_address')
                        ->label('MAC Address')
                        ->placeholder('e.g. D8:32:14:4F:02:69')
                        ->default(fn () => $this->record->mac_address)
                        ->required(),
                ])
                ->action(function (array $data) {
                    $this->record->update(['mac_address' => strtoupper($data['mac_address'])]);
                    Notification::make()->title('MAC Address Updated')->success()->send();
                }),

            // 18. Change Contact Info
            Actions\Action::make('changeContact')
                ->label('Change Contact')
                ->icon('heroicon-o-phone')
                ->authorize(fn (): bool => ! $this->isMainPanelViewingResellerCustomer() && ((Auth::user()?->hasActionPermission('edit_user_mobile')) ?? false))
                ->modalHeading(fn (): string => "Update Contact: {$this->record->name}")
                ->form([
                    Forms\Components\TextInput::make('phone')
                        ->label('Primary Mobile Phone')
                        ->default(fn () => $this->record->phone)
                        ->required(),
                    Forms\Components\TextInput::make('email')
                        ->label('Email Address')
                        ->email()
                        ->default(fn () => $this->record->email),
                ])
                ->action(function (array $data) {
                    $this->record->update($data);
                    Notification::make()->title('Contact Info Updated')->success()->send();
                }),

            // 19. Change Package (fa-recycle)
            Actions\Action::make('changePackage')
                ->label('Change Package')
                ->icon('heroicon-o-squares-plus')
                ->color('info')
                ->authorize(fn (): bool => Auth::user()?->hasActionPermission('change_package') ?? false)
                ->modalHeading(fn (): string => "Change Package: {$this->record->pppoe_username}")
                ->form([
                    Forms\Components\Select::make('package_id')
                        ->label('Select Internet Package')
                        ->options(fn () => Package::availableForZone(Auth::user()?->operatorZone())->pluck('name', 'id'))
                        ->default(fn (): ?int => $this->record->package_id)
                        ->required(),
                ])
                ->action(function (array $data, MikrotikService $mikrotik) {
                    /** @var Subscriber $subscriber */
                    $subscriber = $this->record;
                    $newPackage = Package::availableForZone(Auth::user()?->operatorZone())->findOrFail($data['package_id']);
                    $subscriber->changePackage($newPackage, $mikrotik);

                    Notification::make()
                        ->title('Package Changed!')
                        ->body("Profile updated to {$newPackage->name} on router.")
                        ->success()
                        ->send();
                }),

            // 20. Change Billing Cycle (fa-calendar-alt) — maXim ibcyclechangelst pixel-to-pixel modal
            Actions\Action::make('changeBillingCycle')
                ->label('Billing Cycle')
                ->icon('heroicon-o-calendar')
                ->color('gray')
                ->authorize(fn (): bool => SubscriberResource::canChangeBillingCycle())
                ->visible(fn (): bool => SubscriberResource::canChangeBillingCycle())
                ->modalHeading(false)
                ->modalWidth('4xl')
                ->modalSubmitAction(false)
                ->modalCancelAction(false)
                ->modalContent(fn () => view('filament.resources.subscriber-resource.components.change-billing-cycle-modal', [
                    'subscriber' => $this->record,
                ])),

            // 21. Lock / Unlock Account
            Actions\Action::make('toggleLock')
                ->label(fn (): string => $this->record->is_locked ? 'Unlock Account' : 'Lock Account')
                ->icon(fn (): string => $this->record->is_locked ? 'heroicon-o-lock-open' : 'heroicon-o-lock-closed')
                ->color(fn (): string => $this->record->is_locked ? 'success' : 'danger')
                ->authorize(fn (): bool => Auth::user()?->hasActionPermission('lock_subscriber') ?? false)
                ->requiresConfirmation()
                ->modalHeading(fn (): string => $this->record->is_locked ? "Unlock {$this->record->pppoe_username}" : "Lock {$this->record->pppoe_username}")
                ->modalDescription(fn (): string => $this->record->is_locked
                    ? 'Unlocking restores package profile on MikroTik and re-enables service.'
                    : 'Locking changes user profile to "Expired" on MikroTik and drops active session.')
                ->action(function (MikrotikService $mikrotik) {
                    $locked = $this->record->toggleLock($mikrotik);
                    Notification::make()
                        ->title($locked ? 'Customer Account Locked' : 'Customer Account Unlocked')
                        ->body($locked
                            ? 'User profile changed to "Expired" on MikroTik and active session removed.'
                            : 'Package profile restored on MikroTik.')
                        ->color($locked ? 'danger' : 'success')
                        ->send();
                }),

            // 21b. Lock / Unlock Account with SMS
            Actions\Action::make('toggleLockAndSms')
                ->label(fn (): string => $this->record->is_locked ? 'Unlock & Send SMS' : 'Lock & Send SMS')
                ->icon(fn (): string => $this->record->is_locked ? 'heroicon-o-lock-open' : 'heroicon-o-lock-closed')
                ->color(fn (): string => $this->record->is_locked ? 'success' : 'danger')
                ->authorize(fn (): bool => Auth::user()?->hasActionPermission('lock_subscriber')
                    && Auth::user()->hasAnyActionPermission('lock_subscriber_with_sms', 'sms_send', 'sms_to_all'))
                ->requiresConfirmation()
                ->modalHeading(fn (): string => $this->record->is_locked ? "Unlock {$this->record->pppoe_username} & Send SMS" : "Lock {$this->record->pppoe_username} & Send SMS")
                ->modalDescription(fn (): string => $this->record->is_locked
                    ? 'Unlocking restores package profile, drops active session, and sends reconnection SMS to customer.'
                    : 'Locking changes profile to "Expired" on MikroTik, drops active session, and sends disconnection SMS to customer.')
                ->action(function (MikrotikService $mikrotik, SmsService $sms) {
                    $locked = $this->record->toggleLock($mikrotik);
                    if ($locked) {
                        $sms->sendCutoffAlert($this->record);
                    } else {
                        $expiry = $this->record->expiry_date ? $this->record->expiry_date->format('d M Y') : 'N/A';
                        $sms->send(
                            $this->record->phone,
                            "Dear {$this->record->name}, your internet connection ({$this->record->pppoe_username}) has been unlocked. Validity: {$expiry}. Thank you!",
                            $this->record
                        );
                    }
                    Notification::make()
                        ->title($locked ? 'Customer Account Locked & SMS Sent' : 'Customer Account Unlocked & SMS Sent')
                        ->body($locked
                            ? 'User profile changed to "Expired" on MikroTik, active session removed, and alert SMS dispatched.'
                            : 'Package profile restored on MikroTik and SMS dispatched.')
                        ->color($locked ? 'danger' : 'success')
                        ->send();
                }),

            Actions\Action::make('togglePermanentStatus')
                ->label(fn (): string => $this->record->status === 'disabled' ? 'Enable Service' : 'Permanent Disable')
                ->authorize(fn (): bool => Auth::user()?->hasActionPermission($this->record->is_corporate ? 'corp_status_change' : 'permanent_disable') ?? false)
                ->requiresConfirmation()
                ->action(function (): void {
                    $disabled = $this->record->status !== 'disabled';
                    $this->record->update(['status' => $disabled ? 'disabled' : 'active']);

                    Notification::make()->title($disabled ? 'Customer Disabled' : 'Customer Enabled')->success()->send();
                }),

            // 22. Grant Grace Time
            Actions\Action::make('grantGraceTime')
                ->label('Grace Time')
                ->icon('heroicon-o-clock')
                ->color('info')
                ->authorize(fn (): bool => Auth::user()?->hasActionPermission('grant_grace_time') ?? false)
                ->modalHeading(fn (): string => "Grant Grace Period: {$this->record->name}")
                ->form([
                    Forms\Components\TextInput::make('grace_days')
                        ->label('Grace Period (Days)')
                        ->numeric()
                        ->default(2)
                        ->minValue(1)
                        ->maxValue(30)
                        ->required(),
                    Forms\Components\Textarea::make('notes')
                        ->label('Reason / Notes')
                        ->placeholder('e.g. Customer promised payment tomorrow after office'),
                ])
                ->action(function (array $data, MikrotikService $mikrotik) {
                    $days = (int) $data['grace_days'];
                    $graceUntil = now()->addDays($days);

                    $this->record->update([
                        'grace_period_days' => $days,
                        'grace_until' => $graceUntil,
                        'status' => 'active',
                    ]);

                    if ($this->record->router && $this->record->package) {
                        $mikrotik->syncSecret(
                            router: $this->record->router,
                            username: $this->record->pppoe_username,
                            password: $this->record->pppoe_password,
                            profile: $this->record->package->mikrotik_profile,
                            comment: "Grace until {$graceUntil->format('Y-m-d H:i')} | {$data['notes']}",
                            disabled: false
                        );
                    }

                    Notification::make()
                        ->title('Grace Time Granted!')
                        ->body("Protected until {$graceUntil->format('d M Y, h:i A')}.")
                        ->info()
                        ->send();
                }),

            // 23. Permanent Discount
            Actions\Action::make('addDiscount')
                ->label('Permanent Discount')
                ->icon('heroicon-o-receipt-percent')
                ->authorize(fn (): bool => ! $this->isMainPanelViewingResellerCustomer() && (Auth::user()?->canSetPermanentDiscount() ?? false))
                ->modalHeading(fn (): string => "Permanent Monthly Discount: {$this->record->name}")
                ->form([
                    Forms\Components\TextInput::make('monthly_discount')
                        ->label('Monthly Discount Amount (৳)')
                        ->numeric()
                        ->default(fn () => (float) ($this->record->monthly_discount ?? 0))
                        ->required(),
                ])
                ->action(function (array $data) {
                    $this->record->update(['monthly_discount' => (float) $data['monthly_discount']]);
                    Notification::make()->title('Discount Updated!')->success()->send();
                }),

            // 24. Edit IP Address
            Actions\Action::make('editIpAddress')
                ->label('Edit IP Address')
                ->icon('heroicon-o-globe-alt')
                ->authorize(fn (): bool => Auth::user()?->hasActionPermission('edit_customer_ip') ?? false)
                ->modalHeading(fn (): string => "Assign IP Address: {$this->record->pppoe_username}")
                ->form([
                    Forms\Components\TextInput::make('static_ip')
                        ->label('Static IP Address (Leave blank for Dynamic Pool)')
                        ->placeholder('e.g. 172.24.2.30')
                        ->default(fn () => $this->record->static_ip),
                    Forms\Components\Select::make('connection_type')
                        ->label('Connection Mode')
                        ->options(Subscriber::CONNECTION_TYPES)
                        ->default(fn () => $this->record->connection_type ?? 'home_pppoe')
                        ->required(),
                ])
                ->action(function (array $data) {
                    $this->record->update([
                        'static_ip' => $data['static_ip'] ?: null,
                        'connection_type' => $data['connection_type'],
                    ]);
                    Notification::make()->title('IP Address & Mode Updated')->success()->send();
                }),

            // 25. Edit Box & Splitter
            Actions\Action::make('editBox')
                ->label('Edit Box / Port')
                ->icon('heroicon-o-archive-box')
                ->authorize(fn (): bool => (Auth::user()?->hasActionPermission('edit_sw_port')) ?? false)
                ->modalHeading(fn (): string => "Assign Distribution Box: {$this->record->name}")
                ->form([
                    Forms\Components\Select::make('box_id')
                        ->label('Distribution Box / Splitter')
                        ->options(fn () => DistributionBox::visibleTo(Auth::user())->pluck('name', 'id'))
                        ->default(fn () => $this->record->box_id)
                        ->searchable()
                        ->preload(),
                ])
                ->action(function (array $data) {
                    $this->record->update(['box_id' => $data['box_id'] ?: null]);
                    Notification::make()->title('Box Assigned')->success()->send();
                }),

            // 26. Transfer POP
            Actions\Action::make('transferPop')
                ->label('Transfer POP')
                ->icon('heroicon-o-arrows-right-left')
                ->color('warning')
                ->authorize(fn (): bool => ! $this->isMainPanelViewingResellerCustomer() && Auth::user()?->canAccessAllCustomerOwners() && Auth::user()->hasActionPermission('edit_user_pop'))
                ->modalHeading(fn (): string => "Transfer {$this->record->name} to Another POP")
                ->form([
                    Forms\Components\Select::make('target_pop_id')
                        ->label('Destination POP')
                        ->options(fn () => Pop::where('id', '!=', $this->record->pop_id)->pluck('name', 'id'))
                        ->required()
                        ->searchable()
                        ->preload()
                        ->live(),
                    Forms\Components\Select::make('target_zone_id')
                        ->label('Destination Zone / SDT (Optional)')
                        ->options(fn (Forms\Get $get) => Zone::when($get('target_pop_id'), fn ($q, $p) => $q->where('pop_id', $p))->pluck('name', 'id'))
                        ->searchable()
                        ->preload(),
                    Forms\Components\Textarea::make('transfer_note')
                        ->label('Transfer Reason / Notes')
                        ->placeholder('e.g. Subscriber relocation or branch handover')
                        ->rows(2),
                ])
                ->action(function (array $data) {
                    $targetPop = Pop::findOrFail($data['target_pop_id']);
                    $oldPopName = $this->record->pop?->name ?? 'Main POP';
                    $transferredBy = Auth::user()?->name ?? 'Administrator';
                    $timeStr = now()->format('d M Y, h:i A');
                    $note = trim($data['transfer_note'] ?? '');
                    $log = "\n[Transferred from {$oldPopName} to {$targetPop->name} by {$transferredBy} on {$timeStr}".($note ? " | Reason: {$note}" : '').']';

                    $updateData = [
                        'pop_id' => $targetPop->id,
                        'comment' => trim(($this->record->comment ?? '').$log),
                    ];

                    if (! empty($data['target_zone_id'])) {
                        $updateData['zone_id'] = $data['target_zone_id'];
                    }

                    $this->record->update($updateData);

                    Notification::make()
                        ->title('Subscriber Transferred!')
                        ->body("{$this->record->name} is now assigned to {$targetPop->name}.")
                        ->success()
                        ->send();
                }),

            // 27. Change Customer Priority / Class (Maxim classedit)
            Actions\Action::make('changeCustomerPriority')
                ->label('Change Customer Priority')
                ->icon('heroicon-o-arrows-right-left')
                ->color('primary')
                ->authorize(fn (): bool => (Auth::user()?->hasActionPermission('edit_user_class')) ?? false)
                ->modalHeading('CHANGE Customer Class/Priority')
                ->modalWidth('md')
                ->modalSubmitActionLabel('Save')
                ->form([
                    Forms\Components\Placeholder::make('customer_details')
                        ->label('')
                        ->content(fn (): HtmlString => new HtmlString('
                            <div style="font-family: inherit; font-size: 13px; line-height: 1.8; margin-bottom: 8px;">
                                <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #e2e8f0; padding: 5px 0;">
                                    <span style="color: #64748b; font-weight: 600;">Cust Name:</span>
                                    <strong style="color: #0f172a;">'.e($this->record->name).'</strong>
                                </div>
                                <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #e2e8f0; padding: 5px 0;">
                                    <span style="color: #64748b; font-weight: 600;">Username:</span>
                                    <strong style="color: #0f172a;">'.e($this->record->pppoe_username).'</strong>
                                </div>
                                <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #e2e8f0; padding: 5px 0;">
                                    <span style="color: #64748b; font-weight: 600;">Customer ID:</span>
                                    <strong style="color: #0f172a;">'.e($this->record->customer_id ?? (string) $this->record->id).'</strong>
                                </div>
                                <div style="display: flex; justify-content: space-between; padding: 5px 0;">
                                    <span style="color: #64748b; font-weight: 600;">OLD Class:</span>
                                    <strong style="color: '.($this->record->is_vip ? '#d97706' : ($this->record->is_free ? '#16a34a' : '#475569')).';">'.e($this->record->is_vip ? 'VIP' : ($this->record->is_free ? 'Free' : '')).'</strong>
                                </div>
                            </div>
                        ')),
                    Forms\Components\Select::make('new_class')
                        ->label('* New Class:')
                        ->options([
                            'regular' => '',
                            'vip' => 'VIP',
                            'free' => 'Free',
                        ])
                        ->placeholder('')
                        ->default(fn (): string => $this->record->is_vip ? 'vip' : ($this->record->is_free ? 'free' : 'regular'))
                        ->required(),
                ])
                ->action(function (array $data) {
                    $oldClass = $this->record->is_vip ? 'VIP' : ($this->record->is_free ? 'Free' : 'None');
                    $newClassKey = $data['new_class'] ?? 'regular';
                    $newClassName = match ($newClassKey) {
                        'vip' => 'VIP',
                        'free' => 'Free',
                        default => 'Regular',
                    };

                    $this->record->setCustomerClass($newClassKey);

                    $user = Auth::user()?->name ?? 'Admin';
                    $time = now()->format('d M Y, h:i A');
                    $log = "\n[Customer Class updated from {$oldClass} to {$newClassName} by {$user} on {$time}]";
                    $this->record->update([
                        'comment' => trim(($this->record->comment ?? '').$log),
                    ]);

                    Notification::make()
                        ->title('Customer Priority / Class Updated')
                        ->body("Customer '{$this->record->name}' ({$this->record->pppoe_username}) class updated to {$newClassName}.")
                        ->success()
                        ->send();

                    $this->record = $this->record->fresh();
                }),

            // 27. Laser Power Query
            Actions\Action::make('checkLaser')
                ->label('Laser Power')
                ->icon('heroicon-o-signal')
                ->color('warning')
                ->authorize(fn (): bool => Auth::user()?->hasActionPermission('check_laser') ?? false)
                ->action(function (OltService $oltService) {
                    $onu = $this->record->onu;
                    if (! $onu) {
                        Notification::make()->title('No ONU Assigned')->warning()->send();

                        return;
                    }

                    $result = $oltService->checkLaserPower($onu);
                    if ($result['success']) {
                        $health = $result['health'];
                        Notification::make()
                            ->title("Optical Power: {$result['rx_power']} dBm")
                            ->body("{$onu->pon_port}:{$onu->onu_id} | {$health['label']}")
                            ->color($health['color'])
                            ->duration(8000)
                            ->send();
                    } else {
                        Notification::make()->title('OLT Query Failed')->body($result['message'])->danger()->send();
                    }
                }),

            // 28. Edit Profile
            Actions\EditAction::make()
                ->label('Edit Profile')
                ->icon('heroicon-o-pencil-square')
                ->color('primary')
                ->authorize(fn (): bool => Auth::user()?->hasActionPermission('edit_subscriber') ?? false),

            Actions\Action::make('customerHistory')
                ->label('Show History')
                ->authorize(fn (): bool => Auth::user()?->hasActionPermission('view_customer_history') ?? false)
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close')
                ->modalContent(fn () => view('filament.resources.subscriber-resource.components.customer-history', [
                    'entries' => $this->record->activityLogs()->latest('created_at')->limit(25)->get(['action', 'created_at']),
                ])),

            Actions\Action::make('customerLoginMessages')
                ->label('Show Login Msg')
                ->authorize(fn (): bool => Auth::user()?->hasActionPermission('view_customer_login_messages') ?? false)
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close')
                ->form([
                    Forms\Components\Placeholder::make('last_seen')->label('Last Seen Online')
                        ->content(fn (): string => $this->record->last_seen_online?->format('d M Y, h:i A') ?? 'Unavailable'),
                    Forms\Components\Placeholder::make('last_logout')->label('Last Logout')
                        ->content(fn (): string => $this->record->last_logout?->format('d M Y, h:i A') ?? 'Unavailable'),
                ]),

            // Fallback aliases for tests and external triggers
            Actions\Action::make('searchPayments')
                ->label('Payment History')
                ->authorize(fn (): bool => Auth::user()?->hasAnyActionPermission('view_customer_payment_history', 'view_reports') ?? false)
                ->url(fn (): string => route('filament.admin.resources.subscribers.view', $this->record)),
            Actions\Action::make('smsCustomer')
                ->label('Send SMS')
                ->authorize(fn (): bool => (Auth::user()?->hasActionPermission('sms_send') || Auth::user()?->hasActionPermission('sms_to_all')) ?? false)
                ->action(fn () => $this->mountAction('smsReport')),
        ];
    }
}
