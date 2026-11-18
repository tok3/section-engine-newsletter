<?php

namespace Tok3\SectionEngineAudience\Delivery;

use Symfony\Component\HttpFoundation\Response;
use Tok3\SectionEngineAudience\Contracts\DeliveryDriver;
use Tok3\SectionEngineAudience\Models\AccessGrant;
use Tok3\SectionEngineAudience\Services\ExternalUrlBuilder;

final readonly class ExternalRedirectDriver implements DeliveryDriver
{
    public function __construct(private ExternalUrlBuilder $urlBuilder) {}

    public function response(AccessGrant $grant): Response
    {
        $claim = $grant->claim;

        return redirect()->away($this->urlBuilder->build($claim->offer, $claim));
    }
}
