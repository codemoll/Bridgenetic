@extends('layouts.admin')
@section('title', 'All Transactions')

@section('content')
<div class="bg-white rounded-xl border shadow-sm overflow-hidden">
    <table class="w-full">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reference</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Merchant</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Fee</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
            @foreach($transactions as $txn)
            <tr>
                <td class="px-6 py-4 text-sm font-mono">{{ Str::limit($txn->transaction_reference, 18) }}</td>
                <td class="px-6 py-4 text-sm">{{ $txn->merchant->business_name ?? 'N/A' }}</td>
                <td class="px-6 py-4"><span class="px-2 py-1 text-xs rounded-full {{ $txn->type === 'deposit' ? 'bg-blue-100 text-blue-700' : 'bg-orange-100 text-orange-700' }}">{{ ucfirst($txn->type) }}</span></td>
                <td class="px-6 py-4 text-sm font-semibold">₦{{ number_format($txn->amount, 2) }}</td>
                <td class="px-6 py-4 text-sm text-gray-500">₦{{ number_format($txn->fee, 2) }}</td>
                <td class="px-6 py-4"><span class="px-2 py-1 text-xs rounded-full {{ $txn->status === 'successful' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700' }}">{{ ucfirst($txn->status) }}</span></td>
                <td class="px-6 py-4 text-sm text-gray-500">{{ $txn->created_at->format('M d, H:i') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    <div class="px-6 py-4 border-t">{{ $transactions->links() }}</div>
</div>
@endsection
