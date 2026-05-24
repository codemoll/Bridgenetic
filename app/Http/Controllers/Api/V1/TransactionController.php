<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransactionResource;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $merchant = $request->get('merchant') ?? $request->user();

        $transactions = $merchant->transactions()
            ->with('customer', 'virtualAccount')
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->type, fn($q) => $q->where('type', $request->type))
            ->when($request->from, fn($q) => $q->whereDate('created_at', '>=', $request->from))
            ->when($request->to, fn($q) => $q->whereDate('created_at', '<=', $request->to))
            ->latest()
            ->paginate(20);

        return TransactionResource::collection($transactions);
    }

    public function show(Request $request, string $reference)
    {
        $merchant = $request->get('merchant') ?? $request->user();
        $transaction = $merchant->transactions()
            ->with('customer', 'virtualAccount')
            ->where('transaction_reference', $reference)
            ->firstOrFail();

        return $this->success(new TransactionResource($transaction));
    }
}
