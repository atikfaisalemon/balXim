@php
    $user = auth()->user();
    $zone = null;
    $zoneBalance = 0;
    $zoneSdtId = '';
    $zoneName = '';

    if ($user && !$user->isMainPop()) {
        $zone = \App\Models\Zone::where('login_username', $user->username)
            ->orWhere('pop_id', $user->pop_id)
            ->first();
        if ($zone) {
            $zoneBalance = number_format((float) $zone->balance, 2);
            $zoneSdtId = $zone->sdt_id ?? '';
            $zoneName = $zone->name ?? $user->pop?->name ?? 'Zone';
        }
    }
@endphp

@if ($zone)
    <div style="background: linear-gradient(90deg, #943126 0%, #b03a2e 100%); color: #ffffff; padding: 10px 20px; font-size: 14px; font-weight: 600; display: flex; align-items: center; justify-content: space-between; border-radius: 8px; margin-bottom: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); border: 1px solid #7b241c;">
        <div style="display: flex; align-items: center; gap: 14px;">
            <span style="background-color: rgba(255,255,255,0.2); padding: 5px 12px; border-radius: 6px; font-size: 15px; font-weight: 700; letter-spacing: 0.3px;">
                ( {{ $zoneSdtId }} )
            </span>
            <span style="font-size: 15px;">
                {{ $zoneName }}
            </span>
            <span style="background-color: rgba(255,255,255,0.15); padding: 5px 12px; border-radius: 6px; font-size: 13px; font-weight: 600;">
                Balance: ৳{{ $zoneBalance }}
            </span>
        </div>
    </div>
@endif
