<?php

namespace Tok3\SectionEngineAudience\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Tok3\SectionEngineAudience\Models\Subscription;

class PruneCommand extends Command
{
    protected $signature = 'section-engine-audience:prune';

    public function getDescription(): string
    {
        return __('section-engine-audience::admin.prune_description');
    }

    public function handle(): int
    {
        DB::transaction(function (): void {
            Subscription::query()->where('status', 'pending')->whereNull('confirmed_at')->where('requested_at', '<', now()->subDays(config('section-engine-audience.prune.pending_days')))->delete();
            $old = Subscription::query()->where('status', 'unsubscribed')->where('unsubscribed_at', '<', now()->subYears(config('section-engine-audience.prune.unsubscribed_proof_years')));
            DB::table('section_engine_audience_events')->whereIn('subscription_id', (clone $old)->select('id'))->update(['ip' => null, 'user_agent' => null]);
            $old->update(['requested_ip' => null, 'requested_user_agent' => null, 'confirmed_ip' => null, 'confirmed_user_agent' => null, 'unsubscribed_ip' => null]);
        });

        return self::SUCCESS;
    }
}
