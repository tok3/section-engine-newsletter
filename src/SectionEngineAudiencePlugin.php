<?php

namespace Tok3\SectionEngineAudience;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Tok3\SectionEngineAudience\Filament\Resources\NewsletterListResource;
use Tok3\SectionEngineAudience\Filament\Resources\SubscriberResource;
use Tok3\SectionEngineAudience\Filament\Widgets\SignupWidget;

class SectionEngineAudiencePlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'tok3-section-engine-audience';
    }

    public function register(Panel $panel): void
    {
        $panel->resources([NewsletterListResource::class, SubscriberResource::class])->widgets([SignupWidget::class]);
    }

    public function boot(Panel $panel): void {}
}
