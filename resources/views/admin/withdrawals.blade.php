@extends('layouts.admin')
@section('title', 'Withdrawals')

@section('content')
<div class="flex space-x-2 mb-6">
    <a href="{{ route('admin.withdrawals') }}" class="px-3 py-2 text-sm rounded-lg {{ !request('status') ? 'bg-indigo-600 text-white' : 'bg-gray-200 text-gray-700' }}">All</a>
    <a href="{{ route('admin.withdrawals', ['status' => 'pending']) }}" class="px-3 py-2 text-sm rounded-lg {{ request('status') === 'pending' ? 'bg-yellow-600 text-white' : 'bg-gray-200 text-gray-700' }}">Pending</a>
    <a href="{{ route('admin.withdrawals', ['status' => 'successful']) }}" class="px-3 py-2 text-sm rounded-lg {{ request('status') === 'successful' ? 'bg-green-600 text-white' : 'bg-gray-200 text-gray-700' }}">Successful</a>
</div>

<div class="bg-white rounded-xl border shadow-sm overflow-hidden">
    <table class="w-full">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Merchant</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Bank Details</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
            @foreach($withdrawals as $w)
            <tr>
                <td class="px-6 py-4 text-sm">{{ $w->merchant->business_name ?? 'N/A' }}</td>
                <td class="px-6 py-4 text-sm font-semibold">₦{{ number_format($w->amount, 2) }}</td>
                <td class="px-6 py-4 text-sm text-gray-600">{{ $w->bank_name }} - {{ $w->account_number }}<br><span class="text-xs">{{ $w->account_name }}</span></td>
                <td class="px-6 py-4"><span class="px-2 py-1 text-xs rounded-full
                    @if($w->status === 'successful') bg-green-100 text-green-700
                    @elseif($w->status === 'pending') bg-yellow-100 text-yellow-700
                    @elseif($w->status === 'rejected') bg-red-100 text-red-700
                    @else bg-gray-100 text-gray-700 @endif">{{ ucfirst($w->status) }}</span></td>
                <td class="px-6 py-4 text-sm text-gray-500">{{ $w->created_at->format('M d, H:i') }}</td>
                <td class="px-6 py-4">
                    @if($w->status === 'pending')
                    <div class="flex space-x-2">
                        <form method="POST" action="{{ route('admin.withdrawals.approve', $w) }}">
                            @csrf
                            <button class="px-3 py-1 bg-green-600 text-white text-xs rounded hover:bg-green-700">Approve</button>
                        </form>
                        <form method="POST" action="{{ route('admin.withdrawals.reject', $w) }}" x-data>
                            @csrf
                            <input type="hidden" name="reason" value="Rejected by admin">
                            <button class="px-3 py-1 bg-red-600 text-white text-xs rounded hover:bg-red-700">Reject</button>
                        </form>
                    </div>
                    @else
                    <span class="text-xs text-gray-400">-</span>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    <div class="px-6 py-4 border-t">{{ $withdrawals->links() }}</div>
</div>
@endsection
