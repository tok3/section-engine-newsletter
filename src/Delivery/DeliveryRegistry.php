<?php

namespace Tok3\SectionEngineAudience\Delivery;

use LogicException;
use Tok3\SectionEngineAudience\Contracts\DeliveryDriver;
use Tok3\SectionEngineAudience\Enums\DeliveryType;

final readonly class DeliveryRegistry
{
    public function __construct(
        private PrivateFileDriver $privateFile,
        private InternalRedirectDriver $internalRedirect,
    ) {}

    public function driver(DeliveryType $type): DeliveryDriver
    {
        return match ($type) {
            DeliveryType::PrivateFile => $this->privateFile,
            DeliveryType::InternalRedirect => $this->internalRedirect,
            DeliveryType::ExternalRedirect => throw new LogicException('External delivery is not available until Rollout 5.'),
        };
    }
}
