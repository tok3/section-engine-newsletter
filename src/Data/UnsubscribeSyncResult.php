<?php

namespace Tok3\SectionEngineAudience\Data;

final readonly class UnsubscribeSyncResult
{
    public function __construct(
        public int $unsubscribed,
        public int $unknownAddresses,
        public int $alreadyUnsubscribed,
    ) {}

    /** @return array<string, int> */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
