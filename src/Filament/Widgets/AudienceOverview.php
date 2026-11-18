<?php

namespace Tok3\SectionEngineAudience\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Tok3\SectionEngine\Support\SectionEngineAccess;
use Tok3\SectionEngineAudience\Enums\ClaimStatus;
use Tok3\SectionEngineAudience\Models\Claim;

class AudienceOverview extends StatsOverviewWidget
{
    public static function canView(): bool
    {
        return app(SectionEngineAccess::class)->allows();
    }

    /** @return array{status: array<string, int>, offers: array<string, int>, lists: array<string, int>, sources: array<string, int>, pages: array<string, int>} */
    public function counts(): array
    {
        abort_unless(static::canView(), 403);
        $claims = Claim::query()->with('offer.list')->get();

        return [
            'status' => [
                'requested' => $claims->where('status', ClaimStatus::Pending)->count(),
                'confirmed' => $claims->where('status', ClaimStatus::Confirmed)->count(),
                'fulfilled' => $claims->where('status', ClaimStatus::Fulfilled)->count(),
                'failed' => $claims->where('status', ClaimStatus::Failed)->count(),
            ],
            'offers' => $claims->countBy(fn (Claim $claim): string => $claim->offer->title)->all(),
            'lists' => $claims->filter(fn (Claim $claim): bool => $claim->offer->list !== null)->countBy(fn (Claim $claim): string => $claim->offer->list->name)->all(),
            'sources' => $claims->countBy(fn (Claim $claim): string => $claim->source_tag ?? '—')->all(),
            'pages' => $claims->countBy(fn (Claim $claim): string => (string) ($claim->source_page_id ?? '—'))->all(),
        ];
    }

    protected function getStats(): array
    {
        $status = $this->counts()['status'];

        return [
            Stat::make(__('section-engine-audience::admin.requested_at'), $status['requested']),
            Stat::make(__('section-engine-audience::admin.confirmed_at'), $status['confirmed']),
            Stat::make('Erfüllt', $status['fulfilled']),
            Stat::make('Fehlgeschlagen', $status['failed']),
        ];
    }
}
