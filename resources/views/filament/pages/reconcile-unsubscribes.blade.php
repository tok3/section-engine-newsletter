<x-filament-panels::page>
    <div class="space-y-6">
        <div class="rounded-xl border border-warning-300 bg-warning-50 p-4 text-sm text-warning-900 dark:border-warning-700 dark:bg-warning-950 dark:text-warning-100">
            {{ __('section-engine-audience::sync.impact_warning') }}
        </div>

        <form wire:submit="previewSync" class="space-y-6">
            {{ $this->form }}

            <x-filament::button type="submit">
                {{ __('section-engine-audience::sync.preview_action') }}
            </x-filament::button>
        </form>

        @if ($preview)
            <section class="space-y-3 rounded-xl border border-gray-200 p-4 dark:border-gray-700" aria-live="polite">
                <h2 class="text-lg font-semibold">{{ __('section-engine-audience::sync.preview_heading') }}</h2>
                @if ($preview['requiresHighImpactConfirmation'])
                    <div class="rounded-xl border border-danger-300 bg-danger-50 p-4 font-semibold text-danger-900 dark:border-danger-700 dark:bg-danger-950 dark:text-danger-100" role="alert">
                        {{ __('section-engine-audience::sync.high_impact_warning', ['affected' => $preview['willUnsubscribe'], 'confirmed' => $preview['confirmedSubscriptions']]) }}
                    </div>
                @endif
                <dl class="grid gap-2 sm:grid-cols-2">
                    @foreach (['inputRows', 'validAddresses', 'duplicateRows', 'invalidRows', 'blankRows', 'knownAddresses', 'unknownAddresses', 'willUnsubscribe', 'alreadyUnsubscribed', 'notConfirmed', 'protectedAfterCutoff'] as $key)
                        <div><dt class="font-medium">{{ __('section-engine-audience::sync.counts.'.$key) }}</dt><dd>{{ $preview[$key] }}</dd></div>
                    @endforeach
                </dl>

                <x-filament::button type="button" color="danger" wire:click="executeSync">
                    {{ __('section-engine-audience::sync.execute_action') }}
                </x-filament::button>
            </section>
        @endif

        @if ($result)
            <div class="rounded-xl border border-success-300 bg-success-50 p-4 text-success-900 dark:border-success-700 dark:bg-success-950 dark:text-success-100" aria-live="polite">
                {{ __('section-engine-audience::sync.result', ['count' => $result['unsubscribed'], 'unknown' => $result['unknownAddresses']]) }}
            </div>
        @endif
    </div>
</x-filament-panels::page>
