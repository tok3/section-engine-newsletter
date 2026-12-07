<style data-sea-newsletter-styles>
:where(.sea-newsletter) {
    --sea-color: currentColor;
    --sea-border: 1px solid currentColor;
    --sea-radius: .375rem;
    --sea-gap: .75rem;
    --sea-padding: .625rem .75rem;
    /* Avoid currentColor background tokens: they resolve after the button's own color is applied. */
    --sea-button-bg: transparent;
    --sea-button-color: currentColor;
    --sea-focus: 2px solid currentColor;
    --sea-max-width: 32rem;
    color: var(--sea-color);
    font-family: inherit;
    font-size: inherit;
    max-width: var(--sea-max-width);
}
:where(.sea-newsletter, .sea-newsletter *) {
    box-sizing: border-box;
}
:where(.sea-newsletter__form, .sea-newsletter__field) {
    display: grid;
    gap: calc(var(--sea-gap) / 2);
}
:where(.sea-newsletter__form) {
    gap: var(--sea-gap);
}
:where(.sea-newsletter__brand) {
    border-bottom: 3px solid var(--sea-brand-accent, currentColor);
    margin-bottom: var(--sea-gap);
    padding-bottom: var(--sea-gap);
    width: fit-content;
}
:where(.sea-newsletter__brand-logo) {
    display: block;
    height: auto;
    max-height: 80px;
    max-width: min(100%, 280px);
}
:where(.sea-newsletter__brand-name) {
    font: inherit;
    font-size: 1.25rem;
}
:where(.sea-newsletter__label) {
    font: inherit;
    font-weight: 600;
}
:where(.sea-newsletter__input) {
    appearance: none;
    background: Canvas;
    border: 1px solid currentColor;
    border: var(--sea-border);
    border-radius: var(--sea-radius);
    color: inherit;
    font: inherit;
    min-height: 44px;
    padding: var(--sea-padding);
    width: 100%;
}
:where(.sea-newsletter__field--checkbox) {
    align-items: center;
    grid-template-columns: auto 1fr;
    min-height: 44px;
}
:where(.sea-newsletter__checkbox) {
    accent-color: currentColor;
    height: 1.25rem;
    margin: 0;
    width: 1.25rem;
}
:where(.sea-newsletter__field--checkbox .sea-newsletter__error) {
    grid-column: 1 / -1;
}
:where(.sea-newsletter__title) {
    font: inherit;
    font-size: 1.5rem;
    font-weight: 600;
    line-height: 1.25;
    margin: 0 0 .5rem;
}
:where(.sea-newsletter__text) {
    margin: 0 0 var(--sea-gap);
}
:where(.sea-newsletter__message .sea-newsletter__text:last-child) {
    margin-bottom: 0;
}
:where(.sea-newsletter__email) {
    background: color-mix(in srgb, currentColor 12%, transparent);
    color: inherit;
    padding: 0 .2em;
}
:where(.sea-newsletter__change) {
    margin: var(--sea-gap) 0 0;
}
:where(.sea-newsletter--page) {
    display: grid;
    gap: var(--sea-gap);
    margin-inline: auto;
    max-width: 40rem;
    padding-block: clamp(2rem, 8vh, 5rem);
    width: calc(100% - 2rem);
}
:where(.sea-newsletter--page > *) {
    margin: 0;
}
:where(.sea-newsletter__consent) {
    margin: 0;
}
:where(.sea-newsletter__button) {
    align-items: center;
    background: var(--sea-button-bg);
    border: var(--sea-border);
    border-radius: var(--sea-radius);
    color: var(--sea-button-color);
    cursor: pointer;
    display: inline-flex;
    font: inherit;
    font-weight: 600;
    justify-content: center;
    min-height: 44px;
    padding: var(--sea-padding);
    text-align: center;
    text-decoration: none;
}
:where(.sea-newsletter--page .sea-newsletter__button) {
    width: fit-content;
}
:where(.sea-newsletter__button:hover) {
    background: var(--sea-button-hover-bg, transparent);
}
:where(.sea-newsletter__input:focus-visible, .sea-newsletter__checkbox:focus-visible, .sea-newsletter__button:focus-visible, .sea-newsletter a:focus-visible, .sea-newsletter__message:focus-visible) {
    outline: var(--sea-focus);
    outline-offset: 3px;
}
:where(.sea-newsletter__error) {
    font-size: .875em;
    font-weight: 600;
}
:where(.sea-newsletter__error:empty, .sea-newsletter__message:empty) {
    display: none;
}
:where(.sea-newsletter__message:not(:empty)) {
    border-inline-start: var(--sea-border);
    padding: var(--sea-padding);
}
:where(.sea-newsletter__honeypot) {
    height: 1px;
    left: -10000px;
    overflow: hidden;
    position: absolute;
    width: 1px;
}
:where(.sea-newsletter--compact .sea-newsletter__form) {
    align-items: end;
    grid-template-columns: minmax(12rem, 1fr) auto;
}
:where(.sea-newsletter--compact .sea-newsletter__field--email) {
    grid-column: 1;
    grid-row: 1;
}
:where(.sea-newsletter--compact .sea-newsletter__button) {
    grid-column: 2;
    grid-row: 1;
}
:where(.sea-newsletter--compact .sea-newsletter__consent, .sea-newsletter--compact .sea-newsletter__field--checkbox, .sea-newsletter--compact .sea-newsletter__message) {
    grid-column: 1 / -1;
}
:where(.sea-newsletter--page form) {
    display: grid;
    gap: var(--sea-gap);
}
@supports (color: color-mix(in srgb, currentColor 55%, transparent)) {
    :where(.sea-newsletter) {
        --sea-border: 1px solid color-mix(in srgb, currentColor 55%, transparent);
    }
    :where(.sea-newsletter__button:hover) {
        background: var(--sea-button-hover-bg, color-mix(in srgb, currentColor 8%, transparent));
    }
}
@media (max-width: 36rem) {
    :where(.sea-newsletter--compact .sea-newsletter__form) {
        grid-template-columns: 1fr;
    }
    :where(.sea-newsletter--compact .sea-newsletter__field--email, .sea-newsletter--compact .sea-newsletter__button) {
        grid-column: 1;
        grid-row: auto;
    }
}
</style>
