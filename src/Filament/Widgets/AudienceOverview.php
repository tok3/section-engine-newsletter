<?php

namespace Tok3\SectionEngineAudience\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Tok3\SectionEngine\Support\SectionEngineAccess;
use Tok3\SectionEngineAudience\Enums\ClaimStatus;
use Tok3\SectionEngineAudience\Enums\DeliveryStatus;
use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Models\Delivery;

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

    /** @return array{count: int, minutes: int} */
    public function queuedDeliveryWarning(): array
    {
        $minutes = max(1, (int) config('audience.delivery_queue_warning_minutes', 5));

        return [
            'count' => Delivery::query()
                ->where('status', DeliveryStatus::Queued)
                ->where('created_at', '<=', now()->subMinutes($minutes))
                ->count(),
            'minutes' => $minutes,
        ];
    }

    protected function getStats(): array
    {
        $status = $this->counts()['status'];

        $stats = [
            Stat::make(__('section-engine-audience::admin.requested_at'), $status['requested']),
            Stat::make(__('section-engine-audience::admin.confirmed_at'), $status['confirmed']),
            Stat::make('Erfüllt', $status['fulfilled']),
            Stat::make('Fehlgeschlagen', $status['failed']),
        ];

        $warning = $this->queuedDeliveryWarning();
        if ($warning['count'] > 0) {
            $stats[] = Stat::make(__('section-engine-audience::queue.stuck_title'), $warning['count'])
                ->description(__('section-engine-audience::queue.stuck_help', ['minutes' => $warning['minutes']]))
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color('warning');
        }

        return $stats;
    }
}
