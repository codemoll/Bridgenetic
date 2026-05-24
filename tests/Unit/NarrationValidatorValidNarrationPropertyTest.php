<?php

namespace Tests\Unit;

use App\DTOs\ValidationResult;
use App\Services\NarrationValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature: flutterwave-payment-infrastructure, Property 2: Narration Validation — Valid Narrations Accepted
 *
 * For any narration string that is between 3 and 50 characters, contains only alphanumeric
 * characters, spaces, hyphens, and apostrophes, does not contain any blacklisted word,
 * does not contain any institution name, and does not match any fraud pattern,
 * the NarrationValidator SHALL accept it.
 *
 * Validates: Requirements 4.4, 4.5
 *
 * @group property-tests
 * @group flutterwave-payment-infrastructure
 * @group Property2-NarrationValidationValidNarrationsAccepted
 */
class NarrationValidatorValidNarrationPropertyTest extends TestCase
{
    use RefreshDatabase;

    private NarrationValidator $validator;

    /**
     * Safe word components that will never trigger blacklist, institution, or fraud pattern checks.
     * These are common business/personal name fragments that are clearly safe.
     */
    private array $safeWords = [
        'shop', 'store', 'mart', 'place', 'hub', 'spot', 'zone',
        'bright', 'swift', 'cool', 'fresh', 'prime', 'mega', 'super',
        'golden', 'silver', 'royal', 'noble', 'grand', 'elite',
        'star', 'moon', 'sun', 'sky', 'ocean', 'river', 'lake',
        'tech', 'digital', 'smart', 'quick', 'fast', 'rapid',
        'green', 'blue', 'red', 'white', 'purple',
        'north', 'south', 'east', 'west',
        'food', 'wear', 'style', 'craft', 'art', 'design',
        'home', 'garden', 'kitchen', 'room', 'space',
        'joy', 'peace', 'grace', 'hope', 'love', 'care',
        'max', 'pro', 'top', 'best', 'ace', 'peak',
    ];

    /**
     * Safe first names that won't trigger fraud patterns when combined with safe words.
     */
    private array $safeNames = [
        'Ada', 'Bola', 'Chidi', 'Dayo', 'Emeka', 'Funke',
        'Gbenga', 'Hassan', 'Ife', 'James', 'Kemi', 'Lola',
        'Musa', 'Ngozi', 'Ola', 'Peter', 'Rita', 'Sola',
        'Tunde', 'Uche', 'Victor', 'Wale', 'Yemi', 'Zara',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new NarrationValidator();
    }

    /**
     * Generate a random valid narration that satisfies all constraints:
     * - 3-50 characters
     * - Only alphanumeric, spaces, hyphens, apostrophes
     * - Not in blacklist
     * - Not institution names
     * - Not fraud patterns
     */
    private function generateValidNarration(): string
    {
        $strategies = [
            [$this, 'generateSafeBusinessName'],
            [$this, 'generateSafePersonalName'],
            [$this, 'generateAlphanumericMix'],
            [$this, 'generateHyphenatedName'],
            [$this, 'generateApostropheName'],
            [$this, 'generateShortName'],
            [$this, 'generateMediumName'],
        ];

        $strategy = $strategies[array_rand($strategies)];
        return $strategy();
    }

    /**
     * Generate a safe business-style name like "Bright Shop" or "Golden Mart".
     */
    private function generateSafeBusinessName(): string
    {
        $adjective = $this->safeWords[array_rand($this->safeWords)];
        $noun = $this->safeWords[array_rand($this->safeWords)];

        return ucfirst($adjective) . ' ' . ucfirst($noun);
    }

    /**
     * Generate a safe personal name like "Ada Store" or "Chidi Mart".
     */
    private function generateSafePersonalName(): string
    {
        $firstName = $this->safeNames[array_rand($this->safeNames)];
        $suffix = $this->safeWords[array_rand($this->safeWords)];

        return $firstName . ' ' . ucfirst($suffix);
    }

    /**
     * Generate an alphanumeric mix like "Shop 42 Zone" or "Room 7 Pro".
     */
    private function generateAlphanumericMix(): string
    {
        $word1 = $this->safeWords[array_rand($this->safeWords)];
        $number = rand(1, 999);
        $word2 = $this->safeWords[array_rand($this->safeWords)];

        return ucfirst($word1) . ' ' . $number . ' ' . ucfirst($word2);
    }

    /**
     * Generate a hyphenated name like "E-Shop" or "Mega-Mart".
     */
    private function generateHyphenatedName(): string
    {
        $part1 = $this->safeWords[array_rand($this->safeWords)];
        $part2 = $this->safeWords[array_rand($this->safeWords)];

        return ucfirst($part1) . '-' . ucfirst($part2);
    }

    /**
     * Generate a name with apostrophe like "Ada's Shop" or "Bola's Mart".
     */
    private function generateApostropheName(): string
    {
        $firstName = $this->safeNames[array_rand($this->safeNames)];
        $suffix = $this->safeWords[array_rand($this->safeWords)];

        return $firstName . "'s " . ucfirst($suffix);
    }

    /**
     * Generate a short valid name (3-10 chars).
     */
    private function generateShortName(): string
    {
        $shortWords = ['Ace', 'Hub', 'Max', 'Pro', 'Top', 'Joy', 'Art', 'Sky'];
        $word = $shortWords[array_rand($shortWords)];

        // Optionally add a number
        if (rand(0, 1)) {
            $word .= ' ' . rand(1, 9);
        }

        return $word;
    }

    /**
     * Generate a medium-length name (15-40 chars).
     */
    private function generateMediumName(): string
    {
        $firstName = $this->safeNames[array_rand($this->safeNames)];
        $word1 = $this->safeWords[array_rand($this->safeWords)];
        $word2 = $this->safeWords[array_rand($this->safeWords)];

        return $firstName . ' ' . ucfirst($word1) . ' ' . ucfirst($word2);
    }

    /**
     * Property 2: Generate and validate 120+ valid narrations.
     * Each generated narration is 3-50 chars, uses only allowed characters,
     * and avoids all blacklisted words, institution names, and fraud patterns.
     *
     * **Validates: Requirements 4.4, 4.5**
     */
    public function test_property_valid_narrations_are_always_accepted(): void
    {
        $iterations = 120;
        $failures = [];

        for ($i = 0; $i < $iterations; $i++) {
            $narration = $this->generateValidNarration();

            // Verify our generator produces valid input (self-check)
            $this->assertGreaterThanOrEqual(3, mb_strlen($narration), "Generator produced too-short narration: '{$narration}'");
            $this->assertLessThanOrEqual(50, mb_strlen($narration), "Generator produced too-long narration: '{$narration}'");
            $this->assertMatchesRegularExpression("/^[a-zA-Z0-9 \\-']+$/", $narration, "Generator produced invalid chars: '{$narration}'");

            $result = $this->validator->validate($narration);

            if (!$result->passed) {
                $failures[] = [
                    'iteration' => $i,
                    'narration' => $narration,
                    'rule' => $result->failedRule,
                    'category' => $result->category,
                    'message' => $result->message,
                ];
            }
        }

        $this->assertEmpty(
            $failures,
            "Property violated: " . count($failures) . " of {$iterations} valid narrations were rejected.\n"
            . "First failure: narration='" . ($failures[0]['narration'] ?? '') . "', "
            . "rule=" . ($failures[0]['rule'] ?? '') . ", "
            . "category=" . ($failures[0]['category'] ?? '') . ", "
            . "message=" . ($failures[0]['message'] ?? '')
        );
    }

    /**
     * Property 2 (boundary): Narrations at minimum length (3 chars) are accepted.
     *
     * **Validates: Requirements 4.4, 4.5**
     */
    public function test_minimum_length_narrations_are_accepted(): void
    {
        $threeCharNarrations = ['Ace', 'Hub', 'Max', 'Pro', 'Top', 'Joy', 'Art', 'Sky', 'Zen', 'Gem'];

        foreach ($threeCharNarrations as $narration) {
            $result = $this->validator->validate($narration);

            $this->assertTrue(
                $result->passed,
                "Expected 3-char narration '{$narration}' to be accepted, but it was rejected. "
                . "Rule: {$result->failedRule}, Message: {$result->message}"
            );
        }
    }

    /**
     * Property 2 (boundary): Narrations at maximum length (50 chars) are accepted.
     *
     * **Validates: Requirements 4.4, 4.5**
     */
    public function test_maximum_length_narrations_are_accepted(): void
    {
        // Carefully constructed 50-character narrations using safe words only
        $narrations = [
            'Bright Golden Star Shop Hub Zone Mart Place Spotss', // 50 chars
            'Swift Cool Fresh Prime Mega Super Golden Silver Ro', // 50 chars
            str_repeat('abcde', 10),                              // 50 chars: "abcdeabcde..."
            'Ada Bright Swift Cool Fresh Prime Mega Super Elitx', // 50 chars
        ];

        foreach ($narrations as $narration) {
            $this->assertEquals(50, mb_strlen($narration), "Test data error: '{$narration}' is not 50 chars");
            $this->assertMatchesRegularExpression("/^[a-zA-Z0-9 \\-']+$/", $narration);

            $result = $this->validator->validate($narration);

            $this->assertTrue(
                $result->passed,
                "Expected 50-char narration '{$narration}' to be accepted, but it was rejected. "
                . "Rule: {$result->failedRule}, Message: {$result->message}"
            );
        }
    }

    /**
     * Property 2: Narrations with all allowed character types combined are accepted.
     *
     * **Validates: Requirements 4.4, 4.5**
     */
    public function test_narrations_with_all_allowed_character_types_are_accepted(): void
    {
        $narrations = [
            "Ada's E-Shop 42",
            "Chidi's Mega-Mart 2024",
            "Bola's 5-Star Shop",
            "Kemi's Top-Notch 99 Spot",
            "Dayo's Fresh-Food 7 Hub",
            "Ola's E-Craft 55 Zone",
            "Yemi's Quick-Style 3 Mart",
            "Rita's Pro-Zone 8 Mart",
        ];

        foreach ($narrations as $narration) {
            // Verify test data has all character types
            $this->assertMatchesRegularExpression('/[a-zA-Z]/', $narration, "Missing alpha");
            $this->assertMatchesRegularExpression('/[0-9]/', $narration, "Missing digit");
            $this->assertMatchesRegularExpression('/[ ]/', $narration, "Missing space");
            $this->assertMatchesRegularExpression('/[-]/', $narration, "Missing hyphen");
            $this->assertMatchesRegularExpression("/[']/", $narration, "Missing apostrophe");

            $result = $this->validator->validate($narration);

            $this->assertTrue(
                $result->passed,
                "Expected narration '{$narration}' with all valid char types to be accepted, "
                . "but it was rejected. Rule: {$result->failedRule}, Message: {$result->message}"
            );
        }
    }

    /**
     * Property 2: Diverse valid narrations across different lengths are all accepted.
     * Tests the full range from 3 to 50 characters.
     *
     * **Validates: Requirements 4.4, 4.5**
     */
    public function test_valid_narrations_across_length_spectrum_are_accepted(): void
    {
        $narrations = [
            'Ace',                                                  // 3 chars
            'Shop',                                                 // 4 chars
            'My Hub',                                               // 6 chars
            'Cool Spot',                                            // 9 chars
            'Ada Fresh Zone',                                       // 14 chars
            'Bright Star Mega Mart',                                // 21 chars
            "Chidi's Quick-Style Food Hub",                         // 28 chars
            'Golden River Lake Moon Star Ocean Sky',                // 37 chars
            'Emeka Bright Swift Cool Fresh Prime Mega Super El',    // 49 chars
            str_repeat('abcde', 10),                                // 50 chars
        ];

        foreach ($narrations as $narration) {
            $length = mb_strlen($narration);
            $this->assertGreaterThanOrEqual(3, $length);
            $this->assertLessThanOrEqual(50, $length);

            $result = $this->validator->validate($narration);

            $this->assertTrue(
                $result->passed,
                "Expected {$length}-char narration '{$narration}' to be accepted, "
                . "but it was rejected. Rule: {$result->failedRule}, Message: {$result->message}"
            );
        }
    }
}
