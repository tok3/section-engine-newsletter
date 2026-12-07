<?php

namespace Tok3\SectionEngineAudience\Support;

final class ExternalOrigin
{
    public static function normalize(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '' || strlen($value) > 255 || preg_match('/[\x00-\x1F\x7F\\\\]/', $value) === 1) {
            return null;
        }

        $parts = parse_url($value);
        if ($parts === false
            || ! isset($parts['scheme'], $parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])
            || (isset($parts['path']) && $parts['path'] !== '' && $parts['path'] !== '/')) {
            return null;
        }

        $scheme = strtolower($parts['scheme']);
        $host = strtolower($parts['host']);
        $plainHost = trim($host, '[]');
        $local = in_array($plainHost, ['localhost', '127.0.0.1', '::1'], true);
        if ($scheme !== 'https' && ! ($scheme === 'http' && $local)) {
            return null;
        }

        if (str_contains($host, ':') && ! str_starts_with($host, '[')) {
            $host = '['.$host.']';
        }
        $port = $parts['port'] ?? null;
        if (($scheme === 'https' && $port === 443) || ($scheme === 'http' && $port === 80)) {
            $port = null;
        }

        return $scheme.'://'.$host.($port === null ? '' : ':'.$port);
    }

    public static function fromPageUrl(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '' || strlen($url) > 2048 || preg_match('/[\x00-\x1F\x7F\\\\]/', $url) === 1) {
            return null;
        }

        $parts = parse_url($url);
        if ($parts === false
            || ! isset($parts['scheme'], $parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])) {
            return null;
        }

        $host = str_contains($parts['host'], ':') && ! str_starts_with($parts['host'], '[')
            ? '['.$parts['host'].']'
            : $parts['host'];

        return self::normalize($parts['scheme'].'://'.$host.(isset($parts['port']) ? ':'.$parts['port'] : ''));
    }
}
