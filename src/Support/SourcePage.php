<?php

namespace Tok3\SectionEngineAudience\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\HtmlString;
use Tok3\SectionEngineAudience\Models\Subscription;

class SourcePage
{
    public function label(Subscription $subscription): string
    {
        $page = null;
        $model = config('section-engine.models.page');
        if ($subscription->source_page_id && is_string($model) && is_subclass_of($model, Model::class)) {
            $query = (new $model)->newQuery();
            if (in_array(SoftDeletes::class, class_uses_recursive($model), true)) {
                $query->withoutGlobalScope(SoftDeletingScope::class);
            }
            $page = $query->find($subscription->source_page_id);
        }

        return (string) ($page ? $page->getAttribute('title') : ($subscription->source_page_id ? __('section-engine-audience::admin.page_deleted') : __('section-engine-audience::admin.no_page')));
    }

    public function html(Subscription $subscription): HtmlString
    {
        $label = $this->label($subscription);
        $url = $subscription->source_url;
        $safe = is_string($url) && in_array(strtolower(parse_url($url, PHP_URL_SCHEME) ?: ''), ['https', 'http'], true);

        return new HtmlString(e($label).($url ? ' · '.($safe ? '<a href="'.e($url).'" rel="noreferrer">'.e($url).'</a>' : e($url)) : ''));
    }
}
