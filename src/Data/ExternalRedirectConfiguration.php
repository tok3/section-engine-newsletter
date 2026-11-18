<?php

namespace Tok3\SectionEngineAudience\Data;

use Illuminate\Validation\ValidationException;
use Tok3\SectionEngineAudience\Enums\ExternalMappingSource;
use Tok3\SectionEngineAudience\Enums\ExternalRedirectMode;

final readonly class ExternalRedirectConfiguration
{
    /** @param array<int, ExternalParameterMapping> $mappings */
    public function __construct(
        public string $url,
        public ExternalRedirectMode $mode,
        public array $mappings,
        public bool $personalDataAcknowledged,
    ) {}

    /** @param array<string, mixed> $config */
    public static function fromArray(array $config, bool $syntheticPreview = false): self
    {
        $url = is_string($config['url'] ?? null) ? trim($config['url']) : '';
        $existingKeys = self::validateUrl($url);
        $modeValue = $config['mode'] ?? ExternalRedirectMode::Anonymous->value;
        $mode = is_string($modeValue) ? ExternalRedirectMode::tryFrom($modeValue) : null;

        if ($mode === null) {
            throw self::invalid('delivery_config.mode', 'external_mode');
        }

        if ($mode === ExternalRedirectMode::Anonymous) {
            return new self($url, $mode, [], false);
        }

        $rawMappings = $config['mappings'] ?? [];
        if (! is_array($rawMappings)) {
            throw self::invalid('delivery_config.mappings', 'external_mapping');
        }

        $mappings = [];
        $keys = array_fill_keys($existingKeys, true);
        foreach ($rawMappings as $rawMapping) {
            if (! is_array($rawMapping)) {
                throw self::invalid('delivery_config.mappings', 'external_mapping');
            }
            $mapping = ExternalParameterMapping::fromArray($rawMapping);
            if (isset($keys[$mapping->parameter])) {
                throw self::invalid('delivery_config.mappings', 'external_mapping_duplicate');
            }
            $keys[$mapping->parameter] = true;
            $mappings[] = $mapping;
        }

        $mapsEmail = collect($mappings)->contains(fn (ExternalParameterMapping $mapping): bool => $mapping->source === ExternalMappingSource::Email);
        $acknowledged = ($config['personal_data_acknowledged'] ?? false) === true;
        if ($mapsEmail && ! $syntheticPreview && ! (bool) config('audience.allow_personal_data_in_urls', false)) {
            throw self::invalid('delivery_config.mappings', 'personal_data_disabled');
        }
        if ($mapsEmail && ! $acknowledged) {
            throw self::invalid('delivery_config.personal_data_acknowledged', 'personal_data_acknowledgement');
        }

        return new self($url, $mode, $mappings, $mapsEmail);
    }

    /** @return array{url: string, mode: string, mappings: array<int, array<string, string>>, personal_data_acknowledged: bool} */
    public function toArray(): array
    {
        return [
            'url' => $this->url,
            'mode' => $this->mode->value,
            'mappings' => array_map(fn (ExternalParameterMapping $mapping): array => $mapping->toArray(), $this->mappings),
            'personal_data_acknowledged' => $this->personalDataAcknowledged,
        ];
    }

    /** @param array<int, string> $values */
    public function withValues(array $values): string
    {
        if ($this->mode === ExternalRedirectMode::Anonymous || $values === []) {
            return $this->url;
        }

        $pairs = [];
        foreach ($this->mappings as $index => $mapping) {
            $pairs[] = rawurlencode($mapping->parameter).'='.rawurlencode($values[$index] ?? '');
        }

        $separator = str_contains($this->url, '?') ? (str_ends_with($this->url, '?') ? '' : '&') : '?';

        return $this->url.$separator.implode('&', $pairs);
    }

    /** @return array<int, string> */
    private static function validateUrl(string $url): array
    {
        $parts = parse_url($url);
        if ($url === ''
            || preg_match('/[\x00-\x20\x7F]/', $url) === 1
            || ! is_array($parts)
            || mb_strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
            || ! self::validHost($parts['host'] ?? null)
            || array_key_exists('user', $parts)
            || array_key_exists('pass', $parts)
            || array_key_exists('fragment', $parts)) {
            throw self::invalid('delivery_config.url', 'external_url');
        }

        $keys = [];
        foreach (explode('&', (string) ($parts['query'] ?? '')) as $pair) {
            if ($pair === '') {
                continue;
            }
            $key = urldecode(explode('=', $pair, 2)[0]);
            if (isset($keys[$key])) {
                throw self::invalid('delivery_config.url', 'external_url');
            }
            $keys[$key] = true;
        }

        return array_keys($keys);
    }

    private static function validHost(mixed $host): bool
    {
        if (! is_string($host) || $host === '') {
            return false;
        }

        $ip = str_starts_with($host, '[') && str_ends_with($host, ']')
            ? substr($host, 1, -1)
            : $host;
        if (filter_var($ip, FILTER_VALIDATE_IP) !== false) {
            return true;
        }

        if (preg_match('/[^\x00-\x7F]/', $host) === 1) {
            if (! function_exists('idn_to_ascii')) {
                return false;
            }
            $asciiHost = idn_to_ascii($host, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
            if ($asciiHost === false) {
                return false;
            }
            $host = $asciiHost;
        }

        return preg_match('/\A(?=.{1,253}\.?\z)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)*[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.?\z/i', $host) === 1;
    }

    private static function invalid(string $field, string $translation): ValidationException
    {
        return ValidationException::withMessages([
            $field => __('section-engine-audience::offers.validation.'.$translation),
        ]);
    }
}
