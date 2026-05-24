<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt - {{ $transaction->transaction_reference }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; }
            .receipt-card { box-shadow: none !important; border: 1px solid #e5e7eb !important; }
        }
    </style>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center p-6">
    <div class="w-full max-w-md">
        {{-- Print Button --}}
        <div class="no-print mb-4 flex items-center justify-between">
            <a href="{{ route('admin.transactions.show', $transaction) }}" class="text-sm text-gray-600 hover:text-indigo-600 transition-colors">
                <i class="fas fa-arrow-left mr-1"></i> Back to Transaction
            </a>
            <button onclick="window.print()" class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition-colors">
                <i class="fas fa-print mr-1"></i> Print Receipt
            </button>
        </div>

        {{-- Receipt Card --}}
        <div class="receipt-card bg-white rounded-2xl shadow-lg p-8">
            {{-- Header --}}
            <div class="text-center mb-6 pb-6 border-b border-dashed border-gray-300">
                <div class="w-12 h-12 bg-gradient-to-br from-indigo-500 to-purple-600 rounded-xl flex items-center justify-center mx-auto mb-3">
                    <span class="text-white font-bold text-lg">{{ strtoupper(substr(config('app.name', 'P'), 0, 1)) }}</span>
                </div>
                <h1 class="text-lg font-bold text-gray-900">{{ config('app.name', 'Payment Gateway') }}</h1>
                <p class="text-xs text-gray-500 mt-1">Transaction Receipt</p>
            </div>

            {{-- Status --}}
            <div class="text-center mb-6">
                @if($transaction->status === 'successful')
                    <div class="inline-flex items-center px-4 py-2 rounded-full bg-green-100 text-green-700">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span class="text-sm font-semibold">Payment Successful</span>
                    </div>
                @elseif($transaction->status === 'pending')
                    <div class="inline-flex items-center px-4 py-2 rounded-full bg-amber-100 text-amber-700">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span class="text-sm font-semibold">Payment Pending</span>
                    </div>
                @else
                    <div class="inline-flex items-center px-4 py-2 rounded-full bg-red-100 text-red-700">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                        <span class="text-sm font-semibold">Payment Failed</span>
                    </div>
                @endif
            </div>

            {{-- Amount --}}
            <div class="text-center mb-6 pb-6 border-b border-dashed border-gray-300">
                <p class="text-xs text-gray-500 uppercase tracking-wider mb-1">Amount</p>
                <p class="text-3xl font-bold text-gray-900">₦{{ number_format($transaction->amount, 2) }}</p>
                @if($transaction->fee > 0)
                    <p class="text-xs text-gray-500 mt-1">Fee: ₦{{ number_format($transaction->fee, 2) }} &middot; Net: ₦{{ number_format($transaction->amount - $transaction->fee, 2) }}</p>
                @endif
            </div>

            {{-- Details --}}
            <div class="space-y-3 mb-6 pb-6 border-b border-dashed border-gray-300">
                <div class="flex justify-between">
                    <span class="text-xs text-gray-500">Reference</span>
                    <span class="text-xs font-medium text-gray-900 font-mono">{{ $transaction->transaction_reference }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-xs text-gray-500">Type</span>
                    <span class="text-xs font-medium text-gray-900 capitalize">{{ $transaction->type ?? 'Deposit' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-xs text-gray-500">Date</span>
                    <span class="text-xs font-medium text-gray-900">{{ $transaction->created_at->format('M d, Y h:i A') }}</span>
                </div>
                @if($transaction->provider_name)
                <div class="flex justify-between">
                    <span class="text-xs text-gray-500">Provider</span>
                    <span class="text-xs font-medium text-gray-900 capitalize">{{ $transaction->provider_name }}</span>
                </div>
                @endif
                @if($transaction->narration)
                <div class="flex justify-between">
                    <span class="text-xs text-gray-500">Narration</span>
                    <span class="text-xs font-medium text-gray-900">{{ Str::limit($transaction->narration, 30) }}</span>
                </div>
                @endif
            </div>

            {{-- Parties --}}
            <div class="space-y-3 mb-6">
                @if($transaction->merchant)
                <div class="flex justify-between">
                    <span class="text-xs text-gray-500">Merchant</span>
                    <span class="text-xs font-medium text-gray-900">{{ $transaction->merchant->business_name }}</span>
                </div>
                @endif
                @if($transaction->customer)
                <div class="flex justify-between">
                    <span class="text-xs text-gray-500">Customer</span>
                    <span class="text-xs font-medium text-gray-900">{{ $transaction->customer->customer_name }}</span>
                </div>
                @endif
                @if($transaction->payer_name)
                <div class="flex justify-between">
                    <span class="text-xs text-gray-500">Payer</span>
                    <span class="text-xs font-medium text-gray-900">{{ $transaction->payer_name }}</span>
                </div>
                @endif
                @if($transaction->payer_bank)
                <div class="flex justify-between">
                    <span class="text-xs text-gray-500">Bank</span>
                    <span class="text-xs font-medium text-gray-900">{{ $transaction->payer_bank }}</span>
                </div>
                @endif
            </div>

            {{-- Footer --}}
            <div class="text-center pt-4 border-t border-gray-200">
                <p class="text-[10px] text-gray-400">This is a computer-generated receipt.</p>
                <p class="text-[10px] text-gray-400 mt-0.5">Generated on {{ now()->format('M d, Y h:i A') }}</p>
            </div>
        </div>
    </div>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</body>
</html>
