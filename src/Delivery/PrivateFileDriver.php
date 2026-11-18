<?php

namespace Tok3\SectionEngineAudience\Delivery;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Tok3\SectionEngineAudience\Contracts\DeliveryDriver;
use Tok3\SectionEngineAudience\Data\DeliveryInput;
use Tok3\SectionEngineAudience\Enums\DeliveryType;
use Tok3\SectionEngineAudience\Models\AccessGrant;

final class PrivateFileDriver implements DeliveryDriver
{
    public function response(AccessGrant $grant): Response
    {
        $offer = $grant->claim->offer;
        $input = DeliveryInput::validated(DeliveryType::PrivateFile, $offer->delivery_config);
        $disk = (string) $input->config['disk'];
        $path = (string) $input->config['path'];

        abort_unless(Storage::disk($disk)->exists($path), 404);

        return Storage::disk($disk)->download($path, basename($path), [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
