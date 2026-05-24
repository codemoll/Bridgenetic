@extends('layouts.admin')
@section('title', 'Merchant: ' . $merchant->business_name)

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Profile Card -->
    <div class="bg-white rounded-xl border shadow-sm p-6">
        <h3 class="text-lg font-semibold mb-4">Profile</h3>
        <div class="space-y-3 text-sm">
            <div><span class="text-gray-500">Business:</span> <span class="font-medium">{{ $merchant->business_name }}</span></div>
            <div><span class="text-gray-500">Email:</span> <span class="font-medium">{{ $merchant->business_email }}</span></div>
            <div><span class="text-gray-500">Phone:</span> <span class="font-medium">{{ $merchant->phone ?? 'N/A' }}</span></div>
            <div><span class="text-gray-500">Joined:</span> <span class="font-medium">{{ $merchant->created_at->format('M d, Y') }}</span></div>
        </div>

        <!-- Status Update -->
        <div class="mt-6 pt-4 border-t">
            <form method="POST" action="{{ route('admin.merchants.status', $merchant) }}" class="flex space-x-2">
                @csrf @method('PUT')
                <select name="status" class="flex-1 px-3 py-2 border rounded-lg text-sm">
                    @foreach(['active','inactive','suspended','frozen'] as $s)
                        <option value="{{ $s }}" {{ $merchant->status === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
                <button type="submit" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">Update</button>
            </form>
        </div>

        <!-- KYC Actions -->
        @if($merchant->kyc_status === 'submitted')
        <div class="mt-4 pt-4 border-t space-y-2">
            <form method="POST" action="{{ route('admin.merchants.kyc.approve', $merchant) }}">
                @csrf
                <button class="w-full px-4 py-2 bg-green-600 text-white text-sm rounded-lg hover:bg-green-700">Approve KYC</button>
            </form>
            <form method="POST" action="{{ route('admin.merchants.kyc.reject', $merchant) }}" x-data>
                @csrf
                <input type="text" name="reason" placeholder="Rejection reason" required class="w-full px-3 py-2 border rounded-lg text-sm mb-2">
                <button class="w-full px-4 py-2 bg-red-600 text-white text-sm rounded-lg hover:bg-red-700">Reject KYC</button>
            </form>
        </div>
        @endif
    </div>

    <!-- Balances -->
    <div class="bg-white rounded-xl border shadow-sm p-6">
        <h3 class="text-lg font-semibold mb-4">Balances</h3>
        <div class="space-y-4">
            <div class="p-4 bg-green-50 rounded-lg">
                <p class="text-sm text-green-600">Available</p>
                <p class="text-2xl font-bold text-green-700">₦{{ number_format($merchant->available_balance, 2) }}</p>
            </div>
            <div class="p-4 bg-yellow-50 rounded-lg">
                <p class="text-sm text-yellow-600">Pending</p>
                <p class="text-2xl font-bold text-yellow-700">₦{{ number_format($merchant->pending_balance, 2) }}</p>
            </div>
            <div class="p-4 bg-gray-50 rounded-lg">
                <p class="text-sm text-gray-600">Withdrawn</p>
                <p class="text-2xl font-bold text-gray-700">₦{{ number_format($merchant->withdrawn_balance, 2) }}</p>
            </div>
        </div>
    </div>

    <!-- Stats -->
    <div class="bg-white rounded-xl border shadow-sm p-6">
        <h3 class="text-lg font-semibold mb-4">Statistics</h3>
        <div class="space-y-3 text-sm">
            <div class="flex justify-between"><span class="text-gray-500">Total Transactions</span><span class="font-medium">{{ $merchant->transactions->count() }}</span></div>
            <div class="flex justify-between"><span class="text-gray-500">Total Deposits</span><span class="font-medium">₦{{ number_format($merchant->transactions->where('type','deposit')->where('status','successful')->sum('amount'), 2) }}</span></div>
            <div class="flex justify-between"><span class="text-gray-500">Total Withdrawals</span><span class="font-medium">{{ $merchant->withdrawals->count() }}</span></div>
            <div class="flex justify-between"><span class="text-gray-500">Webhook URL</span><span class="font-mono text-xs">{{ Str::limit($merchant->webhook_url, 30) ?? 'Not set' }}</span></div>
        </div>
    </div>
</div>
@endsection
