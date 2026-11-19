<style>
    [data-sea-audience-empty-state] {
        display: grid;
        gap: 1.5rem;
        justify-items: center;
        margin-inline: auto;
        max-width: 64rem;
        padding: 1.5rem;
        text-align: center;
        width: 100%;
    }
    [data-sea-audience-empty-state] h2,
    [data-sea-audience-empty-state] p {
        margin: 0;
    }
    [data-sea-audience-empty-state] h2 {
        font-size: 1.25rem;
        font-weight: 600;
    }
    [data-sea-audience-empty-state] p {
        margin-top: .5rem;
    }
    [data-sea-audience-empty-steps] {
        align-items: stretch;
        display: grid;
        gap: 1rem;
        grid-auto-rows: 1fr;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        width: 100%;
    }
    [data-sea-audience-empty-step] {
        align-items: center;
        border: 1px solid currentColor;
        border-color: color-mix(in srgb, currentColor 18%, transparent);
        border-radius: .75rem;
        display: flex;
        justify-content: center;
        min-height: 6.5rem;
        padding: 1rem;
    }
    @media (max-width: 48rem) {
        [data-sea-audience-empty-steps] {
            grid-template-columns: 1fr;
        }
    }
</style>

<div data-sea-audience-empty-state>
    <div>
        <h2>{{ __('section-engine-audience::offers.empty.heading') }}</h2>
        <p>{{ __('section-engine-audience::offers.empty.description') }}</p>
    </div>
    <div data-sea-audience-empty-steps>
        <div data-sea-audience-empty-step>
            <strong>{{ __('section-engine-audience::offers.empty.step_title') }}</strong>
        </div>
        <div data-sea-audience-empty-step>
            <strong>{{ __('section-engine-audience::offers.empty.step_resource') }}</strong>
        </div>
        <div data-sea-audience-empty-step>
            <strong>{{ __('section-engine-audience::offers.empty.step_publish') }}</strong>
        </div>
    </div>
    <x-filament::button :href="$createUrl" tag="a">
        {{ __('section-engine-audience::offers.empty.action') }}
    </x-filament::button>
</div>
