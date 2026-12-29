@php
    $pendingTwoFactorCount = \App\Models\User::where('status', 'active')
        ->get()
        ->filter(fn (\App\Models\User $u): bool => ! $u->usesTwoFactorAuthentication())
        ->count();
@endphp
<div class="maxim-brand-header">
    <span class="maxim-brand-arrow" aria-hidden="true">➔</span>
    <span class="maxim-brand-name">Signal Icon</span>
    <a href="/admin/security-check-page"
       class="maxim-brand-shield"
       title="Security Check ({{ $pendingTwoFactorCount }} pending 2FA)"
       style="position: relative; display: inline-flex; align-items: center; text-decoration: none;">
        <i class="fas fa-shield-alt"></i>
        @if ($pendingTwoFactorCount > 0)
            <span style="position: absolute; top: -6px; right: -8px; background: #dc3545; color: #fff; font-size: 9px; font-weight: 700; line-height: 1; padding: 2px 4px; border-radius: 999px;">
                {{ $pendingTwoFactorCount }}
            </span>
        @endif
    </a>
</div>
