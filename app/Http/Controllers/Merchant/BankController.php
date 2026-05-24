<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Services\ProviderManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class BankController extends Controller
{
    private const CACHE_KEY = 'banks:NG';
    private const CACHE_FRESH_KEY = 'banks:NG:fresh';
    private const FRESH_TTL_SECONDS = 3600; // 1 hour — considered "fresh"
    private const STALE_TTL_SECONDS = 86400; // 24 hours — maximum stale age

    /**
     * Return the list of Nigerian banks from Flutterwave, with caching.
     *
     * Caching strategy:
     * - Fresh (≤1 hour): serve from cache without hitting Flutterwave
     * - Stale (1–24 hours): attempt Flutterwave refresh; serve stale on failure
     * - Expired (>24 hours): must fetch from Flutterwave; 503 on failure
     */
    public function index(ProviderManager $providerManager)
    {
        // If fresh cache exists (within 1 hour), return immediately
        if (Cache::has(self::CACHE_FRESH_KEY)) {
            $cached = Cache::get(self::CACHE_KEY);
            if ($cached !== null) {
                return response()->json([
                    'success' => true,
                    'data' => $cached,
                ]);
            }
        }

        // Fresh cache expired or missing — try to fetch from Flutterwave
        $banks = $this->fetchBanksFromProvider($providerManager);

        if ($banks !== null) {
            // Store data with 24-hour TTL (stale window)
            Cache::put(self::CACHE_KEY, $banks, self::STALE_TTL_SECONDS);
            // Mark as fresh for 1 hour
            Cache::put(self::CACHE_FRESH_KEY, true, self::FRESH_TTL_SECONDS);

            return response()->json([
                'success' => true,
                'data' => $banks,
            ]);
        }

        // Flutterwave failed — fall back to stale cache (within 24 hours)
        $staleData = Cache::get(self::CACHE_KEY);

        if ($staleData !== null) {
            return response()->json([
                'success' => true,
                'data' => $staleData,
            ]);
        }

        // No cache available and API failed — 503
        return response()->json([
            'success' => false,
            'message' => 'Bank list is temporarily unavailable. Please try again later.',
        ], 503);
    }

    /**
     * Fetch banks from Flutterwave via ProviderManager.
     * Returns normalized bank array or null on failure.
     */
    private function fetchBanksFromProvider(ProviderManager $providerManager): ?array
    {
        try {
            $result = $providerManager->provider('flutterwave')->getBanks('NG');

            if (($result['success'] ?? false) && !empty($result['data'])) {
                return collect($result['data'])->map(fn($bank) => [
                    'bank_name' => $bank['name'] ?? $bank['bank_name'] ?? '',
                    'bank_code' => $bank['code'] ?? $bank['bank_code'] ?? '',
                ])->values()->all();
            }

            Log::warning('Flutterwave bank list returned unsuccessful or empty response', [
                'result' => $result,
            ]);

            return null;
        } catch (\Exception $e) {
            Log::warning('Failed to fetch bank list from Flutterwave', [
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }
}
