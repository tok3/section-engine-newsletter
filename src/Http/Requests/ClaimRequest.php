<?php

namespace Tok3\SectionEngineAudience\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;
use Tok3\SectionEngineAudience\Data\OfferRequestData;
use Tok3\SectionEngineAudience\Enums\ConsentMode;
use Tok3\SectionEngineAudience\Models\Offer;
use Tok3\SectionEngineAudience\Support\OfferFormContext;

final class ClaimRequest extends FormRequest
{
    /** @var array<string, mixed> */
    public array $offerContext = [];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $context = app(OfferFormContext::class)->decrypt($this->input('context'));
        if ($context === null) {
            throw ValidationException::withMessages(['context' => __('section-engine-audience::offers.invalid_form')]);
        }
        $this->offerContext = $context;
        app()->setLocale((string) $context['locale']);
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $offer = Offer::query()->where('key', (string) $this->route('offer'))->first();

        return [
            'email' => ['required', 'string', 'max:254', config('audience.validate_dns') ? 'email:rfc,dns' : 'email:rfc'],
            'website' => ['nullable', 'string', 'max:0'],
            'context' => ['required', 'string'],
            'consent' => $offer?->consent_mode === ConsentMode::ListRequired ? ['accepted'] : ['nullable'],
            'subscribe_to_list' => ['sometimes', 'accepted'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'email.required' => __('section-engine-audience::newsletter.email_required'),
            'email.email' => __('section-engine-audience::newsletter.email_invalid'),
            'email.max' => __('section-engine-audience::newsletter.email_invalid'),
            'consent.accepted' => __('section-engine-audience::newsletter.consent_required'),
            'website.max' => __('section-engine-audience::offers.invalid_form'),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $age = now()->timestamp - (int) $this->offerContext['rendered_at'];
            if ($age < (int) config('audience.min_fill_seconds') || $age > (int) config('audience.context_ttl_hours') * 3600) {
                $validator->errors()->add('context', __('section-engine-audience::offers.invalid_form'));
            }
            if ((string) $this->offerContext['offer'] !== (string) $this->route('offer')) {
                $validator->errors()->add('context', __('section-engine-audience::offers.invalid_form'));
            }
        });
    }

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator): void
    {
        if ($this->expectsJson() || $this->offerContext === []) {
            parent::failedValidation($validator);
        }

        $offer = (string) ($this->offerContext['offer'] ?? $this->route('offer'));
        $instance = (int) ($this->offerContext['instance'] ?? 0);
        $anchor = 'leadmagnet-'.$offer.($instance === 0 ? '' : '-'.$instance);
        $target = preg_replace('/#.*$/', '', (string) $this->offerContext['url']).'#'.$anchor;
        throw new HttpResponseException(
            redirect()->to($target)
                ->with('section-engine-audience.claim.'.(string) $this->offerContext['form_id'], [
                    'context' => $this->offerContext,
                    'errors' => $validator->errors()->toArray(),
                    'email' => $this->input('email'),
                ])
                ->withHeaders([
                    'Cache-Control' => 'no-store, private',
                    'Referrer-Policy' => 'no-referrer',
                    'X-Robots-Tag' => 'noindex, nofollow',
                ]),
        );
    }

    public function offerData(): OfferRequestData
    {
        return new OfferRequestData(
            (string) $this->validated('email'),
            (string) $this->offerContext['locale'],
            is_int($this->offerContext['page_id']) ? $this->offerContext['page_id'] : null,
            (string) $this->offerContext['url'],
            is_string($this->offerContext['source_tag']) ? $this->offerContext['source_tag'] : null,
            $this->boolean('subscribe_to_list'),
            is_string($this->offerContext['consent_snapshot']) ? $this->offerContext['consent_snapshot'] : null,
        );
    }
}
