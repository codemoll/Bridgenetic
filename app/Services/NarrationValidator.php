<?php

namespace App\Services;

use App\DTOs\ValidationResult;
use App\Models\AuditLog;
use App\Models\NarrationBlacklist;
use Illuminate\Support\Facades\Log;

class NarrationValidator
{
    /**
     * Validate a narration string against all rules.
     *
     * Returns a ValidationResult indicating pass/fail with matched rule and category.
     */
    public function validate(string $narration, ?int $merchantId = null): ValidationResult
    {
        // Check length constraints first
        $result = $this->checkLength($narration);
        if ($result !== null) {
            $validationResult = ValidationResult::fail('length', 'format', $result);
            $this->logRejection($merchantId, $narration, $validationResult);
            return $validationResult;
        }

        // Check character set
        $result = $this->checkCharacterSet($narration);
        if ($result !== null) {
            $validationResult = ValidationResult::fail('character_set', 'format', $result);
            $this->logRejection($merchantId, $narration, $validationResult);
            return $validationResult;
        }

        // Check blacklist
        $result = $this->checkBlacklist($narration);
        if ($result !== null) {
            $validationResult = ValidationResult::fail('blacklist', 'blacklist', $result);
            $this->logRejection($merchantId, $narration, $validationResult);
            return $validationResult;
        }

        // Check institution names
        $result = $this->checkInstitutionNames($narration);
        if ($result !== null) {
            $validationResult = ValidationResult::fail('institution_name', $result['category'], $result['message']);
            $this->logRejection($merchantId, $narration, $validationResult);
            return $validationResult;
        }

        // Check fraud patterns
        $result = $this->checkFraudPatterns($narration);
        if ($result !== null) {
            $validationResult = ValidationResult::fail('fraud_pattern', 'fraud', $result);
            $this->logRejection($merchantId, $narration, $validationResult);
            return $validationResult;
        }

        return ValidationResult::pass();
    }

    /**
     * Check narration length: min 3, max 50 characters.
     */
    protected function checkLength(string $narration): ?string
    {
        $length = mb_strlen($narration);

        if ($length < 3) {
            return 'Narration must be at least 3 characters long.';
        }

        if ($length > 50) {
            return 'Narration must not exceed 50 characters.';
        }

        return null;
    }

    /**
     * Check character set: only alphanumeric, spaces, hyphens, apostrophes.
     */
    protected function checkCharacterSet(string $narration): ?string
    {
        if (!preg_match("/^[a-zA-Z0-9 \\-']+$/", $narration)) {
            return 'Narration contains invalid characters. Only alphanumeric characters, spaces, hyphens, and apostrophes are allowed.';
        }

        return null;
    }

    /**
     * Check blacklist: case-insensitive WHOLE WORD match against narration_blacklist
     * table entries where is_active = true and category = 'blacklist'.
     */
    protected function checkBlacklist(string $narration): ?string
    {
        $blacklistEntries = NarrationBlacklist::active()
            ->ofCategory('blacklist')
            ->pluck('word');

        $narrationLower = mb_strtolower($narration);

        foreach ($blacklistEntries as $word) {
            $wordLower = mb_strtolower($word);
            // Use word boundary regex to match whole words only
            // e.g., "SON" should NOT match "samson" but SHOULD match "son" or "my son"
            if (preg_match('/\b' . preg_quote($wordLower, '/') . '\b/i', $narrationLower)) {
                return "Narration contains a prohibited word: '{$word}'.";
            }
        }

        return null;
    }

    /**
     * Check institution names: case-insensitive WHOLE WORD match against entries
     * with categories 'bank', 'institution', 'government'.
     */
    protected function checkInstitutionNames(string $narration): ?array
    {
        $categories = ['bank', 'institution', 'government'];

        $entries = NarrationBlacklist::active()
            ->whereIn('category', $categories)
            ->get(['word', 'category']);

        $narrationLower = mb_strtolower($narration);

        foreach ($entries as $entry) {
            $wordLower = mb_strtolower($entry->word);
            // Use word boundary regex to match whole words only
            // e.g., "SON" should NOT match "samson", "GTB" should NOT match "agtbank"
            if (preg_match('/\b' . preg_quote($wordLower, '/') . '\b/i', $narrationLower)) {
                $categoryLabel = match ($entry->category) {
                    'bank' => 'bank',
                    'institution' => 'financial institution',
                    'government' => 'government agency',
                    default => $entry->category,
                };

                return [
                    'category' => $entry->category,
                    'message' => "Narration contains a prohibited {$categoryLabel} name: '{$entry->word}'.",
                ];
            }
        }

        return null;
    }

    /**
     * Check fraud patterns: detect personal name + institutional keyword combos,
     * all-numeric narrations.
     */
    protected function checkFraudPatterns(string $narration): ?string
    {
        // Check for all-numeric narrations
        if (preg_match('/^\d+$/', $narration)) {
            return 'Narration cannot be composed entirely of numeric characters.';
        }

        // Check for fraud pattern entries in the database
        $fraudPatterns = NarrationBlacklist::active()
            ->ofCategory('fraud_pattern')
            ->pluck('word');

        $narrationLower = mb_strtolower($narration);

        foreach ($fraudPatterns as $pattern) {
            $patternLower = mb_strtolower($pattern);
            if (preg_match('/\b' . preg_quote($patternLower, '/') . '\b/i', $narrationLower)) {
                return "Narration matches a prohibited fraud pattern: '{$pattern}'.";
            }
        }

        // Check for personal name + institutional keyword combos
        // Pattern: a name-like word followed by institutional keywords
        $institutionalKeywords = [
            'bank', 'finance', 'financial', 'investment', 'insurance',
            'pension', 'securities', 'capital', 'trust', 'fund',
            'commission', 'authority', 'agency', 'ministry', 'bureau',
            'corporation', 'limited', 'plc', 'ltd',
        ];

        // Detect pattern: word(s) that look like a personal name + institutional keyword
        $words = preg_split('/\s+/', $narrationLower);
        if (count($words) >= 2) {
            $lastWord = end($words);
            $secondLastWord = prev($words);

            foreach ($institutionalKeywords as $keyword) {
                if ($lastWord === $keyword || $secondLastWord === $keyword) {
                    // Check if the preceding words look like a personal name (alphabetic only)
                    $nameWords = array_slice($words, 0, -1);
                    $hasNameLikeWord = false;
                    foreach ($nameWords as $word) {
                        if (preg_match('/^[a-z]{2,}$/', $word) && !in_array($word, $institutionalKeywords)) {
                            $hasNameLikeWord = true;
                            break;
                        }
                    }

                    if ($hasNameLikeWord) {
                        return "Narration appears to combine a personal name with an institutional keyword ('{$keyword}').";
                    }
                }
            }
        }

        return null;
    }

    /**
     * Log rejected narrations to audit trail.
     */
    protected function logRejection(?int $merchantId, string $narration, ValidationResult $result): void
    {
        try {
            AuditLog::create([
                'auditable_type' => 'narration_validation',
                'auditable_id' => $merchantId ?? 0,
                'user_type' => 'merchant',
                'user_id' => $merchantId,
                'action' => 'narration_rejected',
                'old_values' => null,
                'new_values' => [
                    'narration' => $narration,
                    'matched_rule' => $result->failedRule,
                    'category' => $result->category,
                    'message' => $result->message,
                    'timestamp' => now()->toIso8601String(),
                ],
                'ip_address' => request()->ip(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Failed to log narration rejection to audit trail', [
                'merchant_id' => $merchantId,
                'narration' => $narration,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
