<div class="space-y-6 text-center">
    <div>
        <h2 class="text-xl font-semibold">{{ __('section-engine-audience::offers.empty.heading') }}</h2>
        <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">{{ __('section-engine-audience::offers.empty.description') }}</p>
    </div>
    <div class="grid gap-3 md:grid-cols-3">
        <div class="rounded-xl border border-gray-200 p-4 dark:border-white/10">
            <strong>{{ __('section-engine-audience::offers.empty.step_title') }}</strong>
        </div>
        <div class="rounded-xl border border-gray-200 p-4 dark:border-white/10">
            <strong>{{ __('section-engine-audience::offers.empty.step_resource') }}</strong>
        </div>
        <div class="rounded-xl border border-gray-200 p-4 dark:border-white/10">
            <strong>{{ __('section-engine-audience::offers.empty.step_publish') }}</strong>
        </div>
    </div>
    <x-filament::button :href="$createUrl" tag="a">
        {{ __('section-engine-audience::offers.empty.action') }}
    </x-filament::button>
</div>
