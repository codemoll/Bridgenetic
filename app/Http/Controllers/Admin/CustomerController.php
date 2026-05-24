<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $customers = Customer::with('merchant')
            ->withCount(['virtualAccounts', 'transactions'])
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('customer_name', 'like', "%{$search}%")
                      ->orWhere('customer_email', 'like', "%{$search}%")
                      ->orWhere('customer_phone', 'like', "%{$search}%")
                      ->orWhereHas('merchant', function ($mq) use ($search) {
                          $mq->where('business_name', 'like', "%{$search}%");
                      });
                });
            })
            ->when($request->merchant_id, fn($q, $id) => $q->where('merchant_id', $id))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total' => Customer::count(),
            'with_accounts' => Customer::whereHas('virtualAccounts')->count(),
            'active_today' => Customer::whereHas('transactions', function ($q) {
                $q->whereDate('created_at', today());
            })->count(),
            'total_deposits' => \App\Models\Transaction::where('type', 'deposit')
                ->where('status', 'successful')
                ->sum('amount'),
        ];

        return view('admin.customers.index', compact('customers', 'stats'));
    }

    public function show(Customer $customer)
    {
        $customer->load(['virtualAccounts', 'transactions', 'merchant']);

        $stats = [
            'total_deposit_volume' => $customer->transactions()
                ->where('type', 'deposit')
                ->where('status', 'successful')
                ->sum('amount'),
            'transaction_count' => $customer->transactions()->count(),
        ];

        return view('admin.customers.show', compact('customer', 'stats'));
    }
}
