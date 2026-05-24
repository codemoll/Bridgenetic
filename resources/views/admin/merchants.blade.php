@extends('layouts.admin')
@section('title', 'Merchants')

@section('content')
<div class="flex items-center justify-between mb-6">
    <div class="flex space-x-2">
        <a href="{{ route('admin.merchants') }}" class="px-3 py-2 text-sm rounded-lg {{ !request('status') ? 'bg-indigo-600 text-white' : 'bg-gray-200 text-gray-700' }}">All</a>
        <a href="{{ route('admin.merchants', ['status' => 'active']) }}" class="px-3 py-2 text-sm rounded-lg {{ request('status') === 'active' ? 'bg-green-600 text-white' : 'bg-gray-200 text-gray-700' }}">Active</a>
        <a href="{{ route('admin.merchants', ['status' => 'inactive']) }}" class="px-3 py-2 text-sm rounded-lg {{ request('status') === 'inactive' ? 'bg-yellow-600 text-white' : 'bg-gray-200 text-gray-700' }}">Inactive</a>
        <a href="{{ route('admin.merchants', ['status' => 'suspended']) }}" class="px-3 py-2 text-sm rounded-lg {{ request('status') === 'suspended' ? 'bg-red-600 text-white' : 'bg-gray-200 text-gray-700' }}">Suspended</a>
    </div>
</div>

<div class="bg-white rounded-xl border shadow-sm overflow-hidden">
    <table class="w-full">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Business</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Balance</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">KYC</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
            @foreach($merchants as $merchant)
            <tr>
                <td class="px-6 py-4 text-sm font-medium">{{ $merchant->business_name }}</td>
                <td class="px-6 py-4 text-sm text-gray-600">{{ $merchant->business_email }}</td>
                <td class="px-6 py-4 text-sm font-semibold">₦{{ number_format($merchant->available_balance, 2) }}</td>
                <td class="px-6 py-4"><span class="px-2 py-1 text-xs rounded-full
                    @if($merchant->status === 'active') bg-green-100 text-green-700
                    @elseif($merchant->status === 'suspended') bg-red-100 text-red-700
                    @else bg-yellow-100 text-yellow-700 @endif">{{ ucfirst($merchant->status) }}</span></td>
                <td class="px-6 py-4"><span class="px-2 py-1 text-xs rounded-full
                    @if($merchant->kyc_status === 'approved') bg-green-100 text-green-700
                    @elseif($merchant->kyc_status === 'submitted') bg-blue-100 text-blue-700
                    @else bg-gray-100 text-gray-700 @endif">{{ ucfirst($merchant->kyc_status) }}</span></td>
                <td class="px-6 py-4">
                    <a href="{{ route('admin.merchants.show', $merchant) }}" class="text-indigo-600 hover:underline text-sm">View</a>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    <div class="px-6 py-4 border-t">{{ $merchants->links() }}</div>
</div>
@endsection
