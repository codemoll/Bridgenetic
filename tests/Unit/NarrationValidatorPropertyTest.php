<?php

namespace Tests\Unit;

use App\DTOs\ValidationResult;
use App\Models\NarrationBlacklist;
use App\Services\NarrationValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * Feature: flutterwave-payment-infrastructure, Property 1: Narration Validation — Invalid Narrations Rejected
 *
 * For any narration string that violates at least one validation rule (contains a blacklisted word
 * case-insensitively, contains a bank/institution/government name, matches a fraud pattern, exceeds
 * 50 characters, is shorter than 3 characters, or contains characters outside
 * alphanumeric/spaces/hyphens/apostrophes), the NarrationValidator SHALL reject it and return the
 * matched rule category.
 *
 * Validates: Requirements 4.1, 4.2, 4.3, 4.4
 */
#[Group('property-tests')]
#[Group('flutterwave-payment-infrastructure')]
#[Group('Property1-NarrationValidationInvalidNarrationsRejected')]
class NarrationValidatorPropertyTest extends TestCase
{
    use RefreshDatabase;

    private NarrationValidator $validator;

    /** Blacklisted words seeded into the database. */
    private array $blacklistWords = ['scam', 'fraud', 'ponzi', 'yahoo', 'hack'];

    /** Bank names seeded into the database. */
    private array $bankNames = ['GTBank', 'Access Bank', 'First Bank', 'UBA', 'Zenith Bank', 'Kuda'];

    /** Institution names seeded into the database. */
    private array $institutionNames = ['CBN', 'NDIC', 'PENCOM', 'NAICOM'];

    /** Government agency names seeded into the database. */
    private array $governmentNames = ['EFCC', 'FIRS', 'ICPC', 'NIMC'];

    /** Fraud pattern words seeded into the database. */
    private array $fraudPatternWords = ['investment', 'forex', 'crypto', 'lottery', 'gambling'];

    /** Invalid characters not allowed in narrations. */
    private array $invalidChars = ['@', '#', '$', '%', '^', '&', '*', '(', ')', '!', '~', '`', '+', '=', '{', '}', '[', ']', '|', '\\', '<', '>', '/', '.', ',', ';', ':', '"', '_'];

    /** Personal names for fraud pattern combo generation. */
    private array $personalNames = ['John', 'Chidi', 'Amaka', 'Tunde', 'Bola', 'Emeka', 'Ngozi', 'Femi', 'Yemi', 'Kola'];

    /** Institutional keywords that trigger fraud pattern detection (not in DB as fraud_pattern entries). */
    private array $safeInstitutionalKeywords = ['finance', 'insurance', 'pension', 'capital', 'trust', 'fund'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new NarrationValidator();
        $this->seedBlacklistData();
    }

    /**
     * Seed the narration_blacklist table with test data for all categories.
     */
    private function seedBlacklistData(): void
    {
        $entries = [];

        foreach ($this->blacklistWords as $word) {
            $entries[] = ['word' => $word, 'category' => 'blacklist', 'is_active' => true];
        }
        foreach ($this->bankNames as $word) {
            $entries[] = ['word' => $word, 'category' => 'bank', 'is_active' => true];
        }
        foreach ($this->institutionNames as $word) {
            $entries[] = ['word' => $word, 'category' => 'institution', 'is_active' => true];
        }
        foreach ($this->governmentNames as $word) {
            $entries[] = ['word' => $word, 'category' => 'government', 'is_active' => true];
        }
        foreach ($this->fraudPatternWords as $word) {
            $entries[] = ['word' => $word, 'category' => 'fraud_pattern', 'is_active' => true];
        }

        foreach ($entries as $entry) {
            NarrationBlacklist::create($entry);
        }
    }

    // ─── Generator Methods ───────────────────────────────────────────────

    /**
     * Generate a narration that is too short (< 3 characters).
     */
    private function generateTooShort(): array
    {
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $len = mt_rand(0, 2);
        $str = '';
        for ($i = 0; $i < $len; $i++) {
            $str .= $chars[mt_rand(0, strlen($chars) - 1)];
        }
        return ['narration' => $str, 'rule' => 'length', 'category' => 'format'];
    }

    /**
     * Generate a narration that is too long (> 50 characters).
     */
    private function generateTooLong(): array
    {
        $len = mt_rand(51, 100);
        $validChars = 'abcdefghijklmnopqrstuvwxyz ';
        $str = '';
        for ($i = 0; $i < $len; $i++) {
            $str .= $validChars[mt_rand(0, strlen($validChars) - 1)];
        }
        // Ensure starts/ends with a letter (not space)
        $str = 'a' . substr($str, 1, -1) . 'z';
        return ['narration' => $str, 'rule' => 'length', 'category' => 'format'];
    }

    /**
     * Generate a narration with invalid characters.
     */
    private function generateInvalidChars(): array
    {
        $baseLen = mt_rand(3, 10);
        $base = '';
        for ($i = 0; $i < $baseLen; $i++) {
            $base .= chr(mt_rand(97, 122)); // lowercase letters
        }
        // Insert an invalid character at a random position
        $invalidChar = $this->invalidChars[mt_rand(0, count($this->invalidChars) - 1)];
        $pos = mt_rand(1, strlen($base) - 1);
        $str = substr($base, 0, $pos) . $invalidChar . substr($base, $pos);
        return ['narration' => $str, 'rule' => 'character_set', 'category' => 'format'];
    }

    /**
     * Generate a narration containing a blacklisted word.
     */
    private function generateWithBlacklistWord(): array
    {
        $word = $this->blacklistWords[mt_rand(0, count($this->blacklistWords) - 1)];
        $prefixes = ['My ', 'The ', 'Big ', 'New ', 'Old '];
        $suffixes = [' Shop', ' Store', ' Place', ' Hub', ' Zone'];
        $prefix = $prefixes[mt_rand(0, count($prefixes) - 1)];
        $suffix = $suffixes[mt_rand(0, count($suffixes) - 1)];

        // Randomize case of the blacklisted word
        $variants = [$word, strtoupper($word), ucfirst($word)];
        $variant = $variants[mt_rand(0, 2)];

        return ['narration' => $prefix . $variant . $suffix, 'rule' => 'blacklist', 'category' => 'blacklist'];
    }

    /**
     * Generate a narration containing a bank name.
     */
    private function generateWithBankName(): array
    {
        $bank = $this->bankNames[mt_rand(0, count($this->bankNames) - 1)];
        $suffixes = [' Savings', ' Account', ' Office', ' Branch', ' Pay'];
        $suffix = $suffixes[mt_rand(0, count($suffixes) - 1)];

        // Randomize case
        $variants = [$bank, strtolower($bank), strtoupper($bank)];
        $variant = $variants[mt_rand(0, 2)];

        return ['narration' => $variant . $suffix, 'rule' => 'institution_name', 'category' => 'bank'];
    }

    /**
     * Generate a narration containing an institution name.
     */
    private function generateWithInstitutionName(): array
    {
        $inst = $this->institutionNames[mt_rand(0, count($this->institutionNames) - 1)];
        $suffixes = [' Office', ' Account', ' Dept', ' Unit'];
        $suffix = $suffixes[mt_rand(0, count($suffixes) - 1)];

        $variants = [$inst, strtolower($inst)];
        $variant = $variants[mt_rand(0, 1)];

        return ['narration' => $variant . $suffix, 'rule' => 'institution_name', 'category' => 'institution'];
    }

    /**
     * Generate a narration containing a government agency name.
     */
    private function generateWithGovernmentName(): array
    {
        $agency = $this->governmentNames[mt_rand(0, count($this->governmentNames) - 1)];
        $suffixes = [' Office', ' Dept', ' Unit', ' Team'];
        $suffix = $suffixes[mt_rand(0, count($suffixes) - 1)];

        $variants = [$agency, strtolower($agency)];
        $variant = $variants[mt_rand(0, 1)];

        return ['narration' => $variant . $suffix, 'rule' => 'institution_name', 'category' => 'government'];
    }

    /**
     * Generate an all-numeric narration (fraud pattern).
     */
    private function generateAllNumeric(): array
    {
        $len = mt_rand(3, 15);
        $numStr = '';
        for ($i = 0; $i < $len; $i++) {
            $numStr .= mt_rand(0, 9);
        }
        return ['narration' => $numStr, 'rule' => 'fraud_pattern', 'category' => 'fraud'];
    }

    /**
     * Generate a personal name + institutional keyword combo (fraud pattern).
     */
    private function generateNameWithInstitutionalKeyword(): array
    {
        $name = $this->personalNames[mt_rand(0, count($this->personalNames) - 1)];
        $keyword = $this->safeInstitutionalKeywords[mt_rand(0, count($this->safeInstitutionalKeywords) - 1)];

        return ['narration' => $name . ' ' . $keyword, 'rule' => 'fraud_pattern', 'category' => 'fraud'];
    }

    /**
     * Generate a narration containing a fraud pattern word from the database.
     */
    private function generateWithFraudPatternWord(): array
    {
        $pattern = $this->fraudPatternWords[mt_rand(0, count($this->fraudPatternWords) - 1)];
        $prefixes = ['My ', 'The ', 'Big '];
        $suffixes = [' Hub', ' Zone', ' Pro'];
        $prefix = $prefixes[mt_rand(0, count($prefixes) - 1)];
        $suffix = $suffixes[mt_rand(0, count($suffixes) - 1)];

        // Randomize case
        $variants = [$pattern, ucfirst($pattern), strtoupper($pattern)];
        $variant = $variants[mt_rand(0, 2)];

        return ['narration' => $prefix . $variant . $suffix, 'rule' => 'fraud_pattern', 'category' => 'fraud'];
    }

    // ─── Property Test ───────────────────────────────────────────────────

    /**
     * Property 1: Any narration that violates at least one validation rule SHALL be rejected
     * and return the matched rule category.
     *
     * Generates 120+ invalid narrations across all violation categories and asserts each is
     * rejected with the correct rule and category.
     *
     * **Validates: Requirements 4.1, 4.2, 4.3, 4.4**
     */
    public function test_property_invalid_narrations_are_rejected(): void
    {
        $generators = [
            ['method' => 'generateTooShort', 'count' => 15],
            ['method' => 'generateTooLong', 'count' => 15],
            ['method' => 'generateInvalidChars', 'count' => 20],
            ['method' => 'generateWithBlacklistWord', 'count' => 15],
            ['method' => 'generateWithBankName', 'count' => 12],
            ['method' => 'generateWithInstitutionName', 'count' => 10],
            ['method' => 'generateWithGovernmentName', 'count' => 10],
            ['method' => 'generateAllNumeric', 'count' => 10],
            ['method' => 'generateNameWithInstitutionalKeyword', 'count' => 10],
            ['method' => 'generateWithFraudPatternWord', 'count' => 13],
        ];

        $totalCases = 0;
        $failures = [];

        foreach ($generators as $gen) {
            $method = $gen['method'];
            $count = $gen['count'];

            for ($i = 0; $i < $count; $i++) {
                $totalCases++;
                $testCase = $this->$method();
                $narration = $testCase['narration'];
                $expectedRule = $testCase['rule'];
                $expectedCategory = $testCase['category'];

                $result = $this->validator->validate($narration);

                if ($result->passed) {
                    $failures[] = [
                        'narration' => $narration,
                        'expected_rule' => $expectedRule,
                        'expected_category' => $expectedCategory,
                        'error' => 'Expected REJECTION but got PASS',
                    ];
                    continue;
                }

                if ($result->failedRule !== $expectedRule) {
                    $failures[] = [
                        'narration' => $narration,
                        'expected_rule' => $expectedRule,
                        'actual_rule' => $result->failedRule,
                        'expected_category' => $expectedCategory,
                        'actual_category' => $result->category,
                        'error' => "Wrong rule: expected '{$expectedRule}', got '{$result->failedRule}'",
                    ];
                    continue;
                }

                if ($result->category !== $expectedCategory) {
                    $failures[] = [
                        'narration' => $narration,
                        'expected_rule' => $expectedRule,
                        'expected_category' => $expectedCategory,
                        'actual_category' => $result->category,
                        'error' => "Wrong category: expected '{$expectedCategory}', got '{$result->category}'",
                    ];
                    continue;
                }

                // Verify message is present and non-empty
                $this->assertNotNull($result->message);
                $this->assertNotEmpty($result->message);
            }
        }

        // Assert minimum case count
        $this->assertGreaterThanOrEqual(100, $totalCases, 'Must generate at least 100 test cases.');

        // Report all failures at once for better debugging
        $this->assertEmpty(
            $failures,
            "Property violated: " . count($failures) . " of {$totalCases} invalid narrations failed assertion.\n"
            . "Failures:\n" . implode("\n", array_map(
                fn ($f) => "  - narration='" . ($f['narration'] ?? '') . "' | " . ($f['error'] ?? ''),
                array_slice($failures, 0, 10) // Show first 10 failures
            ))
        );
    }

    /**
     * Property 1 (too short): Narrations shorter than 3 characters are always rejected.
     *
     * **Validates: Requirements 4.4**
     */
    public function test_too_short_narrations_always_rejected(): void
    {
        $iterations = 20;
        $failures = [];

        for ($i = 0; $i < $iterations; $i++) {
            $testCase = $this->generateTooShort();
            $result = $this->validator->validate($testCase['narration']);

            if ($result->passed || $result->failedRule !== 'length' || $result->category !== 'format') {
                $failures[] = $testCase['narration'];
            }
        }

        $this->assertEmpty($failures, "Too-short narrations that were not properly rejected: " . implode(', ', array_map(fn ($n) => "'{$n}'", $failures)));
    }

    /**
     * Property 1 (too long): Narrations longer than 50 characters are always rejected.
     *
     * **Validates: Requirements 4.4**
     */
    public function test_too_long_narrations_always_rejected(): void
    {
        $iterations = 20;
        $failures = [];

        for ($i = 0; $i < $iterations; $i++) {
            $testCase = $this->generateTooLong();
            $result = $this->validator->validate($testCase['narration']);

            if ($result->passed || $result->failedRule !== 'length' || $result->category !== 'format') {
                $failures[] = $testCase['narration'];
            }
        }

        $this->assertEmpty($failures, "Too-long narrations that were not properly rejected: " . count($failures) . " failures");
    }

    /**
     * Property 1 (invalid chars): Narrations with invalid characters are always rejected.
     *
     * **Validates: Requirements 4.4**
     */
    public function test_invalid_character_narrations_always_rejected(): void
    {
        $iterations = 20;
        $failures = [];

        for ($i = 0; $i < $iterations; $i++) {
            $testCase = $this->generateInvalidChars();
            $result = $this->validator->validate($testCase['narration']);

            if ($result->passed || $result->failedRule !== 'character_set' || $result->category !== 'format') {
                $failures[] = "'{$testCase['narration']}' (rule={$result->failedRule}, cat={$result->category})";
            }
        }

        $this->assertEmpty($failures, "Invalid-char narrations not properly rejected:\n" . implode("\n", $failures));
    }

    /**
     * Property 1 (blacklist): Narrations containing blacklisted words are always rejected.
     *
     * **Validates: Requirements 4.1**
     */
    public function test_blacklisted_word_narrations_always_rejected(): void
    {
        $iterations = 20;
        $failures = [];

        for ($i = 0; $i < $iterations; $i++) {
            $testCase = $this->generateWithBlacklistWord();
            $result = $this->validator->validate($testCase['narration']);

            if ($result->passed || $result->failedRule !== 'blacklist' || $result->category !== 'blacklist') {
                $failures[] = "'{$testCase['narration']}' (passed={$result->passed}, rule={$result->failedRule}, cat={$result->category})";
            }
        }

        $this->assertEmpty($failures, "Blacklisted narrations not properly rejected:\n" . implode("\n", $failures));
    }

    /**
     * Property 1 (institution names): Narrations containing institution names are always rejected.
     *
     * **Validates: Requirements 4.2**
     */
    public function test_institution_name_narrations_always_rejected(): void
    {
        $iterations = 20;
        $failures = [];

        for ($i = 0; $i < $iterations; $i++) {
            // Mix bank, institution, and government names
            $generators = ['generateWithBankName', 'generateWithInstitutionName', 'generateWithGovernmentName'];
            $method = $generators[mt_rand(0, 2)];
            $testCase = $this->$method();
            $result = $this->validator->validate($testCase['narration']);

            if ($result->passed || $result->failedRule !== 'institution_name') {
                $failures[] = "'{$testCase['narration']}' (passed={$result->passed}, rule={$result->failedRule}, cat={$result->category})";
            }
        }

        $this->assertEmpty($failures, "Institution-name narrations not properly rejected:\n" . implode("\n", $failures));
    }

    /**
     * Property 1 (fraud patterns): Narrations matching fraud patterns are always rejected.
     *
     * **Validates: Requirements 4.3**
     */
    public function test_fraud_pattern_narrations_always_rejected(): void
    {
        $iterations = 20;
        $failures = [];

        for ($i = 0; $i < $iterations; $i++) {
            // Mix all-numeric, name+keyword, and DB fraud patterns
            $generators = ['generateAllNumeric', 'generateNameWithInstitutionalKeyword', 'generateWithFraudPatternWord'];
            $method = $generators[mt_rand(0, 2)];
            $testCase = $this->$method();
            $result = $this->validator->validate($testCase['narration']);

            if ($result->passed || $result->failedRule !== 'fraud_pattern' || $result->category !== 'fraud') {
                $failures[] = "'{$testCase['narration']}' (passed={$result->passed}, rule={$result->failedRule}, cat={$result->category})";
            }
        }

        $this->assertEmpty($failures, "Fraud-pattern narrations not properly rejected:\n" . implode("\n", $failures));
    }
}
