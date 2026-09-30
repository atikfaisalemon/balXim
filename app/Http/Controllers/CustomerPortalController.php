<?php

namespace App\Http\Controllers;

use App\Models\Subscriber;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerPortalController extends Controller
{
    /**
     * Display the self-care search page.
     */
    public function index(): View
    {
        return view('portal.index');
    }

    /**
     * Search and display subscriber account status, fiber signal, and bills.
     */
    public function lookup(Request $request): View
    {
        $request->validate([
            'query' => 'required|string|min:3',
        ]);

        $search = trim($request->input('query'));

        $subscriber = Subscriber::where('pppoe_username', $search)
            ->orWhere('phone', $search)
            ->with(['package', 'router', 'onu.olt'])
            ->first();

        $invoices = $subscriber
            ? $subscriber->invoices()->latest()->take(5)->get()
            : collect();

        return view('portal.index', compact('subscriber', 'search', 'invoices'));
    }
}
