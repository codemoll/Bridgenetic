<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Merchant\GenerateApiKeyRequest;
use App\Models\ApiKey;
use App\Models\ApiLog;
use App\Services\ApiKeyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ApiKeyController extends Controller
{
    public function __construct(private ApiKeyService $apiKeyService) {}

    public function index(): View
    {
        $merchant = auth()->guard('merchant')->user();
        $apiKeys = ApiKey::where('merchant_id', $merchant->id)
            ->orderByDesc('created_at')
            ->get();

        $stats = [
            'total' => $apiKeys->count(),
            'active' => $apiKeys->where('is_active', true)->count(),
            'revoked' => $apiKeys->where('is_active', false)->count(),
            'last_api_call' => ApiLog::where('merchant_id', $merchant->id)
                ->latest('created_at')
                ->value('created_at'),
        ];

        return view('merchant.api-keys', [
            'apiKeys' => $apiKeys,
            'stats' => $stats,
            'isActive' => $merchant->status === 'active',
        ]);
    }

    public function generate(GenerateApiKeyRequest $request): RedirectResponse
    {
        $merchant = auth()->guard('merchant')->user();

        if (!$merchant->isActive()) {
            return back()->with('error', 'Your account must be active to perform this action. Please complete KYC verification.');
        }

        try {
            $result = $this->apiKeyService->generate($merchant, $request->validated()['type']);
            return back()
                ->with('success', 'API key generated successfully. Copy your secret key now — it won\'t be shown again.')
                ->with('plain_secret', $result['plain_secret'])
                ->with('new_api_key', $result['api_key']);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function revoke(ApiKey $apiKey): RedirectResponse
    {
        $merchant = auth()->guard('merchant')->user();

        if ((int) $apiKey->merchant_id !== (int) $merchant->id) {
            abort(403);
        }

        if (!$apiKey->is_active) {
            return back()->with('error', 'This key is already revoked.');
        }

        $this->apiKeyService->revoke($apiKey);
        return back()->with('success', 'API key revoked successfully.');
    }

    public function regenerate(ApiKey $apiKey): RedirectResponse
    {
        $merchant = auth()->guard('merchant')->user();

        if ((int) $apiKey->merchant_id !== (int) $merchant->id) {
            abort(403);
        }

        if (!$apiKey->is_active) {
            return back()->with('error', 'Cannot regenerate a revoked key.');
        }

        try {
            $result = $this->apiKeyService->regenerate($apiKey);
            return back()
                ->with('success', 'API key regenerated successfully. Copy your new secret key now — it won\'t be shown again.')
                ->with('plain_secret', $result['plain_secret'])
                ->with('new_api_key', $result['api_key']);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
