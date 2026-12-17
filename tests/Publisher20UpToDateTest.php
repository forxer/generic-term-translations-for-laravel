<?php

declare(strict_types=1);

namespace Tests;

use GenericTermTranslations\Tools\Publisher20\FilesBuilder;
use PHPUnit\Framework\TestCase;

class Publisher20UpToDateTest extends TestCase
{
    public function test_the_committed_publisher_20_files_match_the_sources_and_locales(): void
    {
        $basePath = \dirname(__DIR__);

        $builder = new FilesBuilder($basePath);

        foreach ($builder->build() as $relativePath => $expected) {
            $path = $basePath.'/'.$relativePath;

            $this->assertFileExists($path, $relativePath.' is missing: run `composer publisher-20` and commit the result.');

            $this->assertSame(
                $expected,
                file_get_contents($path),
                $relativePath.' is out of date: run `composer publisher-20` and commit the result.'
            );
        }

        $this->assertSame(
            [],
            $builder->strayFiles(),
            'Stale generated files remain: run `composer publisher-20` and commit the result.'
        );
    }
}
