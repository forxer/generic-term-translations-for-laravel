<?php

declare(strict_types=1);

namespace Tests\Publisher20;

use GenericTermTranslations\Tools\Publisher20\FilesBuilder;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class FilesBuilderTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/publisher-20-builder-'.uniqid('', true);

        mkdir($this->root, recursive: true);
    }

    protected function tearDown(): void
    {
        $this->delete($this->root);
    }

    public function test_it_generates_one_source_per_domain_with_the_same_keys_and_order(): void
    {
        $this->writeSource('misc', ['yes' => 'yes', 'all' => 'all']);
        $this->writeSource('action', ['add' => 'Add']);
        $this->writeLocale('en', ['yes' => 'yes', 'all' => 'all', 'add' => 'Add']);

        $files = (new FilesBuilder($this->root))->build();

        $this->assertArrayHasKey('source/publisher-20/action.php', $files);
        $this->assertArrayHasKey('source/publisher-20/misc.php', $files);
        $this->assertSame(['yes' => 'yes', 'all' => 'all'], $this->evaluate($files['source/publisher-20/misc.php']));
    }

    public function test_it_suffixes_every_feminine_key_in_the_generated_sources(): void
    {
        $this->writeSource('misc', ['all' => 'all', 'all_fem' => 'all']);
        $this->writeLocale('en', ['all' => 'all', 'all_fem' => 'all']);

        $files = (new FilesBuilder($this->root))->build();

        $this->assertSame(
            ['all' => 'all', 'all_fem' => 'all (feminine)'],
            $this->evaluate($files['source/publisher-20/misc.php'])
        );
    }

    public function test_it_maps_each_generated_source_value_to_the_locale_translation(): void
    {
        $this->writeSource('misc', ['all' => 'all', 'all_fem' => 'all']);
        $this->writeLocale('en', ['all' => 'all', 'all_fem' => 'all']);
        $this->writeLocale('fr', ['all' => 'tous', 'all_fem' => 'toutes']);

        $files = (new FilesBuilder($this->root))->build();

        $this->assertSame(
            ['all' => 'tous', 'all (feminine)' => 'toutes'],
            json_decode($files['locales/fr/default.json'], true)
        );
        $this->assertSame(
            ['all' => 'all', 'all (feminine)' => 'all'],
            json_decode($files['locales/en/default.json'], true)
        );
    }

    public function test_it_lists_every_domain_in_the_manifest(): void
    {
        $this->writeSource('misc', ['yes' => 'yes']);
        $this->writeSource('action', ['add' => 'Add']);
        $this->writeLocale('en', ['yes' => 'yes', 'add' => 'Add']);

        $files = (new FilesBuilder($this->root))->build();

        $this->assertSame(
            [
                '$schema' => FilesBuilder::SCHEMA,
                'plugins' => [[
                    'files' => [
                        ['source' => 'publisher-20/action.php', 'target' => '{locale}/action.php'],
                        ['source' => 'publisher-20/misc.php', 'target' => '{locale}/misc.php'],
                    ],
                ]],
            ],
            json_decode($files['laravel_lang.json'], true)
        );
    }

    public function test_it_fails_when_two_keys_share_a_source_value_with_different_translations(): void
    {
        $this->writeSource('action', ['search' => 'Search']);
        $this->writeSource('placeholder', ['search_placeholder' => 'Search']);
        $this->writeLocale('fr', ['search' => 'Rechercher', 'search_placeholder' => 'Rechercher…']);

        try {
            (new FilesBuilder($this->root))->build();
        } catch (RuntimeException $exception) {
            foreach (['"Search"', '"fr"', '"search"', '"search_placeholder"'] as $expected) {
                $this->assertStringContainsString($expected, $exception->getMessage());
            }

            return;
        }

        $this->fail('A source value translated two different ways must stop the generator.');
    }

    public function test_it_accepts_a_shared_source_value_translated_identically(): void
    {
        $this->writeSource('action', ['search' => 'Search']);
        $this->writeSource('placeholder', ['search_placeholder' => 'Search']);
        $this->writeLocale('fr', ['search' => 'Rechercher', 'search_placeholder' => 'Rechercher']);

        $files = (new FilesBuilder($this->root))->build();

        $this->assertSame(['Search' => 'Rechercher'], json_decode($files['locales/fr/default.json'], true));
    }

    public function test_it_skips_keys_missing_from_a_locale(): void
    {
        $this->writeSource('misc', ['yes' => 'yes', 'no' => 'no']);
        $this->writeLocale('fr', ['no' => 'non']);

        $files = (new FilesBuilder($this->root))->build();

        $this->assertSame(['no' => 'non'], json_decode($files['locales/fr/default.json'], true));
    }

    public function test_it_keeps_apostrophes_and_backslashes_in_the_generated_sources(): void
    {
        $this->writeSource('misc', ['dont' => "Don't", 'path' => 'C:\\temp']);
        $this->writeLocale('en', ['dont' => "Don't", 'path' => 'C:\\temp']);

        $files = (new FilesBuilder($this->root))->build();

        $this->assertSame(
            ['dont' => "Don't", 'path' => 'C:\\temp'],
            $this->evaluate($files['source/publisher-20/misc.php'])
        );
    }

    public function test_it_reports_generated_files_left_over_from_a_removed_domain(): void
    {
        $this->writeSource('misc', ['yes' => 'yes']);
        $this->writeLocale('en', ['yes' => 'yes']);
        $this->writeFile('source/publisher-20/misc.php', '<?php return [];');
        $this->writeFile('source/publisher-20/old.php', '<?php return [];');
        $this->writeFile('locales/en/default.json', '{}');
        $this->writeFile('locales/de/default.json', '{}');

        $stray = (new FilesBuilder($this->root))->strayFiles();

        $this->assertSame(['locales/de/default.json', 'source/publisher-20/old.php'], $stray);
    }

    /**
     * @return array<array-key,mixed>
     */
    private function evaluate(string $phpSource): array
    {
        $path = $this->root.'/evaluated-'.uniqid('', true).'.php';

        file_put_contents($path, $phpSource);

        return require $path;
    }

    /**
     * @param  array<string,string>  $terms
     */
    private function writeSource(string $name, array $terms): void
    {
        $this->writeFile('source/'.$name.'.php', '<?php return '.var_export($terms, true).';');
    }

    /**
     * @param  array<string,string>  $terms
     */
    private function writeLocale(string $locale, array $terms): void
    {
        $this->writeFile(
            'locales/'.$locale.'/php.json',
            (string) json_encode($terms, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
    }

    private function writeFile(string $relativePath, string $contents): void
    {
        $path = $this->root.'/'.$relativePath;

        if (! is_dir(\dirname($path))) {
            mkdir(\dirname($path), recursive: true);
        }

        file_put_contents($path, $contents);
    }

    private function delete(string $path): void
    {
        if (! is_dir($path)) {
            unlink($path);

            return;
        }

        foreach (glob($path.'/*') ?: [] as $child) {
            $this->delete($child);
        }

        rmdir($path);
    }
}
