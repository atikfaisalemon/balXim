@if (session()->has('impersonated_from_staff_id'))
    <div class="flex items-center justify-between gap-3 rounded-lg border border-amber-400 bg-amber-50 px-4 py-2 text-sm text-amber-900">
        <span>Logged in as <strong>{{ auth()->user()?->name }}</strong></span>
        <form method="POST" action="{{ route('user.leave-preview') }}">
            @csrf
            <button type="submit" class="font-semibold underline">Return to User List</button>
        </form>
    </div>
@endif

@if (session()->has('impersonated_from_admin_id'))
    <div style="background: linear-gradient(90deg, #b45309 0%, #d97706 100%); color: #ffffff; padding: 10px 20px; font-size: 13px; font-weight: 600; display: flex; align-items: center; justify-content: space-between; border-radius: 8px; margin-bottom: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); border: 1px solid #f59e0b;">
        <div style="display: flex; align-items: center; gap: 12px;">
            <span style="background-color: rgba(255,255,255,0.2); padding: 4px 8px; border-radius: 4px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px;">
                Zone Mode
            </span>
            <span>
                Logged into SDT / Zone: <strong>{{ session('impersonated_zone_name', auth()->user()?->name) }}</strong> 
                <span style="opacity: 0.85; font-size: 12px; font-weight: normal; margin-left: 6px;">
                    (POP: {{ auth()->user()?->pop?->name ?? 'Zone POP' }} &bull; User: {{ auth()->user()?->username }})
                </span>
            </span>
        </div>
        <a href="{{ route('zone.leave') }}" 
           style="background-color: #ffffff; color: #b45309; padding: 6px 14px; border-radius: 6px; text-decoration: none; font-weight: 700; font-size: 12px; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 1px 2px 0 rgba(0,0,0,0.05); transition: all 0.2s;"
           onmouseover="this.style.backgroundColor='#fef3c7'" 
           onmouseout="this.style.backgroundColor='#ffffff'">
            <svg xmlns="http://www.w3.org/2000/svg" style="width: 15px; height: 15px;" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3" />
            </svg>
            Return to Super Admin
        </a>
    </div>
@endif
