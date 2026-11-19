<?php

namespace Tok3\SectionEngineAudience\Actions\Offers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tok3\SectionEngineAudience\Data\DeliveryInput;
use Tok3\SectionEngineAudience\Enums\OfferStatus;
use Tok3\SectionEngineAudience\Models\Offer;

class DuplicateOffer
{
    public function handle(Offer $source, string $title, DeliveryInput $delivery): Offer
    {
        return DB::transaction(function () use ($source, $title, $delivery): Offer {
            $baseKey = Str::slug($title) ?: 'angebot';
            $key = $baseKey;
            $suffix = 2;

            while (Offer::withTrashed()->where('key', $key)->exists()) {
                $key = $baseKey.'-'.$suffix++;
            }

            return Offer::create([
                'list_id' => $source->list_id,
                'key' => $key,
                'title' => trim($title),
                'description' => $source->description,
                'consent_mode' => $source->consent_mode,
                'default_source_tag' => $source->default_source_tag,
                'status' => OfferStatus::Draft,
                'copy' => $source->copy,
                'delivery_type' => $delivery->type,
                'delivery_config' => $delivery->config,
                'access_lifetime_days' => $source->access_lifetime_days,
                'automatic_page_enabled' => $source->automatic_page_enabled,
                'exclude_from_search_engines' => $source->exclude_from_search_engines,
                'allowed_source_values' => $source->allowed_source_values,
            ]);
        });
    }
}
