<?php

namespace Tok3\SectionEngineAudience;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Tok3\SectionEngineAudience\Filament\Pages\StandardTexts;
use Tok3\SectionEngineAudience\Filament\Resources\ContactResource;
use Tok3\SectionEngineAudience\Filament\Resources\DeliveryResource;
use Tok3\SectionEngineAudience\Filament\Resources\ExternalEmbedResource;
use Tok3\SectionEngineAudience\Filament\Resources\NewsletterListResource;
use Tok3\SectionEngineAudience\Filament\Resources\OfferResource;
use Tok3\SectionEngineAudience\Filament\Widgets\AudienceOverview;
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
        $panel
            ->resources([NewsletterListResource::class, ContactResource::class, OfferResource::class, ExternalEmbedResource::class, DeliveryResource::class])
            ->pages([StandardTexts::class])
            ->widgets([AudienceOverview::class, SignupWidget::class]);
    }

    public function boot(Panel $panel): void {}
}
