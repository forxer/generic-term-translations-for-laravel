<?php

declare(strict_types=1);

namespace GenericTermTranslations\Tools\Publisher20;

use RuntimeException;

/**
 * Builds the files that laravel-lang/publisher 20 reads, from the files that version 16 reads.
 *
 * `source/*.php` and `locales/{locale}/php.json` stay the only hand-edited files, and the
 * publisher 16 plugin keeps reading them unchanged. Publisher 20 instead discovers the
 * package through `laravel_lang.json` and looks each translation up by its source value,
 * not by its key. A `_fem` key shares its English value with its masculine counterpart
 * (`all` and `all_fem` are both "all"), so its generated source value carries a suffix
 * that keeps the two apart; the dictionaries map the suffixed value back to each locale's
 * translation, English included.
 */
final readonly class FilesBuilder
{
    public const string SOURCE_DIRECTORY = 'source/publisher-20';

    public const string FEMININE_SUFFIX = ' (feminine)';

    public const string MANIFEST = 'laravel_lang.json';

    public const string SCHEMA = 'https://raw.githubusercontent.com/Laravel-Lang/mona/main/resources/laravel-lang.schema.json';

    private const string FEMININE_KEY_SUFFIX = '_fem';

    private const int JSON_FLAGS = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;

    public function __construct(private string $basePath) {}

    /**
     * @return array<string,string> path relative to the package root => file contents, sorted by path
     */
    public function build(): array
    {
        $sources = $this->generatedSources();

        $files = [self::MANIFEST => $this->renderManifest(array_keys($sources))];

        foreach ($sources as $domain => $definitions) {
            $files[self::SOURCE_DIRECTORY.'/'.$domain.'.php'] = $this->renderSource($domain, $definitions);
        }

        foreach ($this->translations() as $locale => $translations) {
            $files['locales/'.$locale.'/default.json'] = $this->renderJson(
                $this->dictionary($locale, $sources, $translations)
            );
        }

        ksort($files, SORT_STRING);

        return $files;
    }

    /**
     * Generated files present on disk that build() no longer produces: the output of a
     * removed or renamed domain, or of a locale that lost its `php.json`.
     *
     * @return list<string> paths relative to the package root, sorted
     */
    public function strayFiles(): array
    {
        $candidates = [
            ...(glob($this->basePath.'/'.self::SOURCE_DIRECTORY.'/*.php') ?: []),
            ...(glob($this->basePath.'/locales/*/default.json') ?: []),
        ];

        $expected = $this->build();

        $stray = [];

        foreach ($candidates as $path) {
            $relative = substr($path, \strlen($this->basePath) + 1);

            if (! \array_key_exists($relative, $expected)) {
                $stray[] = $relative;
            }
        }

        sort($stray, SORT_STRING);

        return $stray;
    }

    /**
     * @return array<string,array<string,string>> domain => key => generated source value
     */
    private function generatedSources(): array
    {
        $files = glob($this->basePath.'/source/*.php') ?: [];

        sort($files, SORT_STRING);

        $sources = [];

        foreach ($files as $file) {
            $generated = [];

            foreach ($this->definitions($file) as $key => $value) {
                $generated[(string) $key] = str_ends_with((string) $key, self::FEMININE_KEY_SUFFIX)
                    ? $value.self::FEMININE_SUFFIX
                    : $value;
            }

            $sources[basename($file, '.php')] = $generated;
        }

        return $sources;
    }

    /**
     * @param  array<string,array<string,string>>  $sources
     * @param  array<string,string>  $translations
     * @return array<string,string> generated source value => translation
     */
    private function dictionary(string $locale, array $sources, array $translations): array
    {
        $dictionary = [];
        $owners = [];

        foreach ($sources as $definitions) {
            foreach ($definitions as $key => $value) {
                if (! \array_key_exists($key, $translations)) {
                    continue;
                }

                if (\array_key_exists($value, $dictionary) && $dictionary[$value] !== $translations[$key]) {
                    throw new RuntimeException(\sprintf(
                        'Source value "%s" is translated differently in the "%s" locale by "%s" and "%s".',
                        $value,
                        $locale,
                        $owners[$value],
                        $key
                    ));
                }

                $dictionary[$value] = $translations[$key];
                $owners[$value] ??= $key;
            }
        }

        ksort($dictionary, SORT_STRING);

        return $dictionary;
    }

    /**
     * @param  string[]  $domains
     */
    private function renderManifest(array $domains): string
    {
        $files = [];

        foreach ($domains as $domain) {
            $files[] = [
                'source' => basename(self::SOURCE_DIRECTORY).'/'.$domain.'.php',
                'target' => '{locale}/'.$domain.'.php',
            ];
        }

        return $this->renderJson(['$schema' => self::SCHEMA, 'plugins' => [['files' => $files]]]);
    }

    /**
     * @param  array<string,string>  $definitions
     */
    private function renderSource(string $domain, array $definitions): string
    {
        $lines = [
            '<?php',
            '',
            \sprintf('// Generated by "composer publisher-20" from source/%s.php: do not edit.', $domain),
            '',
            'return [',
        ];

        foreach ($definitions as $key => $value) {
            $lines[] = \sprintf('    %s => %s,', var_export((string) $key, true), var_export($value, true));
        }

        $lines[] = '];';

        return implode("\n", $lines)."\n";
    }

    /**
     * @param  array<array-key,mixed>  $data
     */
    private function renderJson(array $data): string
    {
        return json_encode($data, self::JSON_FLAGS)."\n";
    }

    /**
     * @return array<string,string>
     */
    private function definitions(string $file): array
    {
        $definitions = require $file;

        if (! \is_array($definitions)) {
            throw new RuntimeException(\sprintf('Source file "%s" does not return an array.', $file));
        }

        return $definitions;
    }

    /**
     * @return array<string,array<string,string>> locale code => key => translation
     */
    private function translations(): array
    {
        $translations = [];

        foreach (glob($this->basePath.'/locales/*/php.json') ?: [] as $file) {
            $decoded = json_decode((string) file_get_contents($file), true);

            // An unreadable file decodes to null just like a malformed one, hence the
            // wording covering both cases.
            if (! \is_array($decoded)) {
                throw new RuntimeException(\sprintf('Locale file "%s" could not be read as a JSON object.', $file));
            }

            $translations[basename(\dirname($file))] = $decoded;
        }

        ksort($translations, SORT_STRING);

        return $translations;
    }
}
