<?php

namespace Tok3\SectionEngineAudience\Services;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tok3\SectionEngineAudience\Data\DeliveryInput;
use Tok3\SectionEngineAudience\Enums\ConsentMode;
use Tok3\SectionEngineAudience\Enums\DeliveryType;
use Tok3\SectionEngineAudience\Enums\OfferStatus;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Models\Offer;

final class DeriveOfferDraft
{
    /** @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function handle(array $input): array
    {
        $title = trim((string) ($input['title'] ?? ''));
        if ($title === '') {
            throw ValidationException::withMessages([
                'title' => __('validation.required', ['attribute' => __('section-engine-audience::offers.create.title')]),
            ]);
        }

        $listId = $this->listId($input['audience_list'] ?? null);
        $delivery = $this->deliveryFromInput($input);

        return [
            'list_id' => $listId,
            'key' => $this->uniqueKey($title),
            'title' => $title,
            'description' => null,
            'consent_mode' => $listId === null ? ConsentMode::NoList : ConsentMode::ListRequired,
            'default_source_tag' => null,
            'status' => OfferStatus::Draft,
            'copy' => null,
            'delivery_type' => $delivery->type,
            'delivery_config' => $delivery->config,
            'access_lifetime_days' => 7,
            'automatic_page_enabled' => true,
            'exclude_from_search_engines' => false,
            'allowed_source_values' => null,
        ];
    }

    private function listId(mixed $value): ?int
    {
        if ($value === null || $value === '' || $value === 'none') {
            return null;
        }

        if (! is_numeric($value) || ! NewsletterList::query()->whereKey((int) $value)->where('active', true)->exists()) {
            throw ValidationException::withMessages(['audience_list' => __('section-engine-audience::offers.validation.list')]);
        }

        return (int) $value;
    }

    /** @param array<string, mixed> $input */
    public function deliveryFromInput(array $input): DeliveryInput
    {
        if (($input['resource_kind'] ?? null) === 'file') {
            $path = $input['resource_file'] ?? null;
            if (is_array($path)) {
                $path = collect($path)->first();
            }

            try {
                return DeliveryInput::validated(DeliveryType::PrivateFile, [
                    'disk' => config('audience.private_disk'),
                    'path' => $path,
                ]);
            } catch (ValidationException $exception) {
                throw ValidationException::withMessages(['resource_file' => collect($exception->errors())->flatten()->all()]);
            }
        }

        if (($input['resource_kind'] ?? null) !== 'link') {
            throw ValidationException::withMessages(['resource_kind' => __('section-engine-audience::offers.validation.resource_kind')]);
        }

        $url = trim((string) ($input['resource_url'] ?? ''));
        $type = $this->isInternal($url) ? DeliveryType::InternalRedirect : DeliveryType::ExternalRedirect;
        $config = $type === DeliveryType::InternalRedirect
            ? ['url' => $url]
            : ['url' => $url, 'mode' => 'anonymous', 'mappings' => [], 'personal_data_acknowledged' => false];

        try {
            return DeliveryInput::validated($type, $config);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(['resource_url' => collect($exception->errors())->flatten()->all()]);
        }
    }

    private function isInternal(string $url): bool
    {
        if (Str::startsWith($url, '/') && ! Str::startsWith($url, '//')) {
            return true;
        }

        $target = parse_url($url);
        $app = parse_url((string) config('app.url'));

        return is_array($target)
            && is_array($app)
            && mb_strtolower((string) ($target['host'] ?? '')) === mb_strtolower((string) ($app['host'] ?? ''))
            && ($target['port'] ?? null) === ($app['port'] ?? null);
    }

    private function uniqueKey(string $title): string
    {
        $base = Str::slug($title) ?: 'angebot';
        $key = $base;
        $suffix = 2;

        while (Offer::withTrashed()->where('key', $key)->exists()) {
            $key = $base.'-'.$suffix++;
        }

        return $key;
    }
}
