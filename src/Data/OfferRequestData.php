<?php

namespace Tok3\SectionEngineAudience\Data;

final readonly class OfferRequestData
{
    public function __construct(
        public string $email,
        public string $locale,
        public ?int $sourcePageId,
        public ?string $sourceUrl,
        public ?string $sourceTag,
        public bool $subscribeToList,
        public ?string $consentTextSnapshot,
    ) {}
}
