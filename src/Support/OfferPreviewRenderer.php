<?php

namespace Tok3\SectionEngineAudience\Support;

use Illuminate\Mail\Markdown;
use Tok3\SectionEngine\Support\LiveTokenRenderContext;
use Tok3\SectionEngine\Support\ThemePageResponse;
use Tok3\SectionEngineAudience\LiveTags\LeadMagnetLiveTagProvider;
use Tok3\SectionEngineAudience\Models\Offer;

final class OfferPreviewRenderer
{
    /** @param array<string, array<string, string|null>>|null $copy
     * @return array{offer_page: string, confirmation_mail: string, delivery_mail: string, thank_you: string}
     */
    public function render(Offer $offer, string $locale, ?array $copy = null): array
    {
        $preview = $offer->replicate();
        $preview->forceFill(['copy' => $copy ?? $offer->copy]);
        $preview->setRelation('list', $offer->list);
        $texts = app(OfferTextResolver::class)->forOffer($preview, $locale);
        $branding = app(MailBranding::class)->forLocale($locale);
        $markdown = app(Markdown::class);
        $offerHtml = app(LeadMagnetLiveTagProvider::class)->renderOffer(
            $preview,
            LiveTokenRenderContext::editor($locale, url: url('/angebot/vorschau')),
            standalone: true,
        );
        $downloadUrl = 'https://example.test/audience/test-download';

        return [
            'offer_page' => $this->theme($texts['heading'], $offerHtml, $locale),
            'confirmation_mail' => $this->mailPreview($texts['confirmation_subject'], (string) $markdown->render('section-engine-audience::mail.confirm-claim', [
                'offerTitle' => $preview->title,
                'intro' => $texts['confirmation_intro'],
                'confirmationUrl' => 'https://example.test/audience/test-confirmation',
                'buttonText' => __('section-engine-audience::offers.confirm_claim_button', [], $locale),
            ] + $branding), $locale),
            'delivery_mail' => $this->mailPreview($texts['delivery_subject'], (string) $markdown->render('section-engine-audience::mail.deliver-offer', [
                'offerTitle' => $preview->title,
                'intro' => $texts['delivery_intro'],
                'accessUrl' => 'https://example.test/audience/test-access',
                'buttonText' => $texts['button_text'],
            ] + $branding), $locale),
            'thank_you' => $this->theme($texts['download_title'], view('section-engine-audience::pages.access-download', [
                'title' => $texts['download_title'],
                'text' => $texts['download_text'],
                'downloadUrl' => $downloadUrl,
                'downloadButton' => $texts['download_button'],
                'homeUrl' => url('/'),
                'homeLabel' => $texts['download_home'],
            ])->render(), $locale),
        ];
    }

    private function theme(string $title, string $html, string $locale): string
    {
        return (string) app(ThemePageResponse::class)->make($title, $html, $locale, [
            'robots' => 'noindex, nofollow',
        ])->getContent();
    }

    private function mailPreview(string $subject, string $html, string $locale): string
    {
        $subjectBar = '<div data-sea-audience-mail-subject style="box-sizing:border-box;padding:12px 20px;background:#f4f4f5;color:#18181b;font-family:Arial,sans-serif;font-size:14px">'
            .'<strong>'.e(__('section-engine-audience::offers.preview_subject', [], $locale)).'</strong> '
            .e($subject).'</div>';

        return preg_replace_callback(
            '/<body\b[^>]*>/i',
            static fn (array $matches): string => $matches[0].$subjectBar,
            $html,
            1,
        ) ?? $subjectBar.$html;
    }
}
