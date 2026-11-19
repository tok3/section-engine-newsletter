<span class="flex flex-wrap items-center gap-3">
    <span>{{ $offer->title }}</span>
    <x-filament::badge
        data-sea-audience-offer-status
        :color="$offer->status === \Tok3\SectionEngineAudience\Enums\OfferStatus::Published ? 'success' : 'warning'"
    >
        {{ __('section-engine-audience::offers.status.'.$offer->status->value) }}
    </x-filament::badge>
</span>
