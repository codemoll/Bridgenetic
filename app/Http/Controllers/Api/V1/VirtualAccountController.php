<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\VirtualAccountResource;
use App\Services\VirtualAccountService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class VirtualAccountController extends Controller
{
    use ApiResponse;

    public function __construct(private VirtualAccountService $virtualAccountService) {}

    /**
     * Create a virtual account.
     *
     * Simplified flow: merchant sends customer_name, email, phone, narration.
     * The system internally injects the merchant's BVN from KYC, generates tx_ref,
     * and parses name into first/last. customer_id is optional for backward compatibility.
     *
     * The merchant NEVER needs to provide: bvn, provider, or bank-specific params.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:20',
            'narration' => 'required|string|min:3|max:50',
            'customer_id' => 'nullable|integer',
        ]);

        $merchant = $request->get('merchant') ?? $request->user();

        $result = $this->virtualAccountService->createSimplified($merchant, $validated);

        if (!$result['success']) {
            $errorCategory = $this->mapErrorCategory('account_creation', $result['message']);
            return $this->platformError($errorCategory, $result['message'], $result['status']);
        }

        // Return only safe fields to merchant
        return response()->json([
            'status' => 'success',
            'data' => [
                'account_number' => $result['data']->account_number,
                'bank_name' => $result['data']->bank_name,
                'account_name' => $result['data']->account_name,
            ],
        ], 201);
    }

    public function index(Request $request)
    {
        $merchant = $request->get('merchant') ?? $request->user();
        $accounts = $merchant->virtualAccounts()->with('customer')->latest()->paginate(20);

        return VirtualAccountResource::collection($accounts);
    }

    public function show(Request $request, $id)
    {
        $merchant = $request->get('merchant') ?? $request->user();
        $account = $merchant->virtualAccounts()->with('customer', 'transactions')->findOrFail($id);

        return $this->success(new VirtualAccountResource($account));
    }

    /**
     * Map an error to a platform-defined error category.
     * Never exposes provider name or provider error codes.
     */
    private function mapErrorCategory(string $context, string $message): string
    {
        return match ($context) {
            'account_creation' => 'account_creation_failed',
            'verification' => 'verification_failed',
            default => 'payment_failed',
        };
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
