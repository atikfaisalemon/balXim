<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Subscriber;
use App\Services\MikrotikService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SelfCareApiController extends Controller
{
    public function login(Request $request, MikrotikService $mikrotik): JsonResponse
    {
        if ($error = $this->authorizeKey($request)) {
            return $error;
        }

        $validated = $request->validate([
            'username' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string', 'max:120'],
        ]);

        $username = trim($validated['username']);
        $password = $validated['password'];

        $subscriber = Subscriber::query()
            ->where('pppoe_username', $username)
            ->with(['package', 'router', 'area'])
            ->first();

        $storedPassword = (string) ($subscriber?->pppoe_password ?? '');

        if (! $subscriber || $storedPassword === '' || ! hash_equals($storedPassword, $password)) {
            return response()->json([
                'message' => 'Invalid username or password.',
            ], 401);
        }

        return response()->json($this->formatAccountPayload($subscriber, $mikrotik));
    }

    public function account(Request $request, Subscriber $subscriber, MikrotikService $mikrotik): JsonResponse
    {
        if ($error = $this->authorizeKey($request)) {
            return $error;
        }

        $subscriber->load(['package', 'router', 'area']);

        return response()->json($this->formatAccountPayload($subscriber, $mikrotik));
    }

    public function traffic(Request $request, Subscriber $subscriber, MikrotikService $mikrotik): JsonResponse
    {
        if ($error = $this->authorizeKey($request)) {
            return $error;
        }

        $subscriber->load(['package', 'router']);

        return response()->json([
            'traffic' => $this->safeTraffic($subscriber, $mikrotik),
        ]);
    }

    private function authorizeKey(Request $request): ?JsonResponse
    {
        $expected = (string) config('services.self_care.api_key', '');

        if ($expected === '') {
            return response()->json([
                'message' => 'Self-care API is not configured.',
            ], 503);
        }

        $provided = (string) $request->header('X-Self-Care-Key', '');

        if ($provided === '' || ! hash_equals($expected, $provided)) {
            return response()->json([
                'message' => 'Unauthorized.',
            ], 401);
        }

        return null;
    }

    private function formatAccountPayload(Subscriber $subscriber, MikrotikService $mikrotik): array
    {
        $traffic = $this->safeTraffic($subscriber, $mikrotik);
        $invoices = $subscriber->invoices()
            ->with('payments')
            ->latest()
            ->take(5)
            ->get()
            ->map(fn (Invoice $invoice): array => [
                'invoice_number' => $invoice->invoice_number,
                'amount' => (float) $invoice->amount,
                'outstanding' => $invoice->outstandingAmount(),
                'status' => $invoice->status,
                'due_date' => $invoice->due_date?->toDateString(),
                'paid_at' => $invoice->paid_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        return [
            'subscriber' => [
                'id' => $subscriber->id,
                'customer_id' => $subscriber->customer_id,
                'name' => $subscriber->name,
                'pppoe_username' => $subscriber->pppoe_username,
                'phone' => $subscriber->phone,
                'address' => $subscriber->address,
                'area' => $subscriber->area?->name,
                'status' => $subscriber->status,
                'is_online' => (bool) ($traffic['online'] ?? $subscriber->is_online),
                'is_locked' => (bool) $subscriber->is_locked,
                'expiry_date' => $subscriber->expiry_date?->toIso8601String(),
                'grace_until' => $subscriber->grace_until?->toIso8601String(),
                'balance' => (float) $subscriber->balance,
                'uptime' => $traffic['online'] ? ($traffic['uptime'] ?? $subscriber->uptime) : null,
                'last_seen_online' => $subscriber->last_seen_online?->toIso8601String(),
            ],
            'package' => $subscriber->package ? [
                'name' => $subscriber->package->name,
                'price' => (float) $subscriber->package->price,
                'download_speed' => $subscriber->package->download_speed,
                'upload_speed' => $subscriber->package->upload_speed,
                'validity_days' => $subscriber->package->validity_days,
            ] : null,
            'invoices' => $invoices,
            'traffic' => $traffic,
        ];
    }

    private function safeTraffic(Subscriber $subscriber, MikrotikService $mikrotik): array
    {
        try {
            $raw = $mikrotik->getSubscriberTraffic($subscriber);
        } catch (\Throwable) {
            return [
                'success' => false,
                'online' => (bool) $subscriber->is_online,
                'download_mbps' => 0.0,
                'upload_mbps' => 0.0,
                'download_formatted' => '0 bps',
                'upload_formatted' => '0 bps',
                'download_percent' => 0.0,
                'upload_percent' => 0.0,
                'active_ip' => 'Offline',
                'client_mac' => 'Offline',
                'uptime' => 'Offline',
                'total_download' => '0 B',
                'total_upload' => '0 B',
                'total_transfer' => '0 B',
                'total_download_bytes' => 0,
                'total_upload_bytes' => 0,
                'total_bytes' => 0,
                'plan_ceiling_download' => $subscriber->package?->download_speed ?? '20M',
                'plan_ceiling_upload' => $subscriber->package?->upload_speed ?? '20M',
                'timestamp' => now()->format('H:i:s'),
            ];
        }

        return [
            'success' => (bool) ($raw['success'] ?? false),
            'online' => (bool) ($raw['online'] ?? false),
            'download_mbps' => (float) ($raw['download_mbps'] ?? 0.0),
            'upload_mbps' => (float) ($raw['upload_mbps'] ?? 0.0),
            'download_formatted' => (string) ($raw['download_formatted'] ?? '0 bps'),
            'upload_formatted' => (string) ($raw['upload_formatted'] ?? '0 bps'),
            'download_percent' => (float) ($raw['download_percent'] ?? 0.0),
            'upload_percent' => (float) ($raw['upload_percent'] ?? 0.0),
            'active_ip' => (string) ($raw['active_ip'] ?? 'Offline'),
            'client_mac' => (string) ($raw['client_mac'] ?? 'Offline'),
            'uptime' => (string) ($raw['uptime'] ?? 'Offline'),
            'total_download' => (string) ($raw['total_download'] ?? '0 B'),
            'total_upload' => (string) ($raw['total_upload'] ?? '0 B'),
            'total_transfer' => (string) ($raw['total_transfer'] ?? '0 B'),
            'total_download_bytes' => (int) ($raw['total_download_bytes'] ?? 0),
            'total_upload_bytes' => (int) ($raw['total_upload_bytes'] ?? 0),
            'total_bytes' => (int) ($raw['total_bytes'] ?? 0),
            'plan_ceiling_download' => (string) ($raw['plan_ceiling_download'] ?? ($subscriber->package?->download_speed ?? '20M')),
            'plan_ceiling_upload' => (string) ($raw['plan_ceiling_upload'] ?? ($subscriber->package?->upload_speed ?? '20M')),
            'timestamp' => (string) ($raw['timestamp'] ?? now()->format('H:i:s')),
        ];
    }
}
