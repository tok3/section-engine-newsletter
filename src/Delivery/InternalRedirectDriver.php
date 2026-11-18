<?php

namespace Tok3\SectionEngineAudience\Delivery;

use Symfony\Component\HttpFoundation\Response;
use Tok3\SectionEngineAudience\Contracts\DeliveryDriver;
use Tok3\SectionEngineAudience\Data\DeliveryInput;
use Tok3\SectionEngineAudience\Enums\DeliveryType;
use Tok3\SectionEngineAudience\Models\AccessGrant;

final class InternalRedirectDriver implements DeliveryDriver
{
    public function response(AccessGrant $grant): Response
    {
        $input = DeliveryInput::validated(DeliveryType::InternalRedirect, $grant->claim->offer->delivery_config);

        return redirect()->to((string) $input->config['url']);
    }
}
