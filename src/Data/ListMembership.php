<?php

namespace Tok3\SectionEngineAudience\Data;

use Carbon\CarbonImmutable;
use Tok3\SectionEngineAudience\Enums\SubscriptionStatus;

final readonly class ListMembership
{
    /** @param array<int, string> $proofReferences */
    public function __construct(
        public string $email,
        public SubscriptionStatus $status,
        public CarbonImmutable $requestedAt,
        public ?CarbonImmutable $confirmedAt,
        public ?CarbonImmutable $unsubscribedAt,
        public ?string $sourceTag,
        public ?int $sourcePageId,
        public ?string $sourceUrl,
        public string $locale,
        public string $contactReference,
        public string $subscriptionReference,
        public array $proofReferences,
        public string $unsubscribeUrl,
    ) {}
}
