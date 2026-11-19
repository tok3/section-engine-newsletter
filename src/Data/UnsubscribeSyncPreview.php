<?php

namespace Tok3\SectionEngineAudience\Data;

final readonly class UnsubscribeSyncPreview
{
    public function __construct(
        public int $inputRows,
        public int $validAddresses,
        public int $duplicateRows,
        public int $invalidRows,
        public int $blankRows,
        public int $unknownAddresses,
        public int $knownAddresses,
        public int $willUnsubscribe,
        public int $alreadyUnsubscribed,
        public int $notConfirmed,
        public int $protectedAfterCutoff,
        public int $confirmedSubscriptions,
        public bool $requiresHighImpactConfirmation,
        public string $token,
    ) {}

    /** @return array<string, bool|int|string> */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
