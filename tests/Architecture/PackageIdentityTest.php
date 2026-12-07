<?php

namespace Tok3\SectionEngineAudience\Tests\Architecture;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Process\Process;
use Tok3\SectionEngineAudience\Tests\TestCase;

class PackageIdentityTest extends TestCase
{
    public function test_runtime_package_depends_on_core_and_filament_without_editorial_or_consumer_build_hooks(): void
    {
        $root = dirname(__DIR__, 2);
        $composer = json_decode(
            (string) file_get_contents($root.'/composer.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
        $runtimeSource = $this->contentsOfPhpFiles([$root.'/src', $root.'/config', $root.'/routes']);
        $composerScripts = json_encode($composer['scripts'] ?? [], JSON_THROW_ON_ERROR);

        $this->assertArrayHasKey('tok3/section-engine', $composer['require']);
        $this->assertArrayHasKey('filament/filament', $composer['require']);
        $this->assertArrayNotHasKey('tok3/section-engine-editorial', $composer['require']);
        $this->assertStringNotContainsString('SectionEngineEditorial', $runtimeSource);
        foreach (['Camindu', 'KI-Inventur', 'ki-im-unternehmen'] as $consumerTerm) {
            $this->assertStringNotContainsStringIgnoringCase($consumerTerm, $runtimeSource);
        }
        $this->assertStringNotContainsString('section-engine-editorial', (string) file_get_contents($root.'/testbench.yaml'));
        $this->assertDoesNotMatchRegularExpression('/\b(?:npm|node|vite)\b/i', $composerScripts);
        $this->assertStringContainsString('kein npm- oder Build-Schritt', (string) file_get_contents($root.'/README.md'));
    }

    public function test_runtime_has_no_license_check_or_frozen_package_identity(): void
    {
        $root = dirname(__DIR__, 2);
        $runtimeSource = $this->contentsOfPhpFiles([$root.'/src', $root.'/config', $root.'/database', $root.'/routes']);

        $this->assertDoesNotMatchRegularExpression('/license[_ -]?(?:key|check|valid|server)|LICENSE_KEY/i', $runtimeSource);
        $this->assertStringNotContainsString('Tok3\\SectionEngineNewsletter', $runtimeSource);
        $this->assertStringNotContainsString('section_engine_newsletter_', $runtimeSource);
        $this->assertStringNotContainsString('section-engine-newsletter', $runtimeSource);
    }

    public function test_operator_and_developer_documentation_covers_the_complete_audience_workflow(): void
    {
        $root = dirname(__DIR__, 2);
        $documentation = collect([
            'README.md',
            'docs/installation.md',
            'docs/admin.md',
            'docs/embedding.md',
            'docs/privacy.md',
            'docs/developer.md',
        ])->map(fn (string $file): string => (string) file_get_contents($root.'/'.$file))->implode("\n");

        foreach ([
            'Newsletter als Gegenleistung',
            'Newsletter optional',
            'Nur ausliefern',
            'Automatische Angebotsseite',
            'Neue Folge aus diesem Angebot',
            'Bestätigte Kontakte als CSV exportieren',
            'Abmeldungen abgleichen',
            'DeliveryDriver',
            'ListMembershipReader',
            'Aufbewahrung',
            'Fehlersuche',
            'Externe Einbettungen',
            '<audience-newsletter',
            'Erlaubte Ursprünge',
            'Shadow DOM',
            'script-src',
            'connect-src',
        ] as $requiredTopic) {
            $this->assertStringContainsString($requiredTopic, $documentation);
        }
    }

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
        $this->assertFileExists($root.'/config/audience.php');
        $this->assertFileExists($root.'/src/SectionEngineAudienceServiceProvider.php');
        $this->assertFileExists($root.'/src/SectionEngineAudiencePlugin.php');
        $this->assertTrue(class_exists($audienceProvider));
        $this->assertTrue(class_exists($audiencePlugin));
        $this->assertFalse(class_exists($newsletterNamespace.'SectionEngine'.'NewsletterServiceProvider'));
        $this->assertIsArray(config('audience'));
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

            $entries = [];
            $phar = new \PharData($archivePath);

            foreach (new \RecursiveIteratorIterator($phar) as $file) {
                $entries[] = $file->getPathname();
            }

            $archiveContents = implode("\n", $entries);
            $this->assertStringNotContainsString('/.phpunit.cache/', $archiveContents);
            $this->assertStringNotContainsString('/docs/superpowers/', $archiveContents);
            $this->assertStringNotContainsString('/.superpowers/', $archiveContents);
            $this->assertStringNotContainsString('/AGENTS.md', $archiveContents);
            $this->assertStringContainsString('/config/audience.php', $archiveContents);
            $this->assertStringContainsString('/routes/web.php', $archiveContents);
            $this->assertStringContainsString('/resources/views/form/default.blade.php', $archiveContents);
            $this->assertStringContainsString('/resources/js/external-embed.js', $archiveContents);
        } finally {
            foreach (glob($archiveDirectory.'/*') ?: [] as $file) {
                unlink($file);
            }

            rmdir($archiveDirectory);
        }
    }

    /** @param array<int, string> $directories */
    private function contentsOfPhpFiles(array $directories): string
    {
        $contents = '';
        foreach ($directories as $directory) {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory));
            foreach ($iterator as $file) {
                if ($file->isFile() && $file->getExtension() === 'php') {
                    $contents .= (string) file_get_contents($file->getPathname())."\n";
                }
            }
        }

        return $contents;
    }
}
