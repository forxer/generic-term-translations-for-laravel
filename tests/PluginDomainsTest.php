<?php

declare(strict_types=1);

namespace Tests;

use GenericTermTranslations\Plugins\Main;
use LaravelLang\Publisher\Plugins\Plugin;
use PHPUnit\Framework\TestCase;

/**
 * The publisher 20 manifest is generated from `source/*.php`, while the publisher 16
 * plugin lists its files by hand: a domain missing from the list would ship under
 * publisher 20 only, without any warning.
 */
class PluginDomainsTest extends TestCase
{
    public function test_the_publisher_16_plugin_lists_every_source_domain(): void
    {
        if (! class_exists(Plugin::class)) {
            $this->markTestSkipped('laravel-lang/publisher 16 is not installed.');
        }

        $sources = array_map(basename(...), glob(\dirname(__DIR__).'/source/*.php') ?: []);
        sort($sources);

        $files = (new Main())->files();
        ksort($files);

        $this->assertSame($sources, array_keys($files), 'src/Plugins/Main::files() must list every source/*.php domain.');

        foreach ($files as $source => $target) {
            $this->assertSame('{locale}/'.$source, $target);
        }
    }
}
