<?php

namespace Tok3\SectionEngineAudience\Tests;

use Filament\Support\SupportServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Tok3\SectionEngine\SectionEngineServiceProvider;
use Tok3\SectionEngineAudience\SectionEngineAudienceServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app['view']->addNamespace('audience-tests', __DIR__.'/Fixtures/views');
        config(['section-engine.theme.view' => 'audience-tests::theme']);
    }

    protected function getPackageProviders($app): array
    {
        $providers = [LivewireServiceProvider::class, SupportServiceProvider::class, SectionEngineServiceProvider::class];
        if (class_exists(SectionEngineAudienceServiceProvider::class)) {
            $providers[] = SectionEngineAudienceServiceProvider::class;
        }

        return $providers;
    }

    protected function defineDatabaseMigrations(): void
    {
        (require __DIR__.'/../database/migrations/create_section_engine_audience_tables.php.stub')->up();
        (require __DIR__.'/../database/migrations/add_success_text_to_section_engine_audience_lists_table.php.stub')->up();
        (require __DIR__.'/../database/migrations/add_last_requested_at_to_section_engine_audience_subscriptions_table.php.stub')->up();
        (require __DIR__.'/../database/migrations/create_section_engine_audience_offer_mapping_audits_table.php.stub')->up();
        (require __DIR__.'/../database/migrations/add_editor_ux_to_section_engine_audience.php.stub')->up();
        (require __DIR__.'/../database/migrations/create_section_engine_audience_settings_table.php.stub')->up();
        (require __DIR__.'/../database/migrations/create_section_engine_audience_offer_test_runs_table.php.stub')->up();
        (require __DIR__.'/../database/migrations/create_section_engine_audience_external_embeds_table.php.stub')->up();
        Schema::create('section_engine_menu_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('page_id')->nullable();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('name');
            $table->string('link_type')->default('page');
            $table->string('slug')->nullable();
            $table->string('type')->default('header');
            $table->string('target')->default('_self');
            $table->string('lang')->default('de');
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('app.locale', 'en');
        $app['config']->set('mail.default', 'array');
        $app['config']->set('mail.mailers.array', ['transport' => 'array']);
        $app['config']->set('section-engine.design_mode', false);
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true]);
    }
}
