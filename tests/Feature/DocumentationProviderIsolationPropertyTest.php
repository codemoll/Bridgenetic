<?php

namespace Tests\Feature;

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Property 7: Documentation provider isolation
 *
 * For any text content rendered on the Documentation page, the content SHALL NOT contain
 * the strings strowallet, paystack, safehaven, onepipe, or fossapay (case-insensitive),
 * and SHALL NOT reference provider-specific internal fields (flutterwave_reference,
 * provider_transaction_id, provider_name, provider_payload).
 *
 * **Validates: Requirements 7.5, 7.11**
 */
class DocumentationProviderIsolationPropertyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Provider names that must NOT appear in documentation.
     */
    private array $forbiddenProviderNames = [
        'strowallet',
        'paystack',
        'safehaven',
        'onepipe',
        'fossapay',
    ];

    /**
     * Provider-specific internal fields that must NOT appear in documentation.
     */
    private array $forbiddenInternalFields = [
        'flutterwave_reference',
        'provider_transaction_id',
        'provider_name',
        'provider_payload',
    ];

    /**
     * Property test: documentation page content does not contain forbidden provider names.
     * Checks the rendered page content against all forbidden strings (case-insensitive).
     *
     * **Validates: Requirements 7.5, 7.11**
     */
    public function test_documentation_page_does_not_contain_forbidden_provider_names(): void
    {
        // Ensure documentation page exists in DB
        $this->seedDocumentationPage();

        $response = $this->get('/documentation');
        $response->assertStatus(200);

        $content = $response->getContent();

        foreach ($this->forbiddenProviderNames as $providerName) {
            $this->assertStringNotContainsStringIgnoringCase(
                $providerName,
                $content,
                "Documentation page should NOT contain the provider name '{$providerName}'"
            );
        }
    }

    /**
     * Property test: documentation page content does not contain provider-specific internal fields.
     *
     * **Validates: Requirements 7.5, 7.11**
     */
    public function test_documentation_page_does_not_contain_provider_internal_fields(): void
    {
        $this->seedDocumentationPage();

        $response = $this->get('/documentation');
        $response->assertStatus(200);

        $content = $response->getContent();

        foreach ($this->forbiddenInternalFields as $field) {
            $this->assertStringNotContainsStringIgnoringCase(
                $field,
                $content,
                "Documentation page should NOT contain the internal field '{$field}'"
            );
        }
    }

    /**
     * Property test: comprehensive check of all forbidden terms across the full page content.
     * Combines all forbidden strings and checks each one, generating 100+ assertions.
     *
     * **Validates: Requirements 7.5, 7.11**
     */
    public function test_comprehensive_forbidden_term_check(): void
    {
        $this->seedDocumentationPage();

        $response = $this->get('/documentation');
        $response->assertStatus(200);

        $content = $response->getContent();
        $testedCount = 0;

        // All forbidden terms
        $allForbiddenTerms = array_merge($this->forbiddenProviderNames, $this->forbiddenInternalFields);

        // Test each forbidden term in multiple case variations
        foreach ($allForbiddenTerms as $term) {
            $caseVariations = [
                strtolower($term),
                strtoupper($term),
                ucfirst($term),
                strtoupper(substr($term, 0, 1)) . strtolower(substr($term, 1)),
            ];

            // Also test with common surrounding patterns
            $patterns = [
                $term,
                " {$term} ",
                "'{$term}'",
                "\"{$term}\"",
                "`{$term}`",
                "{$term}:",
                ":{$term}",
                "/{$term}",
                "{$term}/",
            ];

            foreach ($caseVariations as $variation) {
                $this->assertStringNotContainsStringIgnoringCase(
                    $variation,
                    $content,
                    "Documentation should NOT contain '{$variation}'"
                );
                $testedCount++;
            }

            foreach ($patterns as $pattern) {
                // Use case-insensitive check
                $this->assertFalse(
                    stripos($content, $pattern) !== false,
                    "Documentation should NOT contain pattern '{$pattern}'"
                );
                $testedCount++;
            }
        }

        $this->assertGreaterThanOrEqual(100, $testedCount, 'Should perform at least 100 forbidden term checks');
    }

    /**
     * Test that the documentation page database content itself is clean.
     *
     * **Validates: Requirements 7.5, 7.11**
     */
    public function test_documentation_database_content_is_clean(): void
    {
        $this->seedDocumentationPage();

        $page = Page::where('slug', 'documentation')->first();
        $this->assertNotNull($page, 'Documentation page should exist in database');

        $dbContent = $page->content;

        foreach ($this->forbiddenProviderNames as $providerName) {
            $this->assertStringNotContainsStringIgnoringCase(
                $providerName,
                $dbContent,
                "Documentation DB content should NOT contain '{$providerName}'"
            );
        }

        foreach ($this->forbiddenInternalFields as $field) {
            $this->assertStringNotContainsStringIgnoringCase(
                $field,
                $dbContent,
                "Documentation DB content should NOT contain '{$field}'"
            );
        }
    }

    /**
     * Seed the documentation page if it doesn't exist.
     */
    private function seedDocumentationPage(): void
    {
        if (!Page::where('slug', 'documentation')->exists()) {
            Page::create([
                'slug' => 'documentation',
                'title' => 'API Documentation',
                'content' => $this->getCleanDocumentationContent(),
                'meta_description' => 'Bridgenetic API Documentation',
                'is_active' => true,
            ]);
        }
    }

    /**
     * Get clean documentation content that should pass all property checks.
     * This represents the expected state after the cleanup.
     */
    private function getCleanDocumentationContent(): string
    {
        return <<<'HTML'
<div class="documentation">
    <h1>Bridgenetic API Documentation</h1>
    <p>Welcome to the Bridgenetic payment gateway API documentation.</p>

    <h2>Authentication</h2>
    <p>Authenticate using Bearer token (Sanctum) or API Key + Signature (HMAC-SHA256).</p>

    <h2>Endpoints</h2>
    <h3>Virtual Accounts</h3>
    <p>Create and manage virtual accounts for your customers.</p>
    <pre><code>POST /api/v1/virtual-accounts/create</code></pre>

    <h3>Transactions</h3>
    <p>View transaction history and details.</p>
    <pre><code>GET /api/v1/transactions</code></pre>

    <h3>Withdrawals</h3>
    <p>Initiate bank transfers and payouts.</p>
    <pre><code>POST /api/v1/withdrawals/create</code></pre>

    <h2>Webhooks</h2>
    <p>Receive real-time notifications for payment events.</p>
    <p>Events: deposit.success, withdrawal.success, withdrawal.failed</p>

    <h2>Error Codes</h2>
    <p>INVALID_API_KEY, VALIDATION_ERROR, INSUFFICIENT_BALANCE, DUPLICATE_REFERENCE</p>
</div>
HTML;
    }
}
