@extends('layouts.admin')
@section('title', 'Audit Logs')

@section('content')
<div class="bg-white rounded-xl border shadow-sm overflow-hidden">
    <table class="w-full">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Action</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Model</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">User</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">IP</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
            @foreach($logs as $log)
            <tr>
                <td class="px-6 py-4 text-sm font-medium">{{ $log->action }}</td>
                <td class="px-6 py-4 text-sm text-gray-600">{{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}</td>
                <td class="px-6 py-4 text-sm text-gray-600">{{ ucfirst($log->user_type) }} #{{ $log->user_id }}</td>
                <td class="px-6 py-4 text-sm text-gray-500">{{ $log->ip_address }}</td>
                <td class="px-6 py-4 text-sm text-gray-500">{{ $log->created_at->format('M d, H:i:s') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    <div class="px-6 py-4 border-t">{{ $logs->links() }}</div>
</div>
@endsection
