# Audience Admin UX Design

## Intent

The Audience backend must be understandable to non-technical operators. Forms
must not leave masonry gaps, contact details must present proof as readable
facts rather than model JSON, and subscriptions must start only through public
list or offer forms.

## Approved design

- Full-page Audience forms use one responsive grid: one column by default and
  two columns on large screens. Each desktop column is an independent vertical
  stack, so unequal panel heights cannot create holes between panels.
- Offer basics and consent stay at the top. `Active`, list/consent and the
  expanded publishing section with its copyable automatic page URL are visible
  without opening collapsed advanced panels. Delivery, data transfer, copy and
  post-confirmation settings remain below in logical stacks.
- The contact view shows contact facts, one readable card per list membership,
  requested offers and one chronological, plain-language event timeline. It
  includes timestamps, source page/URL/tag, historic consent text and available
  technical proof such as IP and user agent, but never dumps model JSON.
- **Nachweis exportieren** opens a protected, printable proof view containing
  the same structured evidence. Browser printing provides PDF or paper output.
- The legacy **Bestätigung anfordern** backend action and its service entry
  point, tests, translations and operator documentation are removed. Audience
  subscriptions begin only through list forms or automatic offer pages.

## Constraints and non-goals

- No dependency on Section Engine Editorial and no Core workaround.
- No new role, policy, import or direct-confirmation path.
- Existing authorization, proof retention and append-only event storage remain
  unchanged.
- The UI remains consumer-neutral and uses Filament/package views only.

## Approaches considered

- **Independent responsive column stacks (selected):** preserves desktop
  overview while removing masonry holes and collapses naturally on mobile.
- One full-width stack: gap-free but makes desktop forms unnecessarily long.
- Tabs: compact but hides important state and publishing controls.
