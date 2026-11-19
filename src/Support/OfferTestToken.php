<?php

namespace Tok3\SectionEngineAudience\Support;

final class OfferTestToken
{
    private const CONFIRMATION_PURPOSE = 'audience-offer-test-confirmation:v1';

    private const ACCESS_PURPOSE = 'audience-offer-test-access:v1';

    public static function issue(): string
    {
        return AccessToken::issue();
    }

    public static function hashConfirmation(string $token): string
    {
        return AccessToken::hashForPurpose($token, self::CONFIRMATION_PURPOSE);
    }

    public static function matchesConfirmation(string $token, string $hash): bool
    {
        return hash_equals($hash, self::hashConfirmation($token));
    }

    public static function hashAccess(string $token): string
    {
        return AccessToken::hashForPurpose($token, self::ACCESS_PURPOSE);
    }

    public static function matchesAccess(string $token, string $hash): bool
    {
        return hash_equals($hash, self::hashAccess($token));
    }
}
