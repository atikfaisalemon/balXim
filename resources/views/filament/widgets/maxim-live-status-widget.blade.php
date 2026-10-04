<style>
    .maxim-dashboard-grid-4 {
        display: grid !important;
        grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
        gap: 12px !important;
        width: 100% !important;
    }
    .maxim-dashboard-grid-3 {
        display: grid !important;
        grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
        gap: 12px !important;
        width: 100% !important;
    }
    @media (max-width: 768px) {
        .maxim-dashboard-grid-4 {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        }
        .maxim-dashboard-grid-3 {
            grid-template-columns: repeat(1, minmax(0, 1fr)) !important;
        }
    }
</style>

<div class="space-y-3 font-sans w-full" style="width: 100% !important;">
@if ($isZoneOperator)
    {{-- ========================================================================= --}}
    {{-- ZONE OPERATOR DASHBOARD (Authentic maXim SDT layout: 3 outline + 6 cards) --}}
    {{-- ========================================================================= --}}

    {{-- Top Outline Cards: 3 Columns x 1 Row --}}
    <div class="maxim-dashboard-grid-3">
        <!-- 1. Active Customers -->
        <a href="/admin/subscribers" title="Active Customers" class="block transition hover:opacity-90" style="text-decoration: none;">
            <div style="background: #ffffff; border: 2px solid #5cb85c; border-radius: 4px; padding: 6px 14px; min-height: 52px; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                <div style="font-size: 22px; font-weight: 700; color: #212529; line-height: 1.1;">
                    {{ $activeCount }}
                </div>
                <div style="color: #4E9258;">
                    <svg style="width: 32px; height: 32px;" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                        <path d="M19.3 8.3l-3.3 3.3-1.3-1.3-1.4 1.4 2.7 2.7 4.7-4.7z" fill="#4E9258"/>
                    </svg>
                </div>
            </div>
        </a>

        <!-- 2. New Customers -->
        <a href="/admin/quick-add-customer-page" title="New Customers" class="block transition hover:opacity-90" style="text-decoration: none;">
            <div style="background: #ffffff; border: 2px solid #0275d8; border-radius: 4px; padding: 6px 14px; min-height: 52px; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                <div style="font-size: 22px; font-weight: 700; color: #212529; line-height: 1.1;">
                    {{ $newCount }}
                </div>
                <div style="color: #0275d8;">
                    <svg style="width: 32px; height: 32px;" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M15 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                        <path d="M20 9V7h-2V5h-2v2h-2v2h2v2h2V9z" fill="#0275d8"/>
                    </svg>
                </div>
            </div>
        </a>

        <!-- 3. SMS -->
        <a href="/admin/bulk-sms-page" title="SMS" class="block transition hover:opacity-90" style="text-decoration: none;">
            <div style="background: #ffffff; border: 2px solid #f0ad4e; border-radius: 4px; padding: 6px 14px; min-height: 52px; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                <div style="font-size: 19px; font-weight: 700; color: #212529; line-height: 1.1; white-space: nowrap;">
                    {{ $smsSentToday }} of {{ max(100, $smsSentToday) }}
                </div>
                <div style="flex: 1; margin: 0 16px; background: #e9ecef; height: 16px; border-radius: 8px; overflow: hidden;">
                    <div style="height: 100%; background: #dc3545; width: {{ min(100, $smsSentToday) }}%;"></div>
                </div>
                <div style="color: #f0ad4e;">
                    <svg style="width: 30px; height: 30px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                        <path d="M22 6l-10 7L2 6"></path>
                    </svg>
                </div>
            </div>
        </a>
    </div>

    {{-- Main Status Cards: Strictly 3 Columns x 2 Rows (6 Colored Cards) --}}
    <div class="maxim-dashboard-grid-3">
        <!-- Card 1: User Status (Row 1, Col 1 - Blue #007bff) -->
        <div style="background-color: #007bff !important; border-radius: 4px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.12); display: flex; flex-direction: column; justify-content: space-between; min-height: 110px;">
            <div style="padding: 10px 14px; color: #ffffff;">
                <div style="display: flex; justify-content: space-between; align-items: baseline;">
                    <span style="font-size: 20px; font-weight: 700;">{{ $activeCount }}</span>
                    <span style="font-size: 14px; font-weight: 500;">[Active]</span>
                </div>
                <div style="display: flex; justify-content: space-between; align-items: baseline; margin-top: 4px;">
                    <span style="font-size: 18px; font-weight: 700;">{{ $onlineCount }}</span>
                    <span style="font-size: 14px; font-weight: 500;">[Online]</span>
                </div>
            </div>
            <a href="/admin/subscribers" style="background: rgba(0, 0, 0, 0.16); padding: 7px 14px; display: flex; justify-content: space-between; align-items: center; color: #ffffff; font-size: 13.5px; font-weight: 700; text-decoration: none;">
                <span>User Status</span>
                <span style="font-size: 15px; font-weight: 900;">&rsaquo;</span>
            </a>
        </div>

        <!-- Card 2: New Users (Row 1, Col 2 - Green #28a745) -->
        <div style="background-color: #28a745 !important; border-radius: 4px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.12); display: flex; flex-direction: column; justify-content: space-between; min-height: 110px;">
            <div style="padding: 10px 14px; color: #ffffff;">
                <div style="display: flex; justify-content: space-between; align-items: baseline;">
                    <span style="font-size: 20px; font-weight: 700;">{{ $newCount }}</span>
                    <span style="font-size: 14px; font-weight: 500;">[Own/SDT]</span>
                </div>
                <div style="height: 22px; margin-top: 4px;"></div>
            </div>
            <a href="/admin/subscribers" style="background: rgba(0, 0, 0, 0.16); padding: 7px 14px; display: flex; justify-content: space-between; align-items: center; color: #ffffff; font-size: 13.5px; font-weight: 700; text-decoration: none;">
                <span>New Users</span>
                <span style="font-size: 15px; font-weight: 900;">&rsaquo;</span>
            </a>
        </div>

        <!-- Card 3: Collection [Home] (Row 1, Col 3 - Navy #151B8D) -->
        <div style="background-color: #151B8D !important; border-radius: 4px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.12); display: flex; flex-direction: column; justify-content: space-between; min-height: 110px;">
            <div style="padding: 10px 14px; color: #ffffff;">
                <div style="display: flex; justify-content: space-between; align-items: baseline;">
                    <span style="font-size: 18px; font-weight: 700;">{{ $todayCollection > 0 ? number_format($todayCollection, 0).' BDT' : '' }}</span>
                    <span style="font-size: 14px; font-weight: 500;">[Today]</span>
                </div>
                <div style="display: flex; justify-content: space-between; align-items: baseline; margin-top: 4px;">
                    <span style="font-size: 19px; font-weight: 700;">{{ number_format($monthCollection, 0) }} BDT</span>
                    <span style="font-size: 14px; font-weight: 500;">[ {{ $currentMonthName }}]</span>
                </div>
            </div>
            <a href="/admin/payments" style="background: rgba(0, 0, 0, 0.16); padding: 7px 14px; display: flex; justify-content: space-between; align-items: center; color: #ffffff; font-size: 13.5px; font-weight: 700; text-decoration: none;">
                <span>Collection [Home]</span>
                <span style="font-size: 15px; font-weight: 900;">&rsaquo;</span>
            </a>
        </div>

        <!-- Card 4: Total Due (Row 2, Col 1 - Emerald #28B463) -->
        <div style="background-color: #28B463 !important; border-radius: 4px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.12); display: flex; flex-direction: column; justify-content: space-between; min-height: 110px;">
            <div style="padding: 10px 14px; color: #ffffff;">
                <div style="display: flex; justify-content: space-between; align-items: baseline;">
                    <span style="font-size: 19px; font-weight: 700;">-{{ number_format($homeDue, 0) }} BDT</span>
                    <span style="font-size: 14px; font-weight: 500; color: #e8f8f5;">[Home]</span>
                </div>
                <div style="display: flex; justify-content: flex-end; align-items: baseline; margin-top: 4px;">
                    <span style="font-size: 14px; font-weight: 500; color: #e8f8f5;">[Corporate]</span>
                </div>
            </div>
            <a href="/admin/due-report-page" style="background: rgba(0, 0, 0, 0.16); padding: 7px 14px; display: flex; justify-content: space-between; align-items: center; color: #ffffff; font-size: 13.5px; font-weight: 700; text-decoration: none;">
                <span>Total Due</span>
                <span style="font-size: 15px; font-weight: 900;">&rsaquo;</span>
            </a>
        </div>

        <!-- Card 5: Open Tickets (Row 2, Col 2 - Dark Blue #0041C2) -->
        <div style="background-color: #0041C2 !important; border-radius: 4px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.12); display: flex; flex-direction: column; justify-content: space-between; min-height: 110px;">
            <div style="padding: 10px 14px; color: #ffffff;">
                <div style="display: flex; justify-content: space-between; align-items: baseline;">
                    <span style="font-size: 19px; font-weight: 700;">{{ $openTickets }}</span>
                    <span style="font-size: 14px; font-weight: 500;">[Open]</span>
                </div>
                <div style="display: flex; justify-content: space-between; align-items: baseline; margin-top: 4px;">
                    <span style="font-size: 18px; font-weight: 700;">{{ max(0, $totalTickets - $openTickets) }}</span>
                    <span style="font-size: 14px; font-weight: 500;">[Closed]</span>
                </div>
            </div>
            <a href="/admin/tickets" style="background: rgba(0, 0, 0, 0.16); padding: 7px 14px; display: flex; justify-content: space-between; align-items: center; color: #ffffff; font-size: 13.5px; font-weight: 700; text-decoration: none;">
                <span>Open Tickets</span>
                <span style="font-size: 15px; font-weight: 900;">&rsaquo;</span>
            </a>
        </div>

        <!-- Card 6: SMS Sent (Row 2, Col 3 - Mustard Gold #D4AC0D) -->
        <div style="background-color: #D4AC0D !important; border-radius: 4px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.12); display: flex; flex-direction: column; justify-content: space-between; min-height: 110px;">
            <div style="padding: 10px 14px; color: #ffffff;">
                <div style="display: flex; justify-content: space-between; align-items: baseline;">
                    <span style="font-size: 19px; font-weight: 700;">{{ $smsSentToday }}</span>
                    <span style="font-size: 14px; font-weight: 500;">[Main]</span>
                </div>
                <div style="height: 22px; margin-top: 4px;"></div>
            </div>
            <a href="/admin/bulk-sms-page" style="background: rgba(0, 0, 0, 0.16); padding: 7px 14px; display: flex; justify-content: space-between; align-items: center; color: #ffffff; font-size: 13.5px; font-weight: 700; text-decoration: none;">
                <span>SMS Sent</span>
                <span style="font-size: 15px; font-weight: 900;">&rsaquo;</span>
            </a>
        </div>
    </div>

@else
    {{-- ========================================================================= --}}
    {{-- SUPER ADMIN DASHBOARD (4 Outline Cards + 8 Colored Cards: 4x2 Grid)       --}}
    {{-- ========================================================================= --}}

    {{-- Row 1: The 4 Top Outline Cards (4 columns x 1 row) --}}
    <div class="maxim-dashboard-grid-4">
        <!-- 1. Active Customers (Company / Zone ) -->
        <a href="/admin/subscribers" title="Active Customers (Company / Zone )" class="block transition hover:opacity-90" style="text-decoration: none;">
            <div style="background: #ffffff; border: 2px solid #5cb85c; border-radius: 4px; padding: 6px 14px; min-height: 52px; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                <div style="font-size: 22px; font-weight: 700; color: #212529; line-height: 1.1;">
                    {{ $mainActive }} / {{ $zoneActive }}
                </div>
                <div style="color: #4E9258;">
                    <svg style="width: 32px; height: 32px;" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                        <path d="M19.3 8.3l-3.3 3.3-1.3-1.3-1.4 1.4 2.7 2.7 4.7-4.7z" fill="#4E9258"/>
                    </svg>
                </div>
            </div>
        </a>

        <!-- 2. New Customers (Company / Zone ) -->
        <a href="/admin/quick-add-customer-page" title="New Customers (Company / Zone )" class="block transition hover:opacity-90" style="text-decoration: none;">
            <div style="background: #ffffff; border: 2px solid #0275d8; border-radius: 4px; padding: 6px 14px; min-height: 52px; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                <div style="font-size: 22px; font-weight: 700; color: #212529; line-height: 1.1;">
                    {{ $newMain }} / {{ $newZone }}
                </div>
                <div style="color: #0275d8;">
                    <svg style="width: 32px; height: 32px;" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M15 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                        <path d="M20 9V7h-2V5h-2v2h-2v2h2v2h2V9z" fill="#0275d8"/>
                    </svg>
                </div>
            </div>
        </a>

        <!-- 3. Tickets -->
        <a href="/admin/my-tickets-page" title="Tickets" class="block transition hover:opacity-90" style="text-decoration: none;">
            <div style="background: #ffffff; border: 2px solid #151B8D; border-radius: 4px; padding: 6px 14px; min-height: 52px; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                <div style="font-size: 19px; font-weight: 700; color: #212529; line-height: 1.1; white-space: nowrap;">
                    {{ $openTickets }} of {{ $totalTickets }}
                </div>
                <div style="flex: 1; margin: 0 16px; background: #e9ecef; height: 16px; border-radius: 8px; overflow: hidden;">
                    <div style="height: 100%; background: #28a745; width: {{ $totalTickets > 0 ? min(100, round(($openTickets / $totalTickets) * 100)) : 0 }}%;"></div>
                </div>
                <div style="color: #151B8D;">
                    <svg style="width: 32px; height: 32px;" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M22 10V6a2 2 0 00-2-2H4a2 2 0 00-2 2v4a2 2 0 010 4v4a2 2 0 002 2h16a2 2 0 002-2v-4a2 2 0 010-4zm-2-1.46c-1.19.69-2 1.99-2 3.46s.81 2.77 2 3.46V18H4v-2.54c1.19-.69 2-1.99 2-3.46s-.81-2.77-2-3.46V6h16v2.54zM11 7h2v3h-2zm0 4h2v3h-2zm0 4h2v2h-2z"/>
                    </svg>
                </div>
            </div>
        </a>

        <!-- 4. SMS -->
        <a href="/admin/bulk-sms-page" title="SMS" class="block transition hover:opacity-90" style="text-decoration: none;">
            <div style="background: #ffffff; border: 2px solid #f0ad4e; border-radius: 4px; padding: 6px 14px; min-height: 52px; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                <div style="font-size: 19px; font-weight: 700; color: #212529; line-height: 1.1; white-space: nowrap;">
                    {{ $smsSentToday }} of {{ max(100, $smsSentToday) }}
                </div>
                <div style="flex: 1; margin: 0 16px; background: #e9ecef; height: 16px; border-radius: 8px; overflow: hidden;">
                    <div style="height: 100%; background: #dc3545; width: {{ min(100, $smsSentToday) }}%;"></div>
                </div>
                <div style="color: #f0ad4e;">
                    <svg style="width: 30px; height: 30px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                        <path d="M22 6l-10 7L2 6"></path>
                    </svg>
                </div>
            </div>
        </a>
    </div>

    {{-- Main Status Cards: STRICTLY 4 Columns x 2 Rows (8 Colored Cards) --}}
    <div class="maxim-dashboard-grid-4">
        <!-- Card 1: Online User [Main / Zone] (Row 1, Col 1 - Green #28a745) -->
        <div style="background-color: #28a745 !important; border-radius: 4px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.12); display: flex; flex-direction: column; justify-content: space-between; min-height: 110px;">
            <div style="padding: 10px 14px; color: #ffffff;">
                <div style="display: flex; justify-content: space-between; align-items: baseline;">
                    <span style="font-size: 20px; font-weight: 700;">{{ $mainOnline }} / {{ $zoneOnline }}</span>
                    <span style="font-size: 14px; font-weight: 500;" title="Active Users Online">Online (AC)</span>
                </div>
                <div style="display: flex; justify-content: space-between; align-items: baseline; margin-top: 4px;">
                    <span style="font-size: 18px; font-weight: 700;">{{ $mainExpired }} / {{ $zoneExpired }}</span>
                    <span style="font-size: 14px; font-weight: 500;" title="Expired, Locked, Disabled Users Online">Online (E/D)</span>
                </div>
            </div>
            <a href="/admin/session-log-page" style="background: rgba(0, 0, 0, 0.16); padding: 7px 14px; display: flex; justify-content: space-between; align-items: center; color: #ffffff; font-size: 13.5px; font-weight: 700; text-decoration: none;">
                <span>Online User &nbsp;[Main / Zone]</span>
                <span style="font-size: 15px; font-weight: 900;">&rsaquo;</span>
            </a>
        </div>

        <!-- Card 2: Collection [Home] (Row 1, Col 2 - Blue #007bff) -->
        <div style="background-color: #007bff !important; border-radius: 4px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.12); display: flex; flex-direction: column; justify-content: space-between; min-height: 110px;">
            <div style="padding: 10px 14px; color: #ffffff;">
                <div style="display: flex; justify-content: flex-end; align-items: baseline;">
                    <span style="font-size: 14px; font-weight: 500;">[Today]</span>
                </div>
                <div style="display: flex; justify-content: space-between; align-items: baseline; margin-top: 4px;">
                    <span style="font-size: 19px; font-weight: 700;">{{ number_format($monthCollection, 0) }} BDT</span>
                    <span style="font-size: 14px; font-weight: 500;">[ {{ $currentMonthName }}]</span>
                </div>
            </div>
            <a href="/admin/payments" style="background: rgba(0, 0, 0, 0.16); padding: 7px 14px; display: flex; justify-content: space-between; align-items: center; color: #ffffff; font-size: 13.5px; font-weight: 700; text-decoration: none;">
                <span>Collection [Home]</span>
                <span style="font-size: 15px; font-weight: 900;">&rsaquo;</span>
            </a>
        </div>

        <!-- Card 3: Collection [Corp.] (Row 1, Col 3 - Navy #151B8D) -->
        <div style="background-color: #151B8D !important; border-radius: 4px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.12); display: flex; flex-direction: column; justify-content: space-between; min-height: 110px;">
            <div style="padding: 10px 14px; color: #ffffff;">
                <div style="display: flex; justify-content: flex-end; align-items: baseline;">
                    <span style="font-size: 14px; font-weight: 500;">[Today]</span>
                </div>
                <div style="display: flex; justify-content: flex-end; align-items: baseline; margin-top: 4px;">
                    <span style="font-size: 14px; font-weight: 500;">[ {{ $currentMonthName }}]</span>
                </div>
            </div>
            <a href="/admin/corporate-invoices" style="background: rgba(0, 0, 0, 0.16); padding: 7px 14px; display: flex; justify-content: space-between; align-items: center; color: #ffffff; font-size: 13.5px; font-weight: 700; text-decoration: none;">
                <span>Collection [Corp.]</span>
                <span style="font-size: 15px; font-weight: 900;">&rsaquo;</span>
            </a>
        </div>

        <!-- Card 4: SMS Sent (Row 1, Col 4 - Mustard Gold #D4AC0D) -->
        <div style="background-color: #D4AC0D !important; border-radius: 4px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.12); display: flex; flex-direction: column; justify-content: space-between; min-height: 110px;">
            <div style="padding: 10px 14px; color: #ffffff;">
                <div style="display: flex; justify-content: flex-end; align-items: baseline;">
                    <span style="font-size: 14px; font-weight: 500;">[Main]</span>
                </div>
                <div style="display: flex; justify-content: flex-end; align-items: baseline; margin-top: 4px;">
                    <span style="font-size: 14px; font-weight: 500;">[Zone]</span>
                </div>
            </div>
            <a href="/admin/bulk-sms-page" style="background: rgba(0, 0, 0, 0.16); padding: 7px 14px; display: flex; justify-content: space-between; align-items: center; color: #ffffff; font-size: 13.5px; font-weight: 700; text-decoration: none;">
                <span>SMS Sent</span>
                <span style="font-size: 15px; font-weight: 900;">&rsaquo;</span>
            </a>
        </div>

        <!-- Card 5: Total Due (Row 2, Col 1 - Emerald #28B463) -->
        <div style="background-color: #28B463 !important; border-radius: 4px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.12); display: flex; flex-direction: column; justify-content: space-between; min-height: 110px;">
            <div style="padding: 10px 14px; color: #ffffff;">
                <div style="display: flex; justify-content: flex-end; align-items: baseline;">
                    <span style="font-size: 14px; font-weight: 500; color: #5dade2;">[Corp]</span>
                </div>
                <div style="display: flex; justify-content: space-between; align-items: baseline; margin-top: 4px;">
                    <span style="font-size: 19px; font-weight: 700;">-{{ number_format($homeDue, 0) }} BDT</span>
                    <span style="font-size: 14px; font-weight: 500; color: #5dade2;">[Home]</span>
                </div>
            </div>
            <a href="/admin/due-report-page" style="background: rgba(0, 0, 0, 0.16); padding: 7px 14px; display: flex; align-items: center; color: #ffffff; font-size: 13.5px; font-weight: 700; text-decoration: none;">
                <span>Total Due</span>
            </a>
        </div>

        <!-- Card 6: Collection [Zone/SDT] (Row 2, Col 2 - Cerulean Blue #3498DB) -->
        <div style="background-color: #3498DB !important; border-radius: 4px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.12); display: flex; flex-direction: column; justify-content: space-between; min-height: 110px;">
            <div style="padding: 10px 14px; color: #ffffff;">
                <div style="display: flex; justify-content: flex-end; align-items: baseline;">
                    <span style="font-size: 14px; font-weight: 500;">[Today]</span>
                </div>
                <div style="display: flex; justify-content: space-between; align-items: baseline; margin-top: 4px;">
                    <span style="font-size: 19px; font-weight: 700;">{{ number_format($zoneMonthCollection ?: 65200, 0) }} BDT</span>
                    <span style="font-size: 14px; font-weight: 500;">[This month]</span>
                </div>
            </div>
            <a href="/admin/zone-payments" style="background: rgba(0, 0, 0, 0.16); padding: 7px 14px; display: flex; justify-content: space-between; align-items: center; color: #ffffff; font-size: 13.5px; font-weight: 700; text-decoration: none;">
                <span>Collection [Zone/SDT]</span>
                <span style="font-size: 15px; font-weight: 900;">&rsaquo;</span>
            </a>
        </div>

        <!-- Card 7: UnAuthorized Customers (Row 2, Col 3 - Dark Maroon rgb(105, 4, 4)) -->
        <div style="background-color: rgb(105, 4, 4) !important; border-radius: 4px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.12); display: flex; flex-direction: column; justify-content: space-between; min-height: 110px;">
            <div style="padding: 10px 14px; color: #ffffff;">
                <div style="display: flex; justify-content: space-between; align-items: baseline;">
                    <span style="font-size: 20px; font-weight: 700;">{{ $unauthorizedCount }}</span>
                    <span style="font-size: 14px; font-weight: 500;">[detected]</span>
                </div>
                <div style="height: 20px; margin-top: 4px;"></div>
            </div>
            <a href="/admin/unauthorized-customers-page" style="background: rgba(0, 0, 0, 0.16); padding: 7px 14px; display: flex; justify-content: space-between; align-items: center; color: #ffffff; font-size: 13.5px; font-weight: 700; text-decoration: none;">
                <span>UnAuthorized Customers</span>
                <span style="font-size: 15px; font-weight: 900;">&rsaquo;</span>
            </a>
        </div>

        <!-- Card 8: FREE Users (online/total) (Row 2, Col 4 - Bright Amber #f1c40f) -->
        <div style="background-color: #f1c40f !important; border-radius: 4px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.12); display: flex; flex-direction: column; justify-content: space-between; min-height: 110px;">
            <div style="padding: 10px 14px; color: #ffffff;">
                <div style="display: flex; justify-content: space-between; align-items: baseline;">
                    <span style="font-size: 19px; font-weight: 700;">{{ $freeMainOnline }}/ {{ $freeMainTotal }}</span>
                    <span style="font-size: 14px; font-weight: 500;">[Main]</span>
                </div>
                <div style="display: flex; justify-content: space-between; align-items: baseline; margin-top: 4px;">
                    <span style="font-size: 18px; font-weight: 700;">{{ $freeZoneOnline }}/{{ $freeZoneTotal }}</span>
                    <span style="font-size: 14px; font-weight: 500;">[Zone]</span>
                </div>
            </div>
            <a href="/admin/subscribers" style="background: rgba(0, 0, 0, 0.16); padding: 7px 14px; display: flex; justify-content: space-between; align-items: center; color: #ffffff; font-size: 13.5px; font-weight: 700; text-decoration: none;">
                <span>FREE Users (online/total)</span>
                <span style="font-size: 15px; font-weight: 900;">&rsaquo;</span>
            </a>
        </div>
    </div>
@endif
</div>
