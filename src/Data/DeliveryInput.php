<?php

namespace Tok3\SectionEngineAudience\Data;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tok3\SectionEngineAudience\Enums\DeliveryType;

final readonly class DeliveryInput
{
    /** @param array<string, mixed> $config */
    public function __construct(public DeliveryType $type, public array $config) {}

    /** @param array<string, mixed> $config */
    public static function validated(DeliveryType $type, array $config): self
    {
        return match ($type) {
            DeliveryType::PrivateFile => self::privateFile($config),
            DeliveryType::InternalRedirect => self::internalRedirect($config),
            DeliveryType::ExternalRedirect => self::externalRedirect($config),
        };
    }

    /** @param array<string, mixed> $config */
    private static function privateFile(array $config): self
    {
        $disk = is_string($config['disk'] ?? null) ? trim($config['disk']) : '';
        $path = is_string($config['path'] ?? null) ? trim($config['path']) : '';
        $configuredDisk = (string) config('audience.private_disk');
        $diskConfig = config('filesystems.disks.'.$disk);

        if ($disk === '' || $disk !== $configuredDisk || ! is_array($diskConfig) || ($diskConfig['visibility'] ?? null) === 'public' || array_key_exists('url', $diskConfig)) {
            throw ValidationException::withMessages(['delivery_config.disk' => __('section-engine-audience::offers.validation.private_disk')]);
        }

        if ($path === '' || Str::startsWith($path, ['/', '\\']) || str_contains($path, '..')) {
            throw ValidationException::withMessages(['delivery_config.path' => __('section-engine-audience::offers.validation.private_path')]);
        }

        return new self(DeliveryType::PrivateFile, ['disk' => $disk, 'path' => $path]);
    }

    /** @param array<string, mixed> $config */
    private static function internalRedirect(array $config): self
    {
        $url = is_string($config['url'] ?? null) ? trim($config['url']) : '';

        if ($url === '' || Str::startsWith($url, '//')) {
            throw ValidationException::withMessages(['delivery_config.url' => __('section-engine-audience::offers.validation.internal_url')]);
        }

        if (Str::startsWith($url, '/')) {
            return new self(DeliveryType::InternalRedirect, ['url' => $url]);
        }

        $target = parse_url($url);
        $app = parse_url((string) config('app.url'));
        if (! is_array($target) || ! is_array($app) || ! in_array($target['scheme'] ?? null, ['http', 'https'], true) || mb_strtolower((string) ($target['host'] ?? '')) !== mb_strtolower((string) ($app['host'] ?? '')) || ($target['port'] ?? null) !== ($app['port'] ?? null)) {
            throw ValidationException::withMessages(['delivery_config.url' => __('section-engine-audience::offers.validation.internal_url')]);
        }

        return new self(DeliveryType::InternalRedirect, ['url' => $url]);
    }

    /** @param array<string, mixed> $config */
    private static function externalRedirect(array $config): self
    {
        $url = is_string($config['url'] ?? null) ? trim($config['url']) : '';
        $parts = parse_url($url);
        if (! is_array($parts) || ($parts['scheme'] ?? null) !== 'https' || blank($parts['host'] ?? null)) {
            throw ValidationException::withMessages(['delivery_config.url' => __('section-engine-audience::offers.validation.external_url')]);
        }

        return new self(DeliveryType::ExternalRedirect, ['url' => $url]);
    }
}
