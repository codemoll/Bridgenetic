@extends('layouts.admin')
@section('title', 'KYC Review')

@section('content')
<div class="flex items-center justify-between mb-6">
    <div class="flex space-x-2">
        <a href="{{ route('admin.kyc-review') }}" class="px-3 py-2 text-sm rounded-lg {{ !$status ? 'bg-indigo-600 text-white' : 'bg-gray-200 text-gray-700' }}">All</a>
        <a href="{{ route('admin.kyc-review', ['status' => 'pending']) }}" class="px-3 py-2 text-sm rounded-lg {{ $status === 'pending' ? 'bg-amber-600 text-white' : 'bg-gray-200 text-gray-700' }}">Pending</a>
        <a href="{{ route('admin.kyc-review', ['status' => 'submitted']) }}" class="px-3 py-2 text-sm rounded-lg {{ $status === 'submitted' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700' }}">Submitted</a>
        <a href="{{ route('admin.kyc-review', ['status' => 'approved']) }}" class="px-3 py-2 text-sm rounded-lg {{ $status === 'approved' ? 'bg-green-600 text-white' : 'bg-gray-200 text-gray-700' }}">Approved</a>
        <a href="{{ route('admin.kyc-review', ['status' => 'rejected']) }}" class="px-3 py-2 text-sm rounded-lg {{ $status === 'rejected' ? 'bg-red-600 text-white' : 'bg-gray-200 text-gray-700' }}">Rejected</a>
    </div>
</div>

<div class="bg-white rounded-xl border shadow-sm overflow-hidden">
    <table class="w-full">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Business Name</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Business Type</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">KYC Status</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Submitted At</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
            @forelse($merchants as $merchant)
            <tr>
                <td class="px-6 py-4 text-sm font-medium">{{ $merchant->business_name }}</td>
                <td class="px-6 py-4 text-sm text-gray-600">{{ $merchant->business_type ? ucfirst(str_replace('_', ' ', $merchant->business_type)) : '—' }}</td>
                <td class="px-6 py-4">
                    <span class="px-2 py-1 text-xs rounded-full
                        @if($merchant->kyc_status === 'approved') bg-green-100 text-green-700
                        @elseif($merchant->kyc_status === 'submitted') bg-blue-100 text-blue-700
                        @elseif($merchant->kyc_status === 'rejected') bg-red-100 text-red-700
                        @else bg-amber-100 text-amber-700
                        @endif">{{ ucfirst($merchant->kyc_status) }}</span>
                </td>
                <td class="px-6 py-4 text-sm text-gray-600">
                    {{ $merchant->kyc && $merchant->kyc->submitted_at ? $merchant->kyc->submitted_at->format('M d, Y H:i') : '—' }}
                </td>
                <td class="px-6 py-4">
                    <a href="{{ route('admin.kyc-review.show', $merchant) }}" class="text-indigo-600 hover:underline text-sm">Review</a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="5" class="px-6 py-8 text-center text-sm text-gray-500">No merchants found for the selected filter.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
    <div class="px-6 py-4 border-t">{{ $merchants->appends(['status' => $status])->links() }}</div>
</div>
@endsection
