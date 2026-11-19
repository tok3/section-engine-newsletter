<?php

namespace Tok3\SectionEngineAudience\LiveTags;

use Tok3\SectionEngine\Contracts\LiveTagProvider;
use Tok3\SectionEngine\Support\LiveTag;
use Tok3\SectionEngine\Support\LiveTokenRenderContext;
use Tok3\SectionEngineAudience\Enums\ConsentMode;
use Tok3\SectionEngineAudience\Enums\OfferStatus;
use Tok3\SectionEngineAudience\Http\Middleware\PrivateNewsletterFeedback;
use Tok3\SectionEngineAudience\Models\Offer;
use Tok3\SectionEngineAudience\Support\FormAssets;
use Tok3\SectionEngineAudience\Support\OfferFormContext;

final class LeadMagnetLiveTagProvider implements LiveTagProvider
{
    public function prefix(): string
    {
        return 'leadmagnet';
    }

    public function label(): string
    {
        return 'Angebote / Lead-Magneten';
    }

    public function render(LiveTag $tag, LiveTokenRenderContext $context): string
    {
        $offer = Offer::findPublishedByKey($tag->argument);
        if ($offer === null) {
            return $context->editorPreview || config('section-engine.design_mode')
                ? '<mark data-section-engine-audience-missing="'.e($tag->argument).'">'.e($tag->placeholder).'</mark>'
                : '';
        }

        return $this->renderOffer($offer, $context, $tag->option('variant', 'default'), $tag->option('source_tag'));
    }

    public function renderOffer(Offer $offer, LiveTokenRenderContext $context, string $variant = 'default', ?string $sourceTag = null, bool $standalone = false): string
    {
        $variants = config('audience.views.offer_variants', [
            'default' => 'section-engine-audience::offer.default',
            'compact' => 'section-engine-audience::offer.compact',
        ]);
        $variant = is_array($variants) && array_key_exists($variant, $variants) ? $variant : 'default';
        ['includeScript' => $includeScript, 'includeStyles' => $includeStyles] = app(FormAssets::class)->consume($context->editorPreview);
        $formContext = app(OfferFormContext::class);
        $data = $formContext->create($offer, $context->locale, $context->url ?? url('/'), $context->page?->getKey(), $sourceTag ?? $offer->default_source_tag);
        $feedback = $this->feedback($data);
        $copy = is_array($offer->copy[$context->locale] ?? null) ? $offer->copy[$context->locale] : [];
        $anchor = $data['instance'] === 0 ? 'leadmagnet-'.$offer->key : 'leadmagnet-'.$offer->key.'-'.$data['instance'];

        if ($feedback !== []) {
            request()->attributes->set(PrivateNewsletterFeedback::ATTRIBUTE, true);
        }

        if (isset($feedback['message']) && ! isset($feedback['errors'])) {
            return view('section-engine-audience::offer.status', [
                'anchor' => $anchor,
                'locale' => $data['locale'],
                'title' => $feedback['title'] ?? __('section-engine-audience::offers.request_success_title', [], $data['locale']),
                'message' => $feedback['message'],
                'includeScript' => $includeScript,
                'includeStyles' => $includeStyles,
                'standalone' => $standalone,
            ])->render();
        }

        $consent = is_string($data['consent_snapshot']) ? $data['consent_snapshot'] : '';

        return view($variants[$variant], [
            'offer' => $offer,
            'data' => $data,
            'anchor' => $anchor,
            'encryptedContext' => $formContext->encrypt($data),
            'feedback' => $feedback,
            'preview' => $context->editorPreview,
            'variant' => $variant,
            'includeScript' => $includeScript,
            'includeStyles' => $includeStyles,
            'standalone' => $standalone,
            'heading' => (string) ($copy['heading'] ?? __('section-engine-audience::offers.defaults.heading', [], $data['locale'])),
            'intro' => (string) ($copy['intro'] ?? __('section-engine-audience::offers.defaults.intro', [], $data['locale'])),
            'cta' => (string) ($copy['cta'] ?? __('section-engine-audience::offers.defaults.cta', [], $data['locale'])),
            'consent' => $consent,
            'requiredConsentLabel' => __('section-engine-audience::offers.required_consent_label', [], $data['locale']),
            'optionalConsentLabel' => __('section-engine-audience::offers.optional_consent_label', [], $data['locale']),
            'requiredMode' => $offer->consent_mode === ConsentMode::ListRequired,
            'optionalMode' => $offer->consent_mode === ConsentMode::ListOptional,
        ])->render();
    }

    public function insertOptions(): array
    {
        return Offer::query()->where('status', OfferStatus::Published)->orderBy('title')->get()->map(fn (Offer $offer): array => [
            'label' => $offer->title,
            'snippet' => '{{ leadmagnet:'.$offer->key.' }}',
        ])->all();
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function feedback(array $data): array
    {
        foreach (session('section-engine-audience.claim', []) as $formId => $entry) {
            $previous = $entry['context'] ?? [];
            if (($previous['offer'] ?? null) === $data['offer']
                && ($previous['url'] ?? null) === $data['url']
                && ($previous['page_id'] ?? null) === $data['page_id']
                && ($previous['instance'] ?? null) === $data['instance']) {
                return $entry + ['form_id' => $formId];
            }
        }

        return [];
    }
}
