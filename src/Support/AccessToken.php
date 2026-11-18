<?php

namespace Tok3\SectionEngineAudience\Support;

use RuntimeException;

final class AccessToken
{
    private const PURPOSE = 'audience-access:v1';

    public static function issue(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
    }

    public static function hash(string $token): string
    {
        return self::hashForPurpose($token, self::PURPOSE);
    }

    public static function hashForPurpose(string $token, string $purpose): string
    {
        return hash_hmac('sha256', $purpose."\0".$token, self::key());
    }

    public static function matches(string $token, string $hash): bool
    {
        return hash_equals($hash, self::hash($token));
    }

    private static function key(): string
    {
        $key = (string) config('app.key');

        if (str_starts_with($key, 'base64:')) {
            $decoded = base64_decode(substr($key, 7), true);
            if ($decoded !== false) {
                return $decoded;
            }
        }

        if ($key === '') {
            throw new RuntimeException('APP_KEY is required for Audience access tokens.');
        }

        return $key;
    }
}
