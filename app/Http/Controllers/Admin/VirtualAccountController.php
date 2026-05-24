<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VirtualAccount;
use Illuminate\Http\Request;

class VirtualAccountController extends Controller
{
    public function index(Request $request)
    {
        $virtualAccounts = VirtualAccount::with(['customer', 'merchant'])
            ->withCount('transactions')
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('account_number', 'like', "%{$search}%")
                      ->orWhere('account_name', 'like', "%{$search}%")
                      ->orWhereHas('customer', function ($q) use ($search) {
                          $q->where('customer_name', 'like', "%{$search}%");
                      })
                      ->orWhereHas('merchant', function ($q) use ($search) {
                          $q->where('business_name', 'like', "%{$search}%");
                      });
                });
            })
            ->when($request->status, fn($q, $status) => $q->where('status', $status))
            ->when($request->provider, fn($q, $provider) => $q->where('provider_name', $provider))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total' => VirtualAccount::count(),
            'active' => VirtualAccount::where('status', 'active')->count(),
            'inactive' => VirtualAccount::where('status', 'inactive')->count(),
            'total_transactions' => \App\Models\Transaction::whereNotNull('virtual_account_id')->count(),
        ];

        $providers = VirtualAccount::distinct()->pluck('provider_name')->filter();

        return view('admin.virtual-accounts.index', compact('virtualAccounts', 'stats', 'providers'));
    }

    public function show(VirtualAccount $virtualAccount)
    {
        $virtualAccount->load(['customer', 'merchant', 'transactions']);

        return view('admin.virtual-accounts.show', compact('virtualAccount'));
    }
}
