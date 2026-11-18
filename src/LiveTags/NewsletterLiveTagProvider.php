<?php

namespace Tok3\SectionEngineAudience\LiveTags;

use Illuminate\Http\Request;
use Tok3\SectionEngine\Contracts\LiveTagProvider;
use Tok3\SectionEngine\Support\LiveTag;
use Tok3\SectionEngine\Support\LiveTokenRenderContext;
use Tok3\SectionEngineAudience\Http\Middleware\PrivateNewsletterFeedback;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Support\FormContext;
use Tok3\SectionEngineAudience\Support\ListTextDefaults;

class NewsletterLiveTagProvider implements LiveTagProvider
{
    /** @var \WeakMap<Request, array{script: bool, styles: bool}>|null */
    private static ?\WeakMap $assets = null;

    public function prefix(): string
    {
        return 'newsletter';
    }

    public function label(): string
    {
        return 'Newsletter';
    }

    public function render(LiveTag $tag, LiveTokenRenderContext $context): string
    {
        $list = NewsletterList::query()->where('key', $tag->argument)->where('active', true)->first();
        if (! $list) {
            return $context->editorPreview || config('section-engine.design_mode')
                ? '<mark data-section-engine-audience-missing="'.e($tag->argument).'">'.e($tag->placeholder).'</mark>' : '';
        }
        $variants = config('section-engine-audience.views.variants');
        $variant = array_key_exists($tag->option('variant', 'default'), $variants) ? $tag->option('variant', 'default') : 'default';
        $assets = self::$assets ??= new \WeakMap;
        $state = $assets[request()] ?? ['script' => false, 'styles' => false];
        $includeScript = ! $context->editorPreview && ! $state['script'];
        $includeStyles = (bool) config('section-engine-audience.styles', true) && ! $state['styles'];
        $assets[request()] = [
            'script' => $state['script'] || $includeScript,
            'styles' => $state['styles'] || $includeStyles,
        ];
        if (! $context->editorPreview && session('section-engine-audience.confirmed') === $list->key) {
            return view('section-engine-audience::form.confirmed', [
                'locale' => $context->locale,
                'message' => __('section-engine-audience::newsletter.confirmed', [], $context->locale),
                'autofocus' => $includeScript,
                'includeScript' => $includeScript,
                'includeStyles' => $includeStyles,
            ])->render();
        }

        $formContext = app(FormContext::class);
        $data = $formContext->create($list, $context, $tag->option('tag'));

        $feedback = [];
        foreach (session('section-engine-audience', []) as $formId => $entry) {
            $previous = $entry['context'] ?? [];
            if (($previous['list'] ?? null) === $data['list'] && ($previous['tag'] ?? null) === $data['tag']
                && ($previous['url'] ?? null) === $data['url'] && ($previous['page_id'] ?? null) === $data['page_id']
                && ($previous['instance'] ?? null) === $data['instance']) {
                $feedback = $entry + ['form_id' => $formId];
                break;
            }
        }

        if (isset($feedback['message'])) {
            request()->attributes->set(PrivateNewsletterFeedback::ATTRIBUTE, true);
            $previous = $feedback['context'] ?? [];

            return view('section-engine-audience::form.success', [
                'formId' => $feedback['form_id'],
                'anchor' => 'newsletter-'.$data['list'].'-'.$data['instance'],
                'locale' => $data['locale'],
                'title' => $feedback['title'] ?? null,
                'message' => $feedback['message'],
                'email' => $feedback['email'] ?? null,
                'changeUrl' => explode('#', (string) ($previous['url'] ?? $data['url']), 2)[0].'#newsletter-'.$data['list'].'-'.$data['instance'],
                'changeLabel' => __('section-engine-audience::newsletter.change_address', [], $data['locale']),
                'includeScript' => $includeScript,
                'includeStyles' => $includeStyles,
            ])->render();
        }

        return view($variants[$variant], ['feedback' => $feedback,
            'list' => $list, 'data' => $data, 'encryptedContext' => $formContext->encrypt($data),
            'preview' => $context->editorPreview, 'variant' => $variant, 'includeScript' => $includeScript,
            'includeStyles' => $includeStyles,
            'consent' => FormContext::localized($list->consent_text, $context->locale, ListTextDefaults::forLocale($context->locale)['consent_text']),
            'checkboxLabel' => __('section-engine-audience::newsletter.checkbox', [], $context->locale),
        ])->render();
    }

    public function insertOptions(): array
    {
        return NewsletterList::query()->where('active', true)->orderBy('name')->get()->map(fn (NewsletterList $list): array => [
            'label' => $list->name, 'snippet' => '{{ newsletter:'.$list->key.' }}',
        ])->all();
    }
}
