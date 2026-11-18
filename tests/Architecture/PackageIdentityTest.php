<?php

namespace Tok3\SectionEngineAudience\Tests\Architecture;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Process\Process;
use Tok3\SectionEngineAudience\Tests\TestCase;

class PackageIdentityTest extends TestCase
{
    public function test_package_uses_only_the_audience_identity(): void
    {
        $root = dirname(__DIR__, 2);
        $composer = json_decode(
            (string) file_get_contents($root.'/composer.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $audienceNamespace = 'Tok3\\SectionEngine'.'Audience\\';
        $audienceProvider = $audienceNamespace.'SectionEngineAudienceServiceProvider';
        $audiencePlugin = $audienceNamespace.'SectionEngineAudiencePlugin';
        $newsletterNamespace = 'Tok3\\SectionEngine'.'Newsletter\\';

        $this->assertSame('tok3/section-engine-audience', $composer['name']);
        $this->assertSame('src/', $composer['autoload']['psr-4'][$audienceNamespace]);
        $this->assertSame([$audienceProvider], $composer['extra']['laravel']['providers']);
        $this->assertFileExists($root.'/config/section-engine-audience.php');
        $this->assertFileExists($root.'/src/SectionEngineAudienceServiceProvider.php');
        $this->assertFileExists($root.'/src/SectionEngineAudiencePlugin.php');
        $this->assertTrue(class_exists($audienceProvider));
        $this->assertTrue(class_exists($audiencePlugin));
        $this->assertFalse(class_exists($newsletterNamespace.'SectionEngine'.'NewsletterServiceProvider'));
        $this->assertIsArray(config('section-engine-audience'));
        $this->assertNull(config('section-engine-'.'newsletter'));
        $this->assertTrue(Route::has('section-engine-audience.subscribe'));
        $this->assertFalse(Route::has('section-engine-'.'newsletter.subscribe'));
        $this->assertTrue(Schema::hasTable('section_engine_audience_lists'));
        $this->assertFalse(Schema::hasTable('section_engine_'.'newsletter_lists'));
        $this->assertSame('tok3-section-engine-audience', app($audiencePlugin)->getId());
    }

    public function test_composer_archive_excludes_the_local_phpunit_cache(): void
    {
        $root = dirname(__DIR__, 2);
        $archiveDirectory = sys_get_temp_dir().'/section-engine-audience-archive-'.bin2hex(random_bytes(8));
        mkdir($archiveDirectory);

        try {
            $archive = new Process(['composer', 'archive', '--format=tar', '--dir='.$archiveDirectory], $root);
            $archive->mustRun();
            $archivePath = glob($archiveDirectory.'/*.tar')[0] ?? null;

            $this->assertNotNull($archivePath, $archive->getOutput().$archive->getErrorOutput());

            $cacheEntries = [];
            $phar = new \PharData($archivePath);

            foreach (new \RecursiveIteratorIterator($phar) as $file) {
                if (str_contains($file->getPathname(), '/.phpunit.cache/')) {
                    $cacheEntries[] = $file->getPathname();
                }
            }

            $this->assertSame([], $cacheEntries);
        } finally {
            foreach (glob($archiveDirectory.'/*') ?: [] as $file) {
                unlink($file);
            }

            rmdir($archiveDirectory);
        }
    }
}
