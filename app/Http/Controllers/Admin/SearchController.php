<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Dispute;
use App\Models\Merchant;
use App\Models\Provider;
use App\Models\Transaction;
use App\Models\VirtualAccount;
use App\Models\Withdrawal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function search(Request $request): JsonResponse
    {
        $query = trim($request->input('q', ''));

        if (strlen($query) < 2) {
            return response()->json(['results' => []]);
        }

        $results = [];

        // Merchants
        $merchants = Merchant::where('business_name', 'like', "%{$query}%")
            ->orWhere('business_email', 'like', "%{$query}%")
            ->orWhere('phone', 'like', "%{$query}%")
            ->limit(5)
            ->get(['id', 'slug', 'business_name', 'business_email', 'status']);

        foreach ($merchants as $m) {
            $results[] = [
                'type' => 'Merchant',
                'icon' => 'fas fa-store',
                'color' => 'indigo',
                'title' => $m->business_name,
                'subtitle' => $m->business_email,
                'status' => $m->status,
                'url' => route('admin.merchants.show', $m),
            ];
        }

        // Transactions
        $transactions = Transaction::where('transaction_reference', 'like', "%{$query}%")
            ->limit(5)
            ->get(['id', 'transaction_reference', 'amount', 'status', 'type']);

        foreach ($transactions as $t) {
            $results[] = [
                'type' => 'Transaction',
                'icon' => 'fas fa-exchange-alt',
                'color' => 'blue',
                'title' => $t->transaction_reference,
                'subtitle' => '₦' . number_format($t->amount, 2) . ' • ' . ucfirst($t->type ?? 'deposit'),
                'status' => $t->status,
                'url' => route('admin.transactions.show', $t->id),
            ];
        }

        // Withdrawals
        $withdrawals = Withdrawal::where('reference', 'like', "%{$query}%")
            ->orWhere('account_number', 'like', "%{$query}%")
            ->orWhere('account_name', 'like', "%{$query}%")
            ->limit(5)
            ->get(['id', 'reference', 'amount', 'status', 'bank_name', 'account_name', 'account_number']);

        foreach ($withdrawals as $w) {
            $results[] = [
                'type' => 'Withdrawal',
                'icon' => 'fas fa-money-bill-wave',
                'color' => 'amber',
                'title' => $w->reference,
                'subtitle' => '₦' . number_format($w->amount, 2) . ' • ' . ($w->account_name ?? '') . ' • ' . ($w->bank_name ?? ''),
                'status' => $w->status,
                'url' => route('admin.withdrawals.index') . '?search=' . urlencode($query),
            ];
        }

        // Customers
        $customers = Customer::where('customer_name', 'like', "%{$query}%")
            ->orWhere('customer_email', 'like', "%{$query}%")
            ->orWhere('customer_phone', 'like', "%{$query}%")
            ->limit(5)
            ->get(['id', 'customer_name', 'customer_email']);

        foreach ($customers as $c) {
            $results[] = [
                'type' => 'Customer',
                'icon' => 'fas fa-user',
                'color' => 'teal',
                'title' => $c->customer_name,
                'subtitle' => $c->customer_email ?? '',
                'status' => null,
                'url' => route('admin.customers.show', $c->id),
            ];
        }

        // Virtual Accounts
        $accounts = VirtualAccount::where('account_number', 'like', "%{$query}%")
            ->orWhere('account_name', 'like', "%{$query}%")
            ->limit(5)
            ->get(['id', 'account_number', 'account_name', 'bank_name', 'status']);

        foreach ($accounts as $a) {
            $results[] = [
                'type' => 'Virtual Account',
                'icon' => 'fas fa-university',
                'color' => 'purple',
                'title' => $a->account_number . ' - ' . $a->account_name,
                'subtitle' => $a->bank_name ?? '',
                'status' => $a->status,
                'url' => route('admin.virtual-accounts.show', $a->id),
            ];
        }

        // Providers
        $providers = Provider::where('name', 'like', "%{$query}%")
            ->orWhere('code', 'like', "%{$query}%")
            ->limit(3)
            ->get(['id', 'name', 'code', 'status']);

        foreach ($providers as $p) {
            $results[] = [
                'type' => 'Provider',
                'icon' => 'fas fa-plug',
                'color' => 'cyan',
                'title' => $p->name,
                'subtitle' => $p->code,
                'status' => $p->status,
                'url' => route('admin.providers.edit', $p->id),
            ];
        }

        return response()->json(['results' => $results]);
    }
}
