<?php

namespace App\Services;

use App\Contracts\PaymentProviderInterface;
use App\Models\Provider;
use App\Services\Providers\FlutterwaveProvider;
use Illuminate\Support\Facades\Log;

class ProviderManager
{
    private array $providers = [];
    private ?string $forcedProvider = null;

    public function __construct()
    {
        $this->registerProviders();
    }

    public function provider(?string $name = null): PaymentProviderInterface
    {
        $name = $name ?? $this->forcedProvider ?? $this->getDefaultProviderCode();

        if (!isset($this->providers[$name])) {
            throw new \InvalidArgumentException("Provider [{$name}] is not available");
        }

        return $this->providers[$name];
    }

    public function createVirtualAccount(array $data): array
    {
        $preferredProvider = $data['provider'] ?? null;
        $providers = $this->getOrderedProviders($preferredProvider);

        foreach ($providers as $provider) {
            if (!$provider->isAvailable()) continue;

            $result = $provider->createVirtualAccount($data);

            if ($result['success']) {
                $result['data']['provider_name'] = $provider->name();
                return $result;
            }

            Log::warning("Provider {$provider->name()} failed for virtual account creation", [
                'message' => $result['message'] ?? 'Unknown error',
            ]);
        }

        return ['success' => false, 'message' => 'All providers failed to create virtual account'];
    }

    public function verifyTransaction(string $providerName, array $data): array
    {
        return $this->provider($providerName)->verifyTransaction($data);
    }

    /**
     * Resolve/verify a bank account number via the specified (or default) provider.
     *
     * @param string $accountNumber The bank account number to resolve
     * @param string $bankCode The bank code identifying the financial institution
     * @param string|null $providerName Optional provider name (defaults to active provider)
     * @return array Structured response: ['success' => bool, 'data' => [...], 'message' => '...']
     */
    public function resolveBankAccount(string $accountNumber, string $bankCode, ?string $providerName = null): array
    {
        return $this->provider($providerName)->resolveBankAccount($accountNumber, $bankCode);
    }

    /**
     * Initiate a bank transfer/payout via the specified (or default) provider.
     *
     * @param array $data Transfer details (account_number, bank_code, amount, currency, reference, narration, etc.)
     * @param string|null $providerName Optional provider name (defaults to active provider)
     * @return array Structured response: ['success' => bool, 'data' => [...], 'message' => '...']
     */
    public function initiateTransfer(array $data, ?string $providerName = null): array
    {
        return $this->provider($providerName)->initiateTransfer($data);
    }

    public function resolveWebhookProvider(array $payload, ?string $signature = null): ?PaymentProviderInterface
    {
        foreach ($this->providers as $provider) {
            if ($provider->verifyWebhook($payload, $signature)) {
                return $provider;
            }
        }
        return null;
    }

    public function force(string $provider): self
    {
        $this->forcedProvider = $provider;
        return $this;
    }

    public function availableProviders(): array
    {
        return array_keys(array_filter($this->providers, fn($p) => $p->isAvailable()));
    }

    /**
     * Register providers from the database.
     * Falls back to config if no database records exist.
     */
    private function registerProviders(): void
    {
        try {
            $dbProviders = Provider::where('is_active', true)->get();

            if ($dbProviders->isEmpty()) {
                $this->registerFromConfig();
                return;
            }

            foreach ($dbProviders as $dbProvider) {
                $instance = $this->createProviderInstance($dbProvider);
                if ($instance) {
                    $this->providers[$dbProvider->code] = $instance;
                }
            }

            // If no providers were successfully created from DB, fall back to config
            if (empty($this->providers)) {
                $this->registerFromConfig();
            }
        } catch (\Exception $e) {
            // Database might not be available (migrations not run, etc.)
            Log::warning('Failed to load providers from database, falling back to config', [
                'error' => $e->getMessage(),
            ]);
            $this->registerFromConfig();
        }
    }

    /**
     * Create a provider instance from a database record.
     * Only Flutterwave is supported; all other provider codes return null.
     */
    private function createProviderInstance(Provider $dbProvider): ?PaymentProviderInterface
    {
        return match ($dbProvider->code) {
            'flutterwave' => new FlutterwaveProvider(
                baseUrl: $dbProvider->base_url,
                secretKey: $dbProvider->api_key,
                webhookSecretHash: $dbProvider->secret_key,
            ),
            default => null,
        };
    }

    /**
     * Fallback: register providers from config files.
     */
    private function registerFromConfig(): void
    {
        $this->providers['flutterwave'] = new FlutterwaveProvider();
    }

    /**
     * Get the default provider code from database settings or config.
     */
    private function getDefaultProviderCode(): string
    {
        return \App\Models\SystemSetting::get('default_provider', config('platform.default_provider', 'flutterwave'));
    }

    private function getOrderedProviders(?string $preferred): array
    {
        if ($preferred && isset($this->providers[$preferred])) {
            $ordered = [$this->providers[$preferred]];
            foreach ($this->providers as $name => $provider) {
                if ($name !== $preferred) $ordered[] = $provider;
            }
            return $ordered;
        }

        $default = $this->getDefaultProviderCode();
        $fallback = \App\Models\SystemSetting::get('fallback_provider', config('platform.fallback_provider', 'flutterwave'));

        $ordered = [];
        if (isset($this->providers[$default])) $ordered[] = $this->providers[$default];
        if (isset($this->providers[$fallback])) $ordered[] = $this->providers[$fallback];

        foreach ($this->providers as $name => $provider) {
            if ($name !== $default && $name !== $fallback) $ordered[] = $provider;
        }

        return $ordered;
    }
}
