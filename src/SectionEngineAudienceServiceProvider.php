<?php

namespace Tok3\SectionEngineAudience;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Tok3\SectionEngine\Support\LiveTagRegistry;
use Tok3\SectionEngineAudience\Console\PruneCommand;
use Tok3\SectionEngineAudience\Contracts\ListMembershipReader;
use Tok3\SectionEngineAudience\Http\Middleware\PrivateNewsletterFeedback;
use Tok3\SectionEngineAudience\LiveTags\LeadMagnetLiveTagProvider;
use Tok3\SectionEngineAudience\LiveTags\NewsletterLiveTagProvider;
use Tok3\SectionEngineAudience\Services\ListAudience;
use Tok3\SectionEngineAudience\View\Components\MailMessage;

class SectionEngineAudienceServiceProvider extends PackageServiceProvider
{
    public function packageRegistered(): void
    {
        $this->app->bind(ListMembershipReader::class, ListAudience::class);
    }

    public function configurePackage(Package $package): void
    {
        $package->name('section-engine-audience')->hasConfigFile('audience')->hasViews()->hasTranslations()->hasRoute('web')->hasMigrations('create_section_engine_audience_tables', 'add_success_text_to_section_engine_audience_lists_table', 'add_last_requested_at_to_section_engine_audience_subscriptions_table', 'create_section_engine_audience_offer_mapping_audits_table', 'add_editor_ux_to_section_engine_audience', 'create_section_engine_audience_settings_table', 'create_section_engine_audience_offer_test_runs_table', 'create_section_engine_audience_external_embeds_table')->hasCommand(PruneCommand::class);
    }

    public function packageBooted(): void
    {
        Blade::component(MailMessage::class, 'section-engine-audience-mail-message');
        $this->configurePersonalDataGate();
        $this->app['router']->pushMiddlewareToGroup('web', PrivateNewsletterFeedback::class);
        RateLimiter::for('section-engine-audience', fn (Request $request): array => [
            Limit::perMinute(config('audience.rate_limits.per_ip'))->by('audience:ip:'.$request->ip()),
            Limit::perHour(config('audience.rate_limits.per_email'))->by('audience:email:'.hash('sha256', mb_strtolower(trim((string) $request->input('email'))).'|'.$request->attributes->get('newsletter_list'))),
        ]);
        $this->callAfterResolving(Schedule::class, fn ($schedule) => $schedule->command('section-engine-audience:prune')->daily());
        app(LiveTagRegistry::class)->register(NewsletterLiveTagProvider::class);
        app(LiveTagRegistry::class)->register(LeadMagnetLiveTagProvider::class);
    }

    protected function configurePersonalDataGate(): void
    {
        if (! Gate::has('audience.map-personal-data')) {
            Gate::define('audience.map-personal-data', fn ($user): bool => $user !== null && (bool) config('audience.allow_personal_data_in_urls', false));
        }
    }
}
