<?php

namespace Tok3\SectionEngineAudience\Support;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Validator;
use Tok3\SectionEngineAudience\Enums\ConsentMode;
use Tok3\SectionEngineAudience\Models\Offer;

final class OfferFormContext
{
    /** @return array{offer: string, page_id: int|null, url: string, locale: string, source_tag: string|null, rendered_at: int, consent_snapshot: string|null, form_id: string, instance: int} */
    public function create(Offer $offer, string $locale, string $url, ?int $pageId, ?string $sourceTag): array
    {
        $instance = (int) request()->attributes->get('audience_offer_form_instance', 0);
        request()->attributes->set('audience_offer_form_instance', $instance + 1);
        $localized = is_array($offer->copy[$locale] ?? null) ? $offer->copy[$locale] : [];
        $consent = is_string($localized['consent_text'] ?? null) && $localized['consent_text'] !== ''
            ? $localized['consent_text']
            : ($offer->list === null ? null : FormContext::localized(
                $offer->list->consent_text,
                $locale,
                ListTextDefaults::forLocale($locale)['consent_text'],
            ));
        if ($consent !== null && $offer->consent_mode === ConsentMode::ListRequired) {
            $consent .= "\n\n".app(OfferTextResolver::class)->forOffer($offer, $locale)['consent_label'];
        }

        return [
            'offer' => $offer->key,
            'page_id' => $pageId,
            'url' => $url,
            'locale' => $locale,
            'source_tag' => $this->validSourceTag($sourceTag),
            'rendered_at' => now()->timestamp,
            'consent_snapshot' => $consent,
            'form_id' => bin2hex(random_bytes(8)),
            'instance' => $instance,
        ];
    }

    /** @param array<string, mixed> $context */
    public function encrypt(array $context): string
    {
        return Crypt::encryptString(json_encode($context, JSON_THROW_ON_ERROR));
    }

    /** @return array<string, mixed>|null */
    public function decrypt(mixed $encrypted): ?array
    {
        if (! is_string($encrypted)) {
            return null;
        }

        try {
            $data = json_decode(Crypt::decryptString($encrypted), true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return null;
        }

        if (! is_array($data)) {
            return null;
        }

        $validator = Validator::make($data, [
            'offer' => ['required', 'string'],
            'page_id' => ['present', 'nullable', 'integer'],
            'url' => ['required', 'url:http,https'],
            'locale' => ['required', 'string', 'max:32'],
            'source_tag' => ['present', 'nullable', 'string', 'max:64', 'regex:/\A[^\x00-\x1F\x7F]+\z/u'],
            'rendered_at' => ['required', 'integer'],
            'consent_snapshot' => ['present', 'nullable', 'string'],
            'form_id' => ['required', 'regex:/\A[a-f0-9]{16}\z/'],
            'instance' => ['required', 'integer', 'min:0'],
        ]);

        return $validator->fails() ? null : $data;
    }

    private function validSourceTag(?string $sourceTag): ?string
    {
        return is_string($sourceTag)
            && $sourceTag !== ''
            && mb_strlen($sourceTag) <= 64
            && preg_match('/[\x00-\x1F\x7F]/u', $sourceTag) !== 1
                ? $sourceTag
                : null;
    }
}
