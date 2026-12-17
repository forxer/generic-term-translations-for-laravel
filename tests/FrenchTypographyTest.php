<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;

/**
 * Locks the French typography rules of CLAUDE.md on every value of the French locale.
 */
class FrenchTypographyTest extends TestCase
{
    public function test_french_values_use_the_typographic_apostrophe(): void
    {
        $this->assertNoValueMatches('/\x{0027}/u', 'contain an ASCII apostrophe instead of ’ (U+2019)');
    }

    public function test_french_values_use_the_ellipsis_character(): void
    {
        $this->assertNoValueMatches('/\.\.\./u', 'contain "..." instead of … (U+2026)');
    }

    public function test_french_values_use_french_quotation_marks(): void
    {
        $this->assertNoValueMatches('/\x{0022}/u', 'contain an ASCII double quote instead of « » (U+00AB, U+00BB)');
    }

    public function test_french_values_put_a_non_breaking_space_before_high_punctuation(): void
    {
        // A `:parameter` placeholder is not punctuation: its colon is followed by a letter.
        $this->assertNoValueMatches('/ [:;!?](\s|$)/u', 'put an ordinary space instead of U+00A0 before : ; ! or ?');
    }

    private function assertNoValueMatches(string $pattern, string $problem): void
    {
        $values = json_decode((string) file_get_contents(\dirname(__DIR__).'/locales/fr/php.json'), true);

        $this->assertIsArray($values);
        $this->assertNotEmpty($values);

        $offending = array_keys(array_filter(
            $values,
            static fn (string $value): bool => preg_match($pattern, $value) === 1
        ));

        $this->assertSame([], $offending, \sprintf('These French values %s: %s.', $problem, implode(', ', $offending)));
    }
}
