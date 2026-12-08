<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Self-Care Portal - Signal Broadband</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        main h2, main h3 { font-family: 'Iowan Old Style', Georgia, serif; }

        @media screen and (max-width: 639px) {
            header .portal-header {
                min-height: 4rem;
                height: auto;
                gap: 0.75rem;
                padding-block: 0.5rem;
            }

            .portal-header > div {
                min-width: 0;
            }

            .portal-header > div > div:first-child {
                flex-shrink: 0;
                width: 2rem;
                height: 2rem;
            }

            .portal-header h1 {
                font-size: 1rem;
            }

            .portal-header > a {
                display: flex;
                align-items: center;
                flex-shrink: 0;
                min-height: 2.75rem;
            }

            main .portal-search {
                padding: 1.5rem 1rem;
            }

            .portal-search input {
                width: 100%;
                min-width: 0;
                font-size: 1rem;
            }

            .portal-account-heading {
                flex-wrap: wrap;
                gap: 0.75rem;
                overflow-wrap: anywhere;
            }
        }
    </style>
</head>
<body class="bg-slate-50 min-h-screen text-slate-800">

    <!-- Top Navigation -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-50">
        <div class="portal-header max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 min-h-16 py-2 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-xl bg-blue-600 flex items-center justify-center text-white font-black text-xl shadow-md shadow-blue-500/20">
                    ⚡
                </div>
                <div>
                    <h1 class="text-lg font-bold text-slate-900 leading-tight">SIGNAL BROADBAND</h1>
                    <p class="text-sm text-slate-500 font-medium">Customer Self-Care & Fiber Diagnostic</p>
                </div>
            </div>
            <a href="/admin" class="text-xs font-semibold text-blue-600 hover:text-blue-700 bg-blue-50 px-3 py-1.5 rounded-lg border border-blue-100 transition">
                Operator Login &rarr;
            </a>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <!-- Search Section -->
        <div class="portal-search bg-gradient-to-br from-blue-600 to-indigo-700 rounded-3xl p-8 sm:p-12 text-white shadow-xl shadow-blue-500/10 mb-10">
            <div class="max-w-2xl mx-auto text-center">
                <span class="inline-block bg-blue-500/30 text-blue-100 text-xs font-semibold px-3 py-1 rounded-full uppercase tracking-wider mb-3">
                    Check Bill, Expiry & Signal
                </span>
                <h2 class="text-3xl sm:text-5xl font-bold leading-tight tracking-tight mb-4">
                    Check Your Broadband Connection Status
                </h2>
                <p class="text-blue-100 text-base sm:text-lg leading-relaxed mb-8">
                    Enter your PPPoE User ID (e.g. <span class="underline font-semibold">hasan_10m</span>) or registered phone number below:
                </p>

                <form action="/portal" method="POST" class="flex flex-col sm:flex-row gap-3 max-w-lg mx-auto">
                    @csrf
                    <input 
                        type="text" 
                        name="query" 
                        value="{{ $search ?? '' }}" 
                        placeholder="Enter Username or Phone Number..." 
                        class="flex-1 px-4 py-3.5 rounded-xl text-slate-900 bg-white placeholder-slate-400 focus:outline-none focus:ring-4 focus:ring-blue-400/50 shadow-inner font-medium text-base"
                        required
                    >
                    <button 
                        type="submit" 
                        class="px-6 py-3.5 bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-xl text-base transition shadow-lg shadow-black/20 flex items-center justify-center space-x-2"
                    >
                        <span>Check Status</span>
                        <span>&rarr;</span>
                    </button>
                </form>
            </div>
        </div>

        @if(isset($search))
            @if($subscriber)
                <!-- Subscriber Dashboard -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
                    
                    <!-- Account & Validity Card -->
                    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm md:col-span-2">
                        <div class="portal-account-heading flex items-start justify-between mb-6">
                            <div>
                                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Account Profile</span>
                                <h3 class="text-2xl font-bold text-slate-900 mt-1">{{ $subscriber->name }}</h3>
                                <p class="text-sm text-slate-500">User ID: <span class="font-mono font-semibold text-slate-700">{{ $subscriber->pppoe_username }}</span> &bull; {{ $subscriber->phone }}</p>
                            </div>
                            <div>
                                @if($subscriber->status === 'active')
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 mr-1.5 animate-pulse"></span>
                                        ACTIVE & CONNECTED
                                    </span>
                                @elseif($subscriber->status === 'expired')
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800">
                                        BILL OVERDUE / EXPIRED
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800">
                                        DISABLED
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4 border-t border-slate-100">
                            <div class="bg-slate-50 rounded-xl p-4">
                                <span class="text-sm text-slate-500 font-medium">Subscribed Plan</span>
                                <div class="text-lg font-extrabold text-slate-900 mt-0.5">{{ $subscriber->package->name }}</div>
                                <div class="text-xs text-blue-600 font-semibold mt-1">
                                    {{ $subscriber->package->download_speed }} Download / {{ $subscriber->package->upload_speed }} Upload
                                </div>
                            </div>

                            <div class="bg-slate-50 rounded-xl p-4">
                                <span class="text-sm text-slate-500 font-medium">Validity / Expiry Date</span>
                                <div class="text-lg font-extrabold text-slate-900 mt-0.5">
                                    {{ $subscriber->expiry_date ? $subscriber->expiry_date->format('d M Y') : 'N/A' }}
                                </div>
                                <div class="text-xs font-semibold mt-1 {{ $subscriber->isExpired() ? 'text-rose-600' : 'text-emerald-600' }}">
                                    {{ $subscriber->expiry_date ? $subscriber->expiry_date->diffForHumans() : '' }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Fiber Laser Optical Health Card -->
                    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm flex flex-col justify-between">
                        <div>
                            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Fiber Signal (Laser)</span>
                            <h4 class="text-sm font-bold text-slate-900 mt-1">Optical Transceiver (ONU)</h4>
                            
                            @if($subscriber->onu)
                                <div class="my-5 text-center">
                                    <div class="text-3xl font-black {{ $subscriber->onu->getLaserHealth() === 'good' ? 'text-emerald-600' : ($subscriber->onu->getLaserHealth() === 'warning' ? 'text-amber-600' : 'text-rose-600') }}">
                                        {{ $subscriber->onu->last_rx_power ? $subscriber->onu->last_rx_power . ' dBm' : 'N/A' }}
                                    </div>
                                    <span class="inline-block mt-2 px-3 py-1 rounded-full text-xs font-bold {{ $subscriber->onu->getLaserHealth() === 'good' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($subscriber->onu->getLaserHealth() === 'warning' ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-rose-50 text-rose-700 border border-rose-200') }}">
                                        {{ $subscriber->onu->getLaserHealth() === 'good' ? 'Optimal Signal' : ($subscriber->onu->getLaserHealth() === 'warning' ? 'High Attenuation' : 'Critical Light Loss') }}
                                    </span>
                                </div>

                                <div class="text-xs text-slate-500 space-y-1">
                                    <div class="flex justify-between">
                                        <span>PON Port:</span>
                                        <span class="font-mono font-semibold text-slate-700">{{ $subscriber->onu->pon_port }}:{{ $subscriber->onu->onu_id }}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span>TX Power:</span>
                                        <span class="font-semibold text-slate-700">{{ $subscriber->onu->last_tx_power ?? '0.00' }} dBm</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span>Last Verified:</span>
                                        <span class="text-slate-600">{{ $subscriber->onu->last_checked_at ? $subscriber->onu->last_checked_at->diffForHumans() : 'Recently' }}</span>
                                    </div>
                                </div>
                            @else
                                <div class="py-8 text-center text-slate-400 text-sm font-medium">
                                    No ONU mapped to this customer account.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Recent Invoices Table -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden mb-10">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                        <h3 class="text-xl font-bold text-slate-900">Billing & Payment Invoices</h3>
                        <span class="text-sm text-slate-500 font-medium">Showing recent invoices</span>
                    </div>

                    @if($invoices->isNotEmpty())
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm text-slate-600">
                                <thead class="bg-slate-50 text-xs uppercase font-semibold text-slate-500 border-b border-slate-100">
                                    <tr>
                                        <th class="px-6 py-3">Invoice #</th>
                                        <th class="px-6 py-3">Due Date</th>
                                        <th class="px-6 py-3">Plan Rate</th>
                                        <th class="px-6 py-3">Status</th>
                                        <th class="px-6 py-3 text-right">Receipt</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($invoices as $inv)
                                        <tr class="hover:bg-slate-50/80 transition">
                                            <td class="px-6 py-4 font-mono font-semibold text-slate-900">{{ $inv->invoice_number }}</td>
                                            <td class="px-6 py-4">{{ $inv->due_date->format('d M Y') }}</td>
                                            <td class="px-6 py-4 font-bold text-slate-900">৳{{ number_format($inv->amount, 2) }}</td>
                                            <td class="px-6 py-4">
                                                @if($inv->isPaid())
                                                    <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-emerald-100 text-emerald-800">PAID</span>
                                                @else
                                                    <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-rose-100 text-rose-800">UNPAID</span>
                                                @endif
                                            </td>
                                            <td class="px-6 py-4 text-right">
                                                <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('invoices.print', now()->addMinutes(15), ['invoice' => $inv]) }}" target="_blank" class="text-xs font-semibold text-blue-600 hover:text-blue-800 underline">
                                                    View Receipt &rarr;
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="p-8 text-center text-slate-400 text-sm">
                            No billing invoices found.
                        </div>
                    @endif
                </div>

            @else
                <!-- Not Found Alert -->
                <div class="bg-rose-50 border border-rose-200 rounded-2xl p-6 text-center max-w-lg mx-auto">
                    <div class="text-rose-600 font-bold text-base mb-1">No Account Found</div>
                    <p class="text-sm text-rose-700">We could not find any subscriber matching "<span class="font-semibold">{{ $search }}</span>". Please double-check your username or contact support.</p>
                </div>
            @endif
        @endif
    </main>

    <!-- Footer -->
    <footer class="border-t border-slate-200 bg-white py-6 text-center text-xs text-slate-400">
        &copy; {{ date('Y') }} Signal Broadband. All rights reserved. 24/7 Helpline: +880 1700-000000
    </footer>

</body>
</html>
