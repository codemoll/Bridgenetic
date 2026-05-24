<?php

namespace App\Services;

use App\DTOs\ValidationResult;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\VirtualAccount;
use Illuminate\Support\Str;

class VirtualAccountService
{
    public function __construct(
        private ProviderManager $providerManager,
        private NarrationValidator $narrationValidator,
    ) {}

    /**
     * Simplified virtual account creation flow.
     *
     * Merchant sends: customer_name, email, phone, narration
     * System internally adds: merchant's BVN (from KYC), generates tx_ref, parses name into first/last
     * System sends to Flutterwave: email, is_permanent, bvn, tx_ref, phonenumber, firstname, lastname, narration
     * System returns to merchant: account_number, bank_name, account_name
     *
     * The merchant NEVER sees: Flutterwave secret key, internal BVN logic, provider architecture, tx_ref, flutterwave_reference.
     *
     * @param Merchant $merchant The authenticated merchant
     * @param array $data Validated request data: customer_name, email, phone, narration, customer_id (optional)
     * @return array ['success' => bool, 'data' => VirtualAccount|null, 'message' => string, 'status' => int]
     */
    public function createSimplified(Merchant $merchant, array $data): array
    {
        // Step 1: Fetch merchant's BVN from KYC record
        $bvn = $this->getMerchantBvn($merchant);

        if (!$bvn) {
            return [
                'success' => false,
                'data' => null,
                'message' => 'KYC verification required. Please complete your BVN verification.',
                'status' => 422,
            ];
        }

        // Step 2: Validate narration
        $narration = $data['narration'];
        $validationResult = $this->narrationValidator->validate($narration, $merchant->id);

        if (!$validationResult->passed) {
            return [
                'success' => false,
                'data' => null,
                'message' => $this->buildNarrationErrorMessage($validationResult),
                'status' => 422,
            ];
        }

        // Step 3: Parse customer_name into first/last name
        $nameParts = $this->parseCustomerName($data['customer_name']);

        // Step 4: Resolve or create customer record
        $customer = $this->resolveCustomer($merchant, $data);

        // Step 5: Generate unique tx_ref
        $txRef = 'BGN-' . $merchant->id . '-' . time() . '-' . Str::random(6);

        // Step 6: Construct Flutterwave payload
        $providerPayload = [
            'email' => $data['email'],
            'is_permanent' => true,
            'bvn' => $bvn,
            'tx_ref' => $txRef,
            'phonenumber' => $data['phone'],
            'firstname' => $nameParts['firstname'],
            'lastname' => $nameParts['lastname'],
            'narration' => $narration,
        ];

        // Step 7: Call Flutterwave via ProviderManager
        $result = $this->providerManager->createVirtualAccount($providerPayload);

        if (!$result['success']) {
            return [
                'success' => false,
                'data' => null,
                'message' => 'Virtual account creation failed. Please try again later.',
                'status' => 422,
            ];
        }

        $accountData = $result['data'];

        if (empty($accountData['account_number'])) {
            return [
                'success' => false,
                'data' => null,
                'message' => 'Virtual account creation failed. Please try again later.',
                'status' => 422,
            ];
        }

        // Step 8: Store virtual account linked to merchant
        $virtualAccount = VirtualAccount::create([
            'merchant_id' => $merchant->id,
            'customer_id' => $customer->id,
            'account_number' => $accountData['account_number'],
            'account_name' => $narration, // narration becomes account_name
            'bank_name' => $accountData['bank_name'] ?? '',
            'provider_reference' => $txRef, // Store OUR tx_ref (this is what Flutterwave sends back in webhooks)
            'provider_name' => 'flutterwave',
            'provider_payload' => $accountData['provider_payload'] ?? null,
            'status' => 'active',
        ]);

        return [
            'success' => true,
            'data' => $virtualAccount,
            'message' => 'Virtual account created successfully.',
            'status' => 201,
        ];
    }

    /**
     * Legacy create method for backward compatibility with customer_id-based flow.
     *
     * @param Merchant $merchant The authenticated merchant
     * @param int|string $customerId The customer ID to look up
     * @param array $data Optional data: account_name, bank, provider
     * @return array ['success' => bool, 'data' => VirtualAccount|null, 'message' => string, 'status' => int]
     */
    public function create(Merchant $merchant, $customerId, array $data = []): array
    {
        // Validate customer belongs to authenticated merchant
        $customer = Customer::where('merchant_id', $merchant->id)
            ->where('id', $customerId)
            ->first();

        if (!$customer) {
            return [
                'success' => false,
                'data' => null,
                'message' => 'Customer not found.',
                'status' => 404,
            ];
        }

        // Determine the narration (account_name)
        $narration = $data['account_name'] ?? $customer->customer_name;

        // Validate narration via NarrationValidator
        $validationResult = $this->narrationValidator->validate($narration, $merchant->id);

        if (!$validationResult->passed) {
            return [
                'success' => false,
                'data' => null,
                'message' => $this->buildNarrationErrorMessage($validationResult),
                'status' => 422,
            ];
        }

        // Assemble Flutterwave-compatible payload
        $bvn = $this->getMerchantBvn($merchant);
        $txRef = 'VA_' . date('Ymd') . '_' . Str::random(12);

        $providerPayload = [
            'email' => $customer->customer_email ?? $merchant->business_email,
            'narration' => $narration,
            'is_permanent' => true,
            'bvn' => $bvn,
            'tx_ref' => $txRef,
            'firstname' => $customer->first_name,
            'lastname' => $customer->last_name,
            'phone' => $customer->customer_phone ?? $merchant->phone ?? '',
            'account_name' => $narration,
            'first_name' => $customer->first_name,
            'last_name' => $customer->last_name,
            'date_of_birth' => $customer->date_of_birth?->format('Y-m-d') ?? '1990-01-01',
            'address' => $customer->address ?? '123 Main Street',
            'city' => $customer->city ?? 'Lagos',
            'country' => $customer->country ?? 'Nigeria',
            'bank' => $data['bank'] ?? null,
            'provider' => $data['provider'] ?? null,
        ];

        // Use ProviderManager which handles fallback ordering
        $result = $this->providerManager->createVirtualAccount($providerPayload);

        if (!$result['success']) {
            return [
                'success' => false,
                'data' => null,
                'message' => 'Virtual account creation failed. Please try again later.',
                'status' => 422,
            ];
        }

        $accountData = $result['data'];

        if (empty($accountData['account_number'])) {
            return [
                'success' => false,
                'data' => null,
                'message' => 'Virtual account creation failed. Please try again later.',
                'status' => 422,
            ];
        }

        // Store the virtual account with status 'active'
        $virtualAccount = VirtualAccount::create([
            'merchant_id' => $merchant->id,
            'customer_id' => $customer->id,
            'account_number' => $accountData['account_number'],
            'account_name' => $accountData['account_name'] ?? $narration,
            'bank_name' => $accountData['bank_name'] ?? '',
            'provider_reference' => $accountData['reference'] ?? null,
            'provider_name' => $accountData['provider_name'] ?? 'flutterwave',
            'provider_payload' => $accountData['provider_payload'] ?? null,
            'status' => 'active',
        ]);

        return [
            'success' => true,
            'data' => $virtualAccount,
            'message' => 'Virtual account created successfully.',
            'status' => 201,
        ];
    }

    /**
     * Parse customer_name into first and last name.
     */
    private function parseCustomerName(string $customerName): array
    {
        $parts = array_filter(explode(' ', trim($customerName)));
        $parts = array_values($parts);

        $firstname = $parts[0] ?? '';
        $lastname = count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : $firstname;

        return [
            'firstname' => $firstname,
            'lastname' => $lastname,
        ];
    }

    /**
     * Resolve an existing customer or auto-create one from the request data.
     * If customer_id is provided and valid, use that customer.
     * Otherwise, create a new customer record from customer_name, email, phone.
     */
    private function resolveCustomer(Merchant $merchant, array $data): Customer
    {
        // If customer_id provided, try to find existing customer
        if (!empty($data['customer_id'])) {
            $existing = Customer::where('merchant_id', $merchant->id)
                ->where('id', $data['customer_id'])
                ->first();

            if ($existing) {
                return $existing;
            }
        }

        // Auto-create customer from provided data
        return Customer::create([
            'merchant_id' => $merchant->id,
            'customer_name' => $data['customer_name'],
            'customer_email' => $data['email'],
            'customer_phone' => $data['phone'],
        ]);
    }

    /**
     * Build a descriptive error message from a failed narration validation result.
     * Includes the category of prohibited name matched.
     */
    private function buildNarrationErrorMessage(ValidationResult $result): string
    {
        return $result->message ?? "Narration validation failed: {$result->category} violation.";
    }

    /**
     * Retrieve the merchant's BVN from their KYC record.
     */
    private function getMerchantBvn(Merchant $merchant): ?string
    {
        $kyc = $merchant->kyc;

        if ($kyc && $kyc->bvn) {
            return $kyc->bvn;
        }

        return null;
    }
}
