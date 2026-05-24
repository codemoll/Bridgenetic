<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Exceptions\InsufficientBalanceException;
use App\Http\Resources\WithdrawalResource;
use App\Services\WithdrawalService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class WithdrawalController extends Controller
{
    use ApiResponse;

    public function __construct(private WithdrawalService $withdrawalService) {}

    public function store(Request $request)
    {
        $minWithdrawal = (float) \App\Models\SystemSetting::get('min_withdrawal', config('platform.min_withdrawal', 1000));
        $maxWithdrawal = (float) \App\Models\SystemSetting::get('max_withdrawal', config('platform.max_withdrawal', 10000000));

        $validated = $request->validate([
            'amount' => 'required|numeric|min:' . $minWithdrawal . '|max:' . $maxWithdrawal,
            'bank_name' => 'required|string|max:100',
            'account_name' => 'required|string|max:255',
            'account_number' => 'required|string|size:10',
        ]);

        $merchant = $request->get('merchant') ?? $request->user();

        try {
            $withdrawal = $this->withdrawalService->create($merchant, $validated);
            return $this->success(new WithdrawalResource($withdrawal), 'Withdrawal request submitted', 201);
        } catch (InsufficientBalanceException $e) {
            return $this->platformError('payment_failed', $e->getMessage(), 422);
        } catch (\Exception $e) {
            return $this->platformError('payment_failed', $this->sanitizeErrorMessage($e->getMessage()), 422);
        }
    }

    public function index(Request $request)
    {
        $merchant = $request->get('merchant') ?? $request->user();
        $withdrawals = $merchant->withdrawals()
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(20);

        return WithdrawalResource::collection($withdrawals);
    }

    /**
     * Return a platform-defined error response without exposing provider details.
     */
    private function platformError(string $category, string $message, int $status)
    {
        return response()->json([
            'status' => false,
            'error_category' => $category,
            'message' => $this->sanitizeErrorMessage($message),
        ], $status);
    }

    /**
     * Sanitize error messages to remove any provider-specific details.
     */
    private function sanitizeErrorMessage(string $message): string
    {
        // Remove any references to non-Flutterwave provider names from error messages
        $providerNames = ['strowallet', 'fossapay', 'paystack', 'safehaven', 'onepipe'];
        $sanitized = $message;

        foreach ($providerNames as $provider) {
            $sanitized = str_ireplace($provider, 'provider', $sanitized);
        }

        return $sanitized;
    }
}
