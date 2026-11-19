<?php

namespace Tok3\SectionEngineAudience\Services;

use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tok3\SectionEngine\Support\SectionEngineAccess;
use Tok3\SectionEngineAudience\Actions\Contacts\EraseContact;
use Tok3\SectionEngineAudience\Models\Contact;
use Tok3\SectionEngineAudience\Models\Subscription;

class ManageContacts
{
    public function authorize(): void
    {
        abort_unless(app(SectionEngineAccess::class)->allows(), 403);
    }

    public function unsubscribe(Contact $contact, int $subscriptionId): void
    {
        $this->authorize();
        DB::transaction(function () use ($contact, $subscriptionId): void {
            $subscription = $contact->subscriptions()->findOrFail($subscriptionId);
            app(UnsubscribeSubscription::class)->handle($subscription, request());
            $this->audit($subscription, 'unsubscribe');
        });
    }

    public function erase(Contact $contact): void
    {
        $this->authorize();
        app(EraseContact::class)->handle($contact);
    }

    private function audit(Subscription $subscription, string $action): void
    {
        $subscription->events()->create(['type' => 'admin_action', 'tag' => $subscription->tag, 'source_page_id' => $subscription->source_page_id,
            'source_url' => $subscription->source_url, 'ip' => request()->ip(), 'user_agent' => request()->userAgent(),
            'meta' => ['action' => $action, 'actor_id' => Filament::auth()->id()]]);
    }

    /**
     * @param  Builder<Subscription>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<Subscription>
     */
    public function filter(Builder $query, array $filters): Builder
    {
        foreach (['list_id', 'status', 'tag', 'source_page_id'] as $field) {
            if (filled($filters[$field] ?? null)) {
                $query->where($field, $filters[$field]);
            }
        }
        if (filled($filters['from'] ?? null)) {
            $query->whereDate('requested_at', '>=', $filters['from']);
        }
        if (filled($filters['until'] ?? null)) {
            $query->whereDate('requested_at', '<=', $filters['until']);
        }

        return $query;
    }

    /**
     * @param  Builder<Contact>  $query
     * @param  array<string, mixed>  $filters
     */
    public function csv(Builder $query, array $filters = []): StreamedResponse
    {
        $this->authorize();

        return response()->streamDownload(function () use ($query, $filters): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['email', 'list', 'status', 'tag', 'source_page_id', 'source_url', 'requested_at', 'confirmed_at', 'unsubscribed_at'], ',', '"', '');
            foreach ((clone $query)->lazyById(200) as $contact) {
                foreach ($this->filter($contact->subscriptions()->getQuery(), $filters)->with('list')->get() as $subscription) {
                    $row = [$contact->email, $subscription->list->key, $subscription->status->value, $subscription->tag, $subscription->source_page_id, $subscription->source_url, $subscription->requested_at->toIso8601String(), $subscription->confirmed_at?->toIso8601String(), $subscription->unsubscribed_at?->toIso8601String()];
                    $row = array_map(fn ($value) => is_string($value) && preg_match('/^[=+@\-\t\r]/', $value) ? "'".$value : $value, $row);
                    fputcsv($stream, $row, ',', '"', '');
                }
            }
            fclose($stream);
        }, 'audience-contacts.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
