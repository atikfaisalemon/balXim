<x-filament-panels::page class="subscriber-profile-page">
    @php
        $subscriber = $this->record;
        $package = $subscriber->package;
        $router = $subscriber->router;
        $pop = $subscriber->pop;
        $zone = $subscriber->zone;
        $onu = $subscriber->onu;
        $relationManagers = $this->getRelationManagers();
    @endphp

    {{-- FontAwesome 5 CDN matching exact maXim icon styles --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />

    <style>
        /* Hide Filament default top header action buttons to keep page clean */
        .subscriber-profile-page .fi-header .fi-ac,
        .subscriber-profile-page .fi-header-actions,
        .fi-header-actions {
            display: none !important;
        }

        .maxim-profile-wrap {
            width: 100%;
            margin: 0 auto;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 13px;
        }

        .maxim-detail-table {
            width: 100%;
            border-collapse: collapse;
            background-color: #ffffff;
            border: 1px solid #b5b5b5;
            color: #212529;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        }

        .dark .maxim-detail-table {
            background-color: #181824;
            border-color: #3b3b4f;
            color: #e2e8f0;
        }

        .maxim-header-bar {
            background-color: #A3E4D7 !important;
            color: #111111 !important;
            font-weight: bold;
            font-size: 14px;
            text-align: center;
            padding: 7px 10px;
            letter-spacing: 0.5px;
            border: 1px solid #7bc5b5 !important;
        }

        .dark .maxim-header-bar {
            background-color: #1b4942 !important;
            color: #d1fae5 !important;
            border-color: #2d6a5f !important;
        }

        .maxim-detail-table td {
            padding: 6px 12px;
            border: 1px solid #dcdcdc;
            vertical-align: middle;
            font-size: 13px;
        }

        .dark .maxim-detail-table td {
            border-color: #2e2e42;
        }

        .maxim-lbl {
            width: 28%;
            text-align: right;
            font-weight: bold;
            background-color: #fbfbfb;
            color: #222222;
            white-space: nowrap;
        }

        .dark .maxim-lbl {
            background-color: #1f1f2e;
            color: #cbd5e1;
        }

        .maxim-val {
            text-align: left;
            background-color: #ffffff;
            color: #111111;
        }

        .dark .maxim-val {
            background-color: #181824;
            color: #f1f5f9;
        }

        .maxim-detail-table tr:hover td {
            background-color: #FFF8DC;
        }

        .dark .maxim-detail-table tr:hover td {
            background-color: #252538;
        }

        .maxim-detail-table tr.maxim-header-row:hover td {
            background-color: #A3E4D7 !important;
        }

        .dark .maxim-detail-table tr.maxim-header-row:hover td {
            background-color: #1b4942 !important;
        }

        .maxim-toolbar-cell {
            background-color: #ffffff !important;
            text-align: center;
            padding: 10px 8px !important;
            border: 1px solid #cccccc !important;
            white-space: normal;
            line-height: 2;
        }

        .dark .maxim-toolbar-cell {
            background-color: #181824 !important;
            border-color: #3b3b4f !important;
        }

        .maxim-toolbar-cell a,
        .maxim-toolbar-cell span.action-btn {
            display: inline-block;
            cursor: pointer;
            margin: 0 4px;
            transition: transform 0.15s ease;
        }

        .maxim-toolbar-cell a:hover,
        .maxim-toolbar-cell span.action-btn:hover {
            transform: scale(1.18);
        }

        .maxim-toolbar-divider {
            color: #888888;
            font-size: 18px;
            font-weight: 300;
            user-select: none;
            margin: 0 2px;
        }

        .maxim-btn-mini {
            display: inline-block;
            padding: 2px 9px;
            font-size: 11px;
            font-weight: 600;
            background-color: #f2f2f2;
            color: #333333;
            border: 1px solid #adadad;
            border-radius: 3px;
            cursor: pointer;
            text-decoration: none;
            line-height: 1.4;
        }

        .dark .maxim-btn-mini {
            background-color: #2b2b3d;
            color: #e2e8f0;
            border-color: #4b4b63;
        }

        .maxim-btn-mini:hover {
            background-color: #e0e0e0;
            border-color: #888888;
        }

        .dark .maxim-btn-mini:hover {
            background-color: #3b3b52;
        }

        .maxim-photo-box {
            width: 95px;
            text-align: center;
            vertical-align: middle !important;
            background-color: #ffffff !important;
            border: 1px solid #dcdcdc;
            padding: 8px !important;
        }

        .dark .maxim-photo-box {
            background-color: #1f1f2e !important;
            border-color: #2e2e42;
        }

        .maxim-photo-placeholder {
            width: 75px;
            height: 65px;
            border: 1px dashed #b0b0b0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            font-weight: bold;
            color: #777777;
            margin: 0 auto;
            background-color: #fafafa;
        }

        .dark .maxim-photo-placeholder {
            background-color: #262638;
            border-color: #55556d;
            color: #94a3b8;
        }
        @media screen and (max-width: 639px) {
            .subscriber-profile-page > section > .fi-header {
                display: none;
            }

            .maxim-profile-wrap .maxim-detail-table td {
                padding-inline: 0.5rem;
            }

            .maxim-profile-wrap :is(.maxim-lbl, .maxim-val, .maxim-toolbar-cell) {
                white-space: normal;
                overflow-wrap: anywhere;
            }

            .maxim-profile-wrap .maxim-toolbar-divider {
                display: none;
            }

            .maxim-profile-wrap .maxim-toolbar-cell :is(a, .action-btn) {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                min-width: 2.75rem;
                min-height: 2.75rem;
                margin: 0.125rem;
                border: 1px solid #94a3b866;
                border-radius: 0.375rem;
            }

            .maxim-profile-footer {
                flex-wrap: wrap;
                gap: 0.5rem;
            }

            .maxim-profile-footer .maxim-btn-mini,
            .maxim-profile-relations .fi-tabs-item {
                min-height: 2.75rem;
            }

            .maxim-profile-relations .fi-tabs {
                flex-wrap: wrap;
            }
        }
    </style>

    <div class="maxim-profile-wrap">
        <table class="maxim-detail-table">
            <tbody>
                {{-- SECTION 1: CUSTOMER INFORMATION --}}
                <tr class="maxim-header-row">
                    <td class="maxim-header-bar" colspan="3">
                        <b>CUSTOMER INFORMATION</b>
                    </td>
                </tr>

                {{-- Row 1: Customer ID & Photo Box --}}
                <tr>
                    <td class="maxim-lbl">CUSTOMER ID:&nbsp;&nbsp;</td>
                    <td class="maxim-val">
                        <b>{{ $subscriber->customer_id ?? $subscriber->id }}</b>&nbsp;&nbsp;
                        @if($this->getAction('changeCustomerPriority')?->isVisible())
                            <a href="javascript:void(0)" wire:click="mountAction('changeCustomerPriority')" title="Change Customer Priority">
                                <i class="fa fa-exchange-alt" style="color: #007bff; font-size: 15px;"></i>
                            </a>
                        @endif
                        @if($subscriber->is_vip)
                            &nbsp;<span style="background: linear-gradient(135deg, #FFD700, #FFA500); color: #000; font-weight: bold; font-size: 11px; padding: 2px 7px; border-radius: 3px; box-shadow: 0 1px 2px rgba(0,0,0,0.15);" title="VIP Customer"><i class="fa fa-star" style="font-size: 10px;"></i> VIP</span>
                        @elseif($subscriber->is_free)
                            &nbsp;<span style="background-color: #28a745; color: #fff; font-weight: bold; font-size: 11px; padding: 2px 7px; border-radius: 3px; box-shadow: 0 1px 2px rgba(0,0,0,0.15);" title="Free Customer"><i class="fa fa-gift" style="font-size: 10px;"></i> FREE</span>
                        @endif
                        @if($this->getAction('toggleLock')?->isVisible())
                            &nbsp;&nbsp;
                            <a href="javascript:void(0)" wire:click="mountAction('toggleLock')" title="Delete / Deactivate Customer">
                                <i class="fa fa-trash" style="color: #dc3545; font-size: 15px;"></i>
                            </a>
                        @endif
                        @if($this->getAction('connectionLinkInfo')?->isVisible())
                            &nbsp;&nbsp;
                            <a href="javascript:void(0)" wire:click="mountAction('connectionLinkInfo')" title="Physical Location / Network Info">
                                <i class="fa fa-map-marker-alt" style="color: #6c757d; font-size: 15px;"></i>
                            </a>
                        @endif
                        &nbsp;&nbsp;
                        @php
                            $copyInfo = [
                                'Customer ID: '.($subscriber->customer_id ?? $subscriber->id),
                                'Username: '.$subscriber->pppoe_username,
                                auth()->user()?->hasActionPermission('view_customer_password') ? 'Password: '.$subscriber->pppoe_password : null,
                                'Name: '.$subscriber->name,
                                'Package: '.$subscriber->package?->name,
                                'Mobile: '.$subscriber->phone,
                                'Address: '.$subscriber->address,
                            ];
                        @endphp
                        <button type="button" title="Copy Info" aria-label="Copy Info"
                            onclick="navigator.clipboard.writeText({{ \Illuminate\Support\Js::from(implode("\n", array_filter($copyInfo))) }})">
                            <i class="fa fa-copy" style="color: #007bff; font-size: 15px;" aria-hidden="true"></i>
                        </button>
                    </td>
                    <td class="maxim-photo-box" rowspan="3">
                        <div class="maxim-photo-placeholder">
                            NO PHOTO
                        </div>
                        @if(auth()->user()?->hasActionPermission('edit_subscriber'))
                            <div style="margin-top: 6px;">
                                <a href="{{ App\Filament\Resources\SubscriberResource::getUrl('edit', ['record' => $subscriber]) }}" title="Subscriber BTRC Profile Form">
                                    <i class="fa fa-address-card" style="font-size: 24px; color: #FF5733;"></i>
                                </a>
                            </div>
                        @endif
                    </td>
                </tr>

                {{-- Row 2: Login ID --}}
                <tr>
                    <td class="maxim-lbl">LOGIN ID:&nbsp;&nbsp;</td>
                    <td class="maxim-val">
                        <b><big><font color="green" id="loggin_id">{{ $subscriber->pppoe_username }}</font></big></b>
                        @if($this->getAction('checkRouterStatus')?->isVisible())
                            &nbsp;
                            <a href="javascript:void(0)" wire:click="mountAction('checkRouterStatus')" title="Check Router Live Status ({{ $subscriber->is_online ? 'Online' : 'Offline' }})">
                                <i class="fa fa-lightbulb" style="font-size: 20px; color: {{ $subscriber->is_online ? 'gold' : '#a0aec0' }};"></i>
                            </a>
                        @endif
                        &nbsp;
                        @if(auth()->user()?->hasActionPermission('view_customer_password'))
                            <font color="gray">pass: {{ $subscriber->pppoe_password }}</font>
                        @endif
                    </td>
                </tr>

                {{-- Row 3: MAC Address --}}
                <tr>
                    <td class="maxim-lbl">MAC ADDRESS:&nbsp;&nbsp;</td>
                    <td class="maxim-val">
                        <table border="0" cellspacing="0" cellpadding="0" style="border:none;">
                            <tr style="background:transparent;">
                                <td style="border:none; padding:0; vertical-align:middle;">
                                    <b>{{ $subscriber->mac_address ?: 'D8:32:14:4F:02:69' }}</b>
                                    @if($this->getAction('changeMacAddress')?->isVisible())
                                        &nbsp;
                                        <button type="button" class="maxim-btn-mini" wire:click="mountAction('changeMacAddress')">Change</button>
                                    @endif
                                    <br>
                                    <font color="#8e24aa"><b>{{ $subscriber->router?->name ?? 'Tenda Technology' }}</b></font>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                {{-- Row 4: Customer Name --}}
                <tr>
                    <td class="maxim-lbl">CUSTOMER NAME:&nbsp;&nbsp;</td>
                    <td class="maxim-val" colspan="2">
                        <b>{{ $subscriber->name }}</b>
                        &nbsp;&nbsp;
                        <font color="blue">
                            <i class="fa fa-house-user fa-lg" style="font-size: 20px;" title="Home (PPPoE)"></i>
                        </font>
                        <br>
                        NID: <font color="{{ $subscriber->nid_number ? 'black' : 'red' }}"><b>{{ $subscriber->nid_number ?: 'N/A' }}</b></font>
                    </td>
                </tr>

                {{-- Row 5: Contact No --}}
                <tr>
                    <td class="maxim-lbl">CONTACT NO:&nbsp;&nbsp;</td>
                    <td class="maxim-val" colspan="2">
                        <b>{{ $subscriber->phone }}</b>
                        @if($this->getAction('changeContact')?->isVisible())
                            &nbsp;
                            <button type="button" class="maxim-btn-mini" wire:click="mountAction('changeContact')">Change</button>
                        @endif
                        @if($subscriber->phone)
                            &nbsp;
                            <a href="https://api.whatsapp.com/send?phone=88{{ preg_replace('/[^0-9]/', '', $subscriber->phone) }}" target="_blank" title="Message to WhatsApp">
                                <i class="fab fa-whatsapp" style="font-size: 18px; color: #25D366; vertical-align: middle;"></i>
                            </a>
                        @endif
                    </td>
                </tr>

                {{-- ROW 6: ALL 16 MAXIM ACTION ICONS WITH PIPES (|) --}}
                <tr>
                    <td class="maxim-toolbar-cell" colspan="3">
                        @if($this->getAction('changePassword')?->isVisible())
                            <span class="maxim-toolbar-divider">|</span>
                            {{-- 1. Reset Password --}}
                            <a href="javascript:void(0)" wire:click="mountAction('changePassword')" title="Reset PPPoE Password">
                                <i class="fa fa-key fa-2x" style="color: #007bff;"></i>
                            </a>
                        @endif

                        @if($this->getAction('recharge')?->isVisible())
                            <span class="maxim-toolbar-divider">|</span>
                            {{-- 2. Recharge --}}
                            <a href="javascript:void(0)" wire:click="mountAction('recharge')" title="Renew / Recharge Subscription">
                                <i class="fa fa-battery-three-quarters fa-2x" style="color: #007bff;"></i>
                            </a>
                        @endif

                        @if($this->getAction('paymentReport')?->isVisible())
                            <span class="maxim-toolbar-divider">|</span>
                            {{-- 3. Payment Report --}}
                            <a href="{{ \App\Filament\Resources\PaymentResource::getUrl('index', ['cust_id' => $subscriber->id]) }}" title="Payment Report &amp; History">
                                <i class="fa fa-list fa-2x" style="color: #007bff;"></i>
                            </a>

                        @endif
                        @if($this->getAction('ledgerReport')?->isVisible())
                            <span class="maxim-toolbar-divider">|</span>
                            {{-- 4. Ledger Report --}}
                            <a href="javascript:void(0)" wire:click="mountAction('ledgerReport')" title="Customer Account Ledger Statement">
                                <i class="fa fa-file-alt fa-2x" style="color: #007bff;"></i>
                            </a>
                        @endif

                        @if($this->getAction('receivePayment')?->isVisible())
                            <span class="maxim-toolbar-divider">|</span>
                            {{-- 5. Cash Receive --}}
                            <a href="javascript:void(0)" wire:click="mountAction('receivePayment')" title="Cash Receive / Quick Payment">
                                <i class="fas fa-money-bill fa-2x" style="color: #007bff;"></i>
                            </a>
                        @endif

                        @if($this->getAction('kickSession')?->isVisible())
                            <span class="maxim-toolbar-divider">|</span>
                            {{-- 6. Disconnect User / Kick Session --}}
                            <a href="javascript:void(0)" wire:click="mountAction('kickSession')" title="Disconnect User from MikroTik">
                                <i class="fa fa-unlink fa-2x" style="color: #007bff;"></i>
                            </a>
                        @endif

                        @if($this->getAction('createTicket')?->isVisible())
                            <span class="maxim-toolbar-divider">|</span>
                            {{-- 7. Create Support Ticket --}}
                            <a href="javascript:void(0)" wire:click="mountAction('createTicket')" title="Create Support Ticket">
                                <i class="fa fa-ticket-alt fa-2x" style="color: #000000;"></i>
                            </a>
                        @endif

                        @if($this->getAction('listTickets')?->isVisible())
                            <span class="maxim-toolbar-divider">|</span>
                            {{-- 8. List Tickets --}}
                            <a href="javascript:void(0)" wire:click="mountAction('listTickets')" title="List Customer Tickets">
                                <i class="fa fa-indent fa-2x" style="color: #007bff;"></i>
                            </a>
                        @endif

                        @if($this->getAction('connectionLinkInfo')?->isVisible())
                            <span class="maxim-toolbar-divider">|</span>
                            {{-- 9. Connection Link Info --}}
                            <a href="javascript:void(0)" wire:click="mountAction('connectionLinkInfo')" title="View Connection Link Info">
                                <i class="fa fa-sitemap fa-2x" style="color: #007bff;"></i>
                            </a>
                        @endif

                        @if($this->getAction('smsReport')?->isVisible())
                            <span class="maxim-toolbar-divider">|</span>
                            {{-- 10. SMS Report & Compose --}}
                            <a href="javascript:void(0)" wire:click="mountAction('smsReport')" title="SMS Report">
                                <i class="fas fa-list-ol fa-2x" style="color: #007bff;"></i>
                            </a>
                        @endif

                        @if($this->getAction('trafficGraph')?->isVisible())
                            <span class="maxim-toolbar-divider">|</span>
                            {{-- 11. Real Time Traffic Graph --}}
                            <a href="javascript:void(0)" wire:click="mountAction('trafficGraph')" title="Real Time Download-Upload Traffic Graph">
                                <i class="far fa-chart-bar fa-2x" style="color: #007bff;"></i>
                            </a>
                        @endif

                        @if($this->getAction('pingSubscriber')?->isVisible())
                            <span class="maxim-toolbar-divider">|</span>
                            {{-- 12. Ping !! --}}
                            <a href="javascript:void(0)" wire:click="mountAction('pingSubscriber')" title="Ping Host IP">
                                <i class="fas fa-play-circle fa-2x" style="color: #000000;"></i>
                            </a>
                        @endif

                        @if($this->getAction('checkRouterStatus')?->isVisible())
                            <span class="maxim-toolbar-divider">|</span>
                            {{-- 13. Check/Sync User in MikroTik --}}
                            <a href="javascript:void(0)" wire:click="mountAction('checkRouterStatus')" title="Check/Sync User in MikroTik">
                                <i class="fas fa-search fa-2x" style="color: #000000;"></i>
                            </a>
                        @endif

                        @if($this->getAction('printInvoice')?->isVisible())
                            <span class="maxim-toolbar-divider">|</span>
                            {{-- 14. Print Payment Slip --}}
                            <a href="javascript:void(0)" wire:click="mountAction('printInvoice')" title="Print Payment Slip / Thermal Receipt">
                                <i class="fas fa-print fa-2x" style="color: #000000;"></i>
                            </a>
                        @endif

                        @if($this->getAction('showInvoice')?->isVisible())
                            <span class="maxim-toolbar-divider">|</span>
                            {{-- 15. Show Invoice --}}
                            <a href="javascript:void(0)" wire:click="mountAction('showInvoice')" title="Show Bill Invoice">
                                <i class="fa fa-file-invoice-dollar fa-2x" style="color: #007bff;"></i>
                            </a>
                        @endif

                        @if($this->getAction('clientRouterLogin')?->isVisible())
                            <span class="maxim-toolbar-divider">|</span>
                            {{-- 16. Client Router Login --}}
                            <a href="javascript:void(0)" wire:click="mountAction('clientRouterLogin')" title="Client Router Management GUI">
                                <i class="fas fa-laptop-code fa-2x" style="color: #007bff;"></i>
                            </a>
                        @endif

                        @if($this->getAction('checkLaser')?->isVisible())
                            <span class="maxim-toolbar-divider">|</span>
                            {{-- 17. Laser Power Diagnostics --}}
                            <a href="javascript:void(0)" wire:click="mountAction('checkLaser')" title="FTTH - Check Optical Laser Diagnostics">
                                <i class="fa fa-signal fa-2x" style="color: #eab308;"></i>
                            </a>
                        @endif
                        <span class="maxim-toolbar-divider">|</span>
                    </td>
                </tr>

                {{-- SECTION 2: CONNECTION STATUS/INFO --}}
                <tr class="maxim-header-row">
                    <td class="maxim-header-bar" colspan="3">
                        <b>CONNECTION STATUS/INFO</b>
                    </td>
                </tr>

                {{-- Row 7: Package --}}
                <tr>
                    <td class="maxim-lbl">PACKAGE:&nbsp;&nbsp;</td>
                    <td class="maxim-val" colspan="2">
                        <b>{{ $package?->name ?? '20 Mbps' }}</b>
                        @if(auth()->user()->hasAnyActionPermission('view_customer_package_rate', 'change_package'))
                            <span class="text-gray-600 dark:text-gray-400">@ {{ number_format($package?->price ?? 500, 0) }}</span>
                        @endif
                        @if($this->getAction('changePackage')?->isVisible())
                            &nbsp;
                            <a href="javascript:void(0)" wire:click="mountAction('changePackage')" title="Change Package">
                                <i class="fa fa-recycle fa-2x" style="color: #007bff; vertical-align: middle;"></i>
                            </a>
                        @endif
                    </td>
                </tr>

                {{-- Row 8: Connection Status --}}
                <tr>
                    <td class="maxim-lbl"><b>Connection Status:</b>&nbsp;&nbsp;</td>
                    <td class="maxim-val" colspan="2">
                        <i class="fa {{ $subscriber->is_locked ? 'fa-lock' : 'fa-lock-open' }}" style="font-size: 18px; color: {{ $subscriber->is_locked ? '#dc3545' : '#28a745' }}; vertical-align: middle;"></i>
                        &nbsp;
                        <font color="{{ $subscriber->is_locked ? '#dc3545' : '#28a745' }}">
                            <b>{{ $subscriber->is_locked ? 'Locked' : 'Unlocked' }}</b>
                        </font>
                        @if($this->getAction('toggleLock')?->isVisible())
                            &nbsp;&nbsp;
                            <button type="button" class="maxim-btn-mini" wire:click="mountAction('toggleLock')">Change</button>
                            &nbsp;
                            @if($this->getAction('toggleLockAndSms')?->isVisible())
                                <button type="button" class="maxim-btn-mini" wire:click="mountAction('toggleLockAndSms')">Change And Sms send</button>
                            @endif
                        @endif
                    </td>
                </tr>

                {{-- Row 9: Account Status --}}
                <tr>
                    <td class="maxim-lbl"><b>Account Status:</b>&nbsp;&nbsp;</td>
                    <td class="maxim-val" colspan="2">
                        <font color="{{ $subscriber->status === 'active' ? '#28a745' : ($subscriber->status === 'expired' ? '#ffc107' : '#dc3545') }}">
                            <b>{{ ucfirst($subscriber->status) }}</b>
                        </font>
                        <span style="display: inline-block; font-size: 11px; font-weight: bold; color: #28a745; margin-left: 6px;">
                            {{ strtoupper($subscriber->status) }}
                        </span>
                        @if($subscriber->is_free)
                            <span style="display: inline-block; font-size: 11px; font-weight: bold; background-color: #28a745; color: #fff; padding: 1px 7px; border-radius: 3px; margin-left: 6px;">
                                FREE
                            </span>
                        @endif
                        @if($subscriber->is_vip)
                            <span style="display: inline-block; font-size: 11px; font-weight: bold; background-color: #f59e0b; color: #000; padding: 1px 7px; border-radius: 3px; margin-left: 6px;">
                                VIP
                            </span>
                        @endif
                        @if($this->getAction('togglePermanentStatus')?->isVisible())
                            &nbsp;&nbsp;
                            <button type="button" class="maxim-btn-mini" wire:click="mountAction('togglePermanentStatus')">{{ $this->getAction('togglePermanentStatus')->getLabel() }}</button>
                        @endif
                    </td>
                </tr>

                {{-- Row 10: Expiry Date (Shows Never if customer is Free, grace time only if user is expired or has active grace) --}}
                <tr>
                    <td class="maxim-lbl"><b>EXPIRY DATE:</b>&nbsp;&nbsp;</td>
                    <td class="maxim-val" colspan="2">
                        @if($subscriber->is_free)
                            <b style="color: #28a745; font-size: 14px;">Never</b>
                        @else
                            @php
                                $isExpired = $subscriber->isExpired() || ($subscriber->expiry_date && $subscriber->expiry_date->isPast()) || $subscriber->status === 'expired';
                                $hasActiveGrace = $subscriber->hasActiveGracePeriod();
                                $graceDate = $subscriber->grace_until ?? ($subscriber->expiry_date ? $subscriber->expiry_date->copy()->addDays($subscriber->grace_period_days ?: 2) : null);
                            @endphp

                            <b style="color: {{ $isExpired ? '#dc3545' : '#28a745' }};">
                                {{ $subscriber->expiry_date?->format('d/M/y') ?? 'N/A' }}
                            </b>

                            @if ($isExpired || $hasActiveGrace)
                                @if ($subscriber->grace_until || $hasActiveGrace || ($subscriber->grace_period_days ?? 0) > 0)
                                    &nbsp;
                                    <font color="green">
                                        <a title="Grace Expiry Date" style="text-decoration: none; color: #28a745; font-weight: bold;">
                                            {{ $graceDate ? $graceDate->format('d/M/y 12:00') : '' }}
                                        </a>
                                    </font>
                                @endif

                                @if($this->getAction('grantGraceTime')?->isVisible())
                                    &nbsp;&nbsp;
                                    <a href="javascript:void(0)" wire:click="mountAction('grantGraceTime')" style="color: #007bff; font-weight: bold; text-decoration: none;">
                                        <b>Update grace time.</b>
                                    </a>
                                @endif
                            @endif
                        @endif
                    </td>
                </tr>

                {{-- Row 11: Bill Cycle --}}
                <tr>
                    <td class="maxim-lbl">BILL CYCLE:&nbsp;&nbsp;</td>
                    <td class="maxim-val" colspan="2">
                        @if(auth()->user()->hasAnyActionPermission('view_customer_billing_cycle', 'change_billing_cycle'))
                            Day of {{ $subscriber->billing_cycle_day ?? 1 }}
                        @endif
                        @if($this->getAction('changeBillingCycle')?->isVisible())
                            &nbsp;
                            <a href="javascript:void(0)" wire:click="mountAction('changeBillingCycle')" title="Change Billing Cycle">
                                <i class="fa fa-calendar-alt fa-2x" style="color: #007bff; vertical-align: middle;"></i>
                            </a>
                        @endif
                    </td>
                </tr>

                {{-- Row 12: Balance --}}
                <tr>
                    <td class="maxim-lbl"><b>Balance:</b>&nbsp;&nbsp;</td>
                    <td class="maxim-val" colspan="2">
                        <b>{{ number_format((float) $subscriber->balance, 2) }}</b>
                    </td>
                </tr>

                {{-- Row 13: Permanent Discount --}}
                <tr>
                    <td class="maxim-lbl"><b>Permanent Discount:</b>&nbsp;&nbsp;</td>
                    <td class="maxim-val" colspan="2">
                        <b>{{ number_format((float) ($subscriber->monthly_discount ?? 0), 1) }}</b>
                        @if($this->getAction('addDiscount')?->isVisible())
                            &nbsp;
                            <a href="javascript:void(0)" wire:click="mountAction('addDiscount')" title="Add Permanent Discount">
                                <i class="fas fa-percentage fa-2x" style="color: #007bff; vertical-align: middle;"></i>
                            </a>
                        @endif
                    </td>
                </tr>

                {{-- Row 14: IP Address --}}
                <tr>
                    <td class="maxim-lbl">IP Address:&nbsp;&nbsp;</td>
                    <td class="maxim-val" colspan="2">
                        {{ $subscriber->static_ip ?: '' }}
                        @if($this->getAction('editIpAddress')?->isVisible())
                            &nbsp;
                            <button type="button" class="maxim-btn-mini" wire:click="mountAction('editIpAddress')">Edit</button>
                        @endif
                    </td>
                </tr>

                {{-- SECTION 3: LOCATION --}}
                <tr class="maxim-header-row">
                    <td class="maxim-header-bar" colspan="3">
                        <b>LOCATION</b>
                    </td>
                </tr>

                <tr>
                    <td class="maxim-lbl"><b>Owner:</b>&nbsp;&nbsp;</td>
                    <td class="maxim-val" colspan="2">
                        @if($zone)
                            <b>{{ $zone->name }}</b>
                            <i class="fa fa-users" style="color: #28a745; margin-left: 5px;" title="Zone / SDT Operator"></i>
                            @if($zone->contact_name)
                                &nbsp;<span style="color: #555; font-size: 11px;">({{ $zone->contact_name }} &bull; SDT {{ $zone->sdt_id }})</span>
                            @endif
                        @elseif($pop?->owner)
                            <b>{{ $pop->owner->name }}</b>
                            <i class="fa fa-users" style="color: #28a745; margin-left: 5px;" title="Zone / SDT Operator"></i>
                            @if($pop->owner->contact_name)
                                &nbsp;<span style="color: #555; font-size: 11px;">({{ $pop->owner->contact_name }} &bull; SDT {{ $pop->owner->sdt_id }})</span>
                            @endif
                        @else
                            <b>Signal Icon</b>
                        @endif
                    </td>
                </tr>

                <tr>
                    <td class="maxim-lbl">POP/AREA:&nbsp;&nbsp;</td>
                    <td class="maxim-val" colspan="2">
                        @if($this->getAction('transferPop')?->isVisible())
                            <a href="javascript:void(0)" wire:click="mountAction('transferPop')" title="Edit Area/POP">
                                <i class="fa fa-map-marker-alt fa-2x" style="color: #007bff; vertical-align: middle;"></i>
                            </a>
                            &nbsp;&nbsp;
                        @endif
                        @if(auth()->user()->hasAnyActionPermission('view_customer_pop', 'edit_user_pop'))
                            <b>{{ $pop?->name ?? 'Main_POP' }}</b>
                        @endif
                        @if($subscriber->area?->name)
                            &nbsp;&bull;&nbsp;
                            <span>{{ $subscriber->area->name }}</span>
                        @endif
                    </td>
                </tr>

                <tr>
                    <td class="maxim-lbl"><b>VLAN/BOX</b> &amp; SW Port:&nbsp;&nbsp;</td>
                    <td class="maxim-val" colspan="2">
                        {{ $subscriber->box?->name ?? 'Box: N/A' }}
                        @if($this->getAction('editBox')?->isVisible())
                            &nbsp;&nbsp;
                            <button type="button" class="maxim-btn-mini" wire:click="mountAction('editBox')">Edit</button>
                        @endif
                    </td>
                </tr>

                <tr>
                    <td class="maxim-lbl">ADDRESS:&nbsp;&nbsp;</td>
                    <td class="maxim-val" colspan="2">
                        {{ $subscriber->address ?: 'Mortuzapur' }}
                        @if(auth()->user()?->hasActionPermission('edit_subscriber'))
                            &nbsp;&nbsp;
                            <a href="{{ App\Filament\Resources\SubscriberResource::getUrl('edit', ['record' => $subscriber]) }}" title="Edit Info">
                                <i class="fa fa-user-edit fa-2x" style="color: #007bff; vertical-align: middle;"></i>
                            </a>
                        @endif
                    </td>
                </tr>

                {{-- SECTION 4: OTHERS --}}
                <tr class="maxim-header-row">
                    <td class="maxim-header-bar" colspan="3">
                        <b>OTHERS</b>
                    </td>
                </tr>

                <tr>
                    <td class="maxim-lbl"><b>Online Session Details:</b>&nbsp;&nbsp;</td>
                    <td class="maxim-val" colspan="2">
                        <i class="fa fa-lightbulb" style="font-size: 18px; color: {{ $subscriber->is_online ? 'gold' : '#a0aec0' }};"></i>
                        &nbsp;
                        <b style="color: {{ $subscriber->is_online ? '#16a34a' : '#6b7280' }};">{{ $subscriber->is_online ? 'ONLINE' : 'OFFLINE' }}</b>
                        <br>
                        @if($subscriber->is_online && $subscriber->uptime)
                            <b>Uptime:</b> {{ $subscriber->uptime }}<br>
                        @endif
                        @if($subscriber->last_seen_online)
                            <b>Last Seen:</b> {{ $subscriber->last_seen_online->format('Y-m-d H:i:s') }}<br>
                        @endif
                        <b>MAC:</b> {{ $subscriber->mac_address ?: 'D8:32:14:4F:02:69' }}<br>
                        <b>IP:</b> {{ $subscriber->static_ip ?: 'Dynamic / Pool' }}<br>
                        <b>Router Gateway:</b> {{ $router?->name ?? 'SIGNAL-ICON-Access' }}<br>
                        <b>Status:</b> {{ $subscriber->is_locked ? 'LOCKED' : strtoupper($subscriber->status) }}
                    </td>
                </tr>

                <tr>
                    <td class="maxim-lbl"><b>ONU Details:</b>&nbsp;&nbsp;</td>
                    <td class="maxim-val" colspan="2">
                        @if($onu)
                            {{ $onu->olt?->name }} &bull; {{ $onu->pon_port }}:{{ $onu->onu_id }} &bull; {{ $onu->mac_or_sn }}
                            @if($onu->last_rx_power)
                                &bull; <b>{{ $onu->last_rx_power }} dBm</b>
                            @endif
                        @else
                            No Optical ONU Bound
                        @endif
                        @if($this->getAction('checkLaser')?->isVisible())
                            &nbsp;&nbsp;
                            <a href="javascript:void(0)" wire:click="mountAction('checkLaser')" title="Recheck ONU Optical Health">
                                <i class="fa fa-sync fa-lg" style="color: #007bff; vertical-align: middle;"></i>
                            </a>
                        @endif
                    </td>
                </tr>

                <tr>
                    <td class="maxim-lbl">Creation Date:&nbsp;&nbsp;</td>
                    <td class="maxim-val" colspan="2">
                        {{ $subscriber->created_at?->format('d/M/y') ?? '15/Nov/24' }}
                    </td>
                </tr>
            </tbody>
        </table>

        {{-- Authentic maXim POP Name footer bar --}}
        <div style="display: flex; align-items: center; justify-content: space-between; padding: 8px 6px; font-size: 13px; color: #333;" class="maxim-profile-footer dark:text-gray-300">
            <div>
                @if(auth()->user()->hasAnyActionPermission('view_customer_pop', 'edit_user_pop'))
                    <b>POP Name:</b>&nbsp;
                    <span style="font-weight: bold; color: #007bff;">{{ $pop?->name ?? 'Main_POP' }}</span>
                @endif
                @if($zone)
                    <span style="margin-left: 8px; color: #28a745; font-size: 12px;">
                        <b>[Owner:</b> {{ $zone->name }}@if($zone->contact_name) &bull; {{ $zone->contact_name }}@endif &bull; SDT {{ $zone->sdt_id }}<b>]</b>
                    </span>
                @endif
            </div>
            <div>
                @foreach (['customerHistory', 'customerLoginMessages'] as $historyAction)
                    @if ($this->getAction($historyAction)?->isVisible())
                        <button type="button" class="maxim-btn-mini" style="padding: 4px 12px; font-size: 12px;"
                            wire:click="mountAction('{{ $historyAction }}')">
                            {{ $this->getAction($historyAction)->getLabel() }}
                        </button>
                    @endif
                @endforeach
            </div>
        </div>
    </div>

    {{-- Relation Managers (Invoices & Payments Ledgers) --}}
    @if (count($relationManagers))
        <div class="maxim-profile-relations mt-8">
            <x-filament-panels::resources.relation-managers
                :active-manager="$this->activeRelationManager ?? array_key_first($relationManagers)"
                :managers="$relationManagers"
                :owner-record="$record"
                :page-class="static::class"
            />
        </div>
    @endif
</x-filament-panels::page>
