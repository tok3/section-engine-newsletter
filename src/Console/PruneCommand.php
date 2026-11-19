<?php

namespace Tok3\SectionEngineAudience\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Tok3\SectionEngineAudience\Enums\ClaimStatus;
use Tok3\SectionEngineAudience\Models\AccessGrant;
use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Models\OfferTestRun;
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
            Subscription::query()->where('status', 'pending')->whereNull('confirmed_at')->where('requested_at', '<', now()->subDays(config('audience.prune.pending_days')))->delete();
            Claim::query()
                ->where('status', ClaimStatus::Pending)
                ->whereNull('confirmed_at')
                ->where('requested_at', '<', now()->subDays((int) config('audience.prune.pending_claim_days')))
                ->delete();

            $expiredGrants = AccessGrant::query()->where('expires_at', '<', now()->subDays((int) config('audience.prune.expired_access_days')));
            Claim::query()
                ->whereIn('id', (clone $expiredGrants)->select('claim_id'))
                ->update(['status' => ClaimStatus::Expired, 'expired_at' => now(), 'updated_at' => now()]);
            $expiredGrants->delete();

            $testCutoff = now()->subDays((int) config('audience.prune.expired_test_run_days', 7));
            OfferTestRun::query()
                ->where('confirmation_expires_at', '<', $testCutoff)
                ->where(fn ($query) => $query->whereNull('access_expires_at')->orWhere('access_expires_at', '<', $testCutoff))
                ->delete();

            $old = Subscription::query()->where('status', 'unsubscribed')->where('unsubscribed_at', '<', now()->subYears(config('audience.prune.unsubscribed_proof_years')));
            DB::table('section_engine_audience_events')->whereIn('subscription_id', (clone $old)->select('id'))->update(['ip' => null, 'user_agent' => null]);
            $old->update(['requested_ip' => null, 'requested_user_agent' => null, 'confirmed_ip' => null, 'confirmed_user_agent' => null, 'unsubscribed_ip' => null]);
        });

        return self::SUCCESS;
    }
}
