<?php

namespace Tok3\SectionEngineAudience\Support;

final class ClaimVerifier
{
    private const PURPOSE = 'audience-claim-confirmation:v1';

    public static function issue(): string
    {
        return AccessToken::issue();
    }

    public static function hash(string $verifier): string
    {
        return AccessToken::hashForPurpose($verifier, self::PURPOSE);
    }

    public static function matches(string $verifier, ?string $hash): bool
    {
        return is_string($hash) && hash_equals($hash, self::hash($verifier));
    }
}
