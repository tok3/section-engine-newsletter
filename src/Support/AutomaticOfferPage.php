<?php

namespace Tok3\SectionEngineAudience\Support;

use Tok3\SectionEngineAudience\Enums\OfferStatus;
use Tok3\SectionEngineAudience\Models\Offer;

final class AutomaticOfferPage
{
    public function url(Offer $offer): string
    {
        $segments = [trim((string) config('audience.offer_page_prefix', 'angebot'), '/')];
        if ($offer->list_id !== null) {
            $segments[] = $offer->list->key;
        }
        $segments[] = $offer->key;

        return url(implode('/', $segments));
    }

    public function availableUrl(Offer $offer): ?string
    {
        if ($offer->status !== OfferStatus::Published || ! $offer->automatic_page_enabled || $offer->trashed()) {
            return null;
        }

        return $this->url($offer);
    }
}
