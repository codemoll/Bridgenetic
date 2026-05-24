<?php

namespace App\Contracts;

interface PaymentProviderInterface
{
    public function name(): string;

    public function createVirtualAccount(array $data): array;

    public function verifyTransaction(array $data): array;

    public function verifyWebhook(array $payload, ?string $signature = null): bool;

    public function parseWebhookPayload(array $raw): array;

    public function isAvailable(): bool;

    /**
     * Initiate a bank transfer/payout to a recipient.
     *
     * @param array $data Transfer details (account_number, bank_code, amount, currency, reference, narration, etc.)
     * @return array Structured response: ['success' => bool, 'data' => [...], 'message' => '...']
     */
    public function initiateTransfer(array $data): array;

    /**
     * Resolve/verify a bank account number and retrieve the account holder name.
     *
     * @param string $accountNumber The bank account number to resolve
     * @param string $bankCode The bank code identifying the financial institution
     * @return array Structured response: ['success' => bool, 'data' => [...], 'message' => '...']
     */
    public function resolveBankAccount(string $accountNumber, string $bankCode): array;

    /**
     * Retrieve the list of supported banks for a given country.
     *
     * @param string|null $country ISO country code (defaults to 'NG' for Nigeria)
     * @return array Structured response: ['success' => bool, 'data' => [...], 'message' => '...']
     */
    public function getBanks(?string $country = 'NG'): array;
}
