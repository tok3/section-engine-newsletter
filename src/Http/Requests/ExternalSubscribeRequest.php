<?php

namespace Tok3\SectionEngineAudience\Http\Requests;

use Illuminate\Validation\Validator;
use Tok3\SectionEngineAudience\Http\Middleware\ExternalEmbedCors;
use Tok3\SectionEngineAudience\Models\ExternalEmbed;
use Tok3\SectionEngineAudience\Support\ExternalOrigin;

class ExternalSubscribeRequest extends SubscribeRequest
{
    public function withValidator(Validator $validator): void
    {
        parent::withValidator($validator);

        $validator->after(function (Validator $validator): void {
            $embed = $this->route('embed');
            $origin = $this->attributes->get(ExternalEmbedCors::ORIGIN_ATTRIBUTE);
            $sourceOrigin = ExternalOrigin::fromPageUrl($this->formContext['url'] ?? null);
            if (! $embed instanceof ExternalEmbed
                || ($this->formContext['external_embed'] ?? null) !== $embed->key
                || ($this->formContext['list'] ?? null) !== $embed->list->key
                || ! is_string($origin)
                || $sourceOrigin !== $origin
                || ! $embed->allowsPageUrl($this->formContext['url'] ?? null)) {
                $validator->errors()->add('context', __('section-engine-audience::newsletter.invalid_form'));
            }
        });
    }
}
