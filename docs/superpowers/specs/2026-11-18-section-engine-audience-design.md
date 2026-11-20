# Section Engine Audience – Product and Package Design (Revision 2)

**Status:** Approved direction after senior review, 2026-11-18
**Editor UX amendment:** Revision 2.1, approved with Tobias, 2026-11-19
**Supersedes:** Draft of 2026-11-18 (Revision 1)
**New package:** `tok3/section-engine-audience`
**New namespace:** `Tok3\SectionEngineAudience`
**Working repository:** the existing `section-engine-newsletter` repository and its Git history
**Legacy release:** `tok3/section-engine-newsletter` v1.4.0, frozen
**Depends on:** Laravel 11–13, Filament 5, and Section Engine Core only

## Intent

Turn the proven Section Engine Newsletter signup collector into a standalone,
editor-operated audience and lead-magnet plugin. A non-technical operator must
be able to create a topic list, add an offer (for example a PDF for one video
episode), copy a ready-to-use link, and publish it — without building pages and
without asking a developer.

The package collects contacts and defensible double-opt-in proof and delivers
the specifically requested resource. It does not send newsletters or campaigns.

## Changes from Revision 1 (review decisions)

1. **Offer consent modes** are configurable per offer (required list, optional
   list, no list) with plain-language explanation in the UI. The package provides
   the mechanism; the operator decides how to use it.
2. **Fulfilment and access are separated.** Fulfilment happens once per claim;
   the access link is reusable until it expires. After expiry the visitor simply
   requests the offer again.
3. **Already verified contacts receive the resource directly** by email when no
   new consent is needed — no second confirmation click.
4. **Internal destinations are not access-protected** in 1.0; the UI says so.
5. **Erasure:** default deletes everything; optional hashed suppression entry.
6. **Claim renewal rule and per-address resend cooldown** are defined.
7. **No own permission system.** All backend users may use all features. The only
   sensitive feature (personal data in external URLs) is disabled by config and
   guarded by an overridable Laravel gate.
8. **Prepared connections / secure handoff are removed from 1.0.** No target system
   exists. External redirects are anonymous or parameterized only.
9. **Automatic offer pages** with copyable links; no page building required.
10. **Source attribution via whitelisted URL parameter.**
11. **List export** (CSV) and **"Abmeldungen abgleichen"** (unsubscribe sync from an
    external mailer). No general contact import.
12. **Rollout:** Camindu is the first consumer. Leibnizer stays on Newsletter
    v1.4.0 for now and switches soon by fresh installation. The legacy package
    receives no fixes.
13. **Licensing:** no license check in code; the package stays distribution-neutral.

## Confirmed context and constraints

- Current Newsletter consumers: Leibnizer development and Leibnizer live. There are
  no real collected leads that must be preserved. If any appear before the switch,
  they are transferred by CSV.
- Camindu is the first Audience consumer and product-use test.
- Audience depends on Section Engine Core, never on Section Engine Editorial. Any
  future Editorial integration is a separate bridge package.
- Section Engine Core has **no permission/role system**. Audience does not add one.
- Features, labels, routes, storage, and documentation stay generic (nothing
  Leibnizer- or Camindu-specific).
- Composer-first installation without a consumer-side Node build.
- Everyday work is self-service. Technical setup happens once (config, mail, disk).

## Goals

1. Preserve the tested list, contact, double-opt-in, unsubscribe, consent-proof,
   export, localization, and accessible-form behaviour of Newsletter v1.4.0.
2. Add offers that deliver a private file, an internal destination, or an external
   link after confirmation.
3. Treat every offer request as its own claim.
4. Make offer creation a one-screen task: title, file/target, save, copy link.
5. Support series of offers under one topic list (e.g. one PDF per video episode).
6. Keep bulk sending, campaigns and marketing automation outside the package, while
   providing clean export and unsubscribe sync for external mailers.

## Non-goals (1.0)

- No campaign composer, scheduling, mass or drip sending, bounce processing, or
  newsletter analytics. (Planned as a **separate package** later, with pluggable
  transports such as own SMTP, Mandrill, Postmark, SES.)
- No Mailchimp/Brevo/CRM API synchronization.
- No general contact import.
- No public accounts, member area, **download library**, paid access.
- No **cookie-based recognition** of known contacts.
- No **prepared connections / server-to-server handoff**.
- No access-protected internal pages.
- No permission/role system.
- No DRM, no editor-entered code, no Editorial dependency.
- No license enforcement in code.
- No maintenance of Newsletter v1.4.0.

## Anti-goals

The project fails even if it technically works when:

- An editor needs a developer or must build a page to publish a new lead magnet.
- List, source tag, offer, and delivery action are conflated into one mutable string.
- Raw email addresses are added to external URLs without the operator having
  deliberately enabled that feature.
- A claim is fulfilled twice (duplicate delivery mail, duplicate records) because of
  retries or repeated clicks.
- Removing Audience breaks ordinary Section Engine pages.
- Newsletter v1.4.0 behaviour regresses.

## Domain language

- **Contact:** one normalized email identity.
- **Verified contact:** a contact who has confirmed at least one subscription or
  claim by clicking a confirmation link (or whose address was verified through a
  delivered claim) and has not been erased.
- **List:** a topic/audience purpose with localized consent and confirmation copy
  (e.g. "Haushaltstricks", "KI für Einsteiger"). Lists are independent consents.
- **Subscription:** a contact's consent state for one list.
- **Consent event:** append-only proof of request, mail, confirmation,
  unsubscribe, sync-unsubscribe, or admin action.
- **Offer:** an editor-managed resource (PDF, internal page, external link),
  optionally attached to one list.
- **Consent mode:** how an offer relates to its list (see below).
- **Claim:** one contact requesting one offer from one source.
- **Fulfilment:** the one-time act of granting access to a confirmed claim and
  sending the delivery mail.
- **Access link:** reusable, expiring link to the resource of a fulfilled claim.
- **Source tag:** attribution metadata only; never selects an action.

## Package and compatibility strategy

Audience starts at `1.0.0` and is rebranded throughout (Composer name, namespace,
provider/plugin classes, config key, translations, routes, commands, views, CSS
hooks, table prefix `section_engine_audience_*`, docs, tests). Development happens
in the existing repository; before release the full history is pushed to a new
`section-engine-audience` remote and the old repository is marked as superseded.

No automatic migration of legacy Newsletter data. Consumers recreate lists through
setup; any real contacts are transferred via CSV. Old tables are removed only in an
explicit rollout step per consumer.

Live Tag providers:

```text
{{ newsletter:leibnizer }}                       pure list signup (kept for compatibility)
{{ newsletter:leibnizer tag=artikel variant=compact }}
{{ leadmagnet:folge-2 }}                         offer form
{{ leadmagnet:folge-2 variant=compact }}
```

Active lists and offers appear in Section Engine's **Plugin-Tag einfügen** picker
under **Newsletter-Anmeldungen** and **Angebote / Lead-Magneten**. Embedding via tag
is optional; every offer can also be published through its automatic offer page.

## Data model

Exact column types and indexes are left to the implementation plan.

### Lists, contacts, subscriptions, consent events

Ported from Newsletter v1.4.0 under the Audience prefix with unchanged guarantees:
soft-deletable lists with localized copy; normalized contacts that can be
permanently erased; unique subscription per contact and list with pending /
confirmed / unsubscribed state and consent snapshots; append-only consent events;
anti-enumeration public responses.

Contacts get an opaque public reference independent of ID and email.

### Offers

An offer contains:

- generated, editable unique key (globally unique, used in tags and URLs) and title;
- optional list (`null` allowed only in consent mode "no list");
- **consent mode**:
  - `list_required` — "Newsletter als Gegenleistung": subscribing to the list is the
    condition for receiving the resource. The form copy states this explicitly.
  - `list_optional` — the resource is delivered in any case; a separate, unticked
    checkbox offers the list subscription.
  - `no_list` — delivery only; the email address is verified, no list subscription.
  Each mode shows a short plain-language explanation in the admin UI. The package
  does not judge which mode an operator uses.
- optional description, default source tag, active state;
- presentation variants (default, compact);
- localized copy: heading, intro, CTA, consent text, confirmation mail, result
  page, delivery mail (sensible defaults, overrides optional);
- delivery type and validated configuration;
- access lifetime (default 7 days, configurable per offer);
- automatic offer page enabled (default on);
- allowed source values for URL attribution (optional);
- timestamps, soft deletion.

### Delivery types

1. **Private file** — uploaded in the offer form to a configured **non-public disk**
   and served through an expiring package route with safe headers. Files must never
   be reachable via a stable public URL.
   *Note:* Section Engine Core's asset manager currently has no private storage
   areas. Reusing it is a later option once Core offers private areas; it is not
   part of 1.0 and must not be worked around.
2. **Internal destination** — same-site URL or Section Engine page. The access route
   validates the access link and redirects. **The target page itself is not
   protected**; the admin UI states this plainly.
3. **External redirect** — HTTPS target configured by the editor:
   - anonymous (no identity added), or
   - with parameters via a visual mapping table (fixed text, contact public
     reference, offer key, list key, source tag, claim reference, and — only if
     enabled, see Security — email).
   Preview with synthetic values; test mode never uses real contact data.

Video is represented by an internal page or an external destination (e.g. Vimeo,
YouTube). No provider APIs.

### Claims

A claim records contact, offer, optional subscription, status (pending, confirmed,
fulfilled, failed, expired), source page/URL, locale, source tag, offer/list
snapshots, hashed confirmation verifier, timestamps, request/confirmation proof,
and a fulfilment idempotency key.

**Renewal rule:** at most one *pending* claim per contact and offer. A new request
while one is pending renews it (new verifier, old one invalid) instead of creating
a second. A fulfilled claim is never reopened; a new request after fulfilment
creates a new claim.

**Resend cooldown:** per email address and offer, configurable (e.g. one mail per
10 minutes), in addition to endpoint rate limits. The public response stays
identical whether or not a mail was sent.

### Access links

A fulfilled claim has an access token (high-entropy, stored only as hash) valid
until the offer's access lifetime ends. It can be used **any number of times**
within that period. After expiry the result page explains that the visitor can
request the offer again with their email address.

### Deliveries

Operational records per claim: type, status (queued/running/succeeded/failed),
attempt count, timestamps, sanitized failure summary. No unnecessary PII.
The plan may choose one row per attempt or one aggregate plus attempts.

## Flows

### Request decision

When a visitor submits an offer form (or the automatic offer page):

| Situation | Result |
|---|---|
| Contact unknown | DOI mail covering the address and — depending on consent mode — the list consent and the resource |
| `list_required`, contact not confirmed for this list (new, pending, or unsubscribed) | DOI mail for list consent + resource; an unsubscribed contact is never silently resubscribed |
| `list_required`, contact confirmed for this list | **Direct delivery mail**, no further click |
| `list_optional` / `no_list`, contact verified, no new list consent requested | **Direct delivery mail** |
| `list_optional`, checkbox ticked and contact not confirmed for the list | DOI mail for the list consent; resource delivery follows confirmation (or is sent directly if the contact is already verified — plan decides, must stay unambiguous) |

The public response is identical in all cases.

### Confirmation (DOI path)

1. GET shows a confirmation page; it changes nothing.
2. POST confirms subscription (if applicable) and claim atomically, records proof,
   **grants access synchronously** (creates the access token) within the same
   transaction.
3. After commit, the delivery mail is queued.
4. The result page shows the resource button immediately.

### Direct delivery path

The claim is created as confirmed-by-mailbox, access is granted, and the delivery
mail is queued after commit. The existing list consent proof is not modified.

### Idempotency

Repeated confirmation POSTs, refreshes, mail-scanner GETs, queue retries and worker
restarts can never produce a second fulfilment or second delivery mail for the
same claim.

### Pure list signup

Unchanged from Newsletter v1.4.0.

## Automatic offer pages

Each active offer with "automatic page" enabled is reachable at

```text
/{prefix}/{list-key}/{offer-key}     offers with a list
/{prefix}/{offer-key}                offers without a list
```

`{prefix}` is configurable (default `angebot`). The page renders title, intro and
form inside the site theme through Section Engine Core's Theme Page response. The
offer screen shows the full link with a copy button. No page building is required.
Each offer has an operator-facing **"Suchmaschinen ausschließen"** switch. It is
off by default, so automatic offer pages are indexable; when enabled, that offer's
automatic page emits `noindex,nofollow`.

**Source attribution:** an optional parameter (default `?quelle=`) is stored as
source tag only if its value is in the offer's allowed list (or matches a
configured pattern); otherwise it is ignored. Visitors can never select an offer,
list or delivery action through parameters.

## Lists: export and unsubscribe sync

**Export (per list):** CSV with email, status, subscription and confirmation dates,
source tag, locale, and consent proof references. Intended for external mailers.

**Abmeldungen abgleichen (per list):** paste addresses or upload a CSV and choose
the email column. Two modes:

- **A – "Diese Adressen abmelden".**
- **B – "Nur diese behalten, alle anderen abmelden"** — applies only to contacts
  confirmed **before** a chosen cut-off date (typically the export date), so new
  subscribers since the export are never removed.

Both modes show a preview with counts before execution, **unsubscribe** (never
delete), and record a consent event `unsubscribed_via_sync` with source note and
admin user. Unknown addresses in the input are ignored and reported.

## Filament information architecture

```text
Kontakte & Angebote
├── Angebote        (all offers across lists)
├── Listen          (each list has an "Angebote" section, export, Abmeldungen abgleichen)
├── Kontakte
└── Standardtexte
```

### Offer workflow

Default path: inside a list → **Neues Angebot** → title, upload PDF (or choose
target) → save → copy link. Everything else is collapsed:

1. Grundlagen: title, key, active, description.
2. Liste & Einwilligung: list and consent mode with explanation.
3. Was wird ausgeliefert?: file, internal destination, external link.
4. Nach der Bestätigung: access lifetime, delivery mail, button text.
5. Datenübergabe: only for external links (anonymous or parameter mapping).
6. Texte & Sprachen: overrides.
7. Veröffentlichen: automatic page link (copy), allowed source values, tag for
   manual embedding, preview, send test mail, Core usage discovery.

**"Neue Folge aus diesem Angebot"** duplicates an offer (list, mode, copy,
settings) and only asks for title and new file/target — for series such as one PDF
per video episode.

### Self-service requirements

Generated keys, clear file validation, preview and synthetic test for every
destination, automatic appearance in the Plugin Tag picker, usage display from
Core, impact warnings before destructive actions, JavaScript-free accessible forms
and result pages, operator-first documentation.

## Editor UX (Revision 2.1)

This section supersedes the technical one-screen offer workflow above. The binding
reference for structure, order, German labels and behaviour is
`2026-11-19-audience-editor-ux-prototype.md`. The backend uses ordinary Filament
components; public pages use the consumer's Section Engine theme.

### Offer lifecycle

- The editor-facing status is **Entwurf** or **Veröffentlicht**. New offers always
  start as drafts; there is no editor-facing "Aktiv" switch.
- A draft's automatic page returns 404. Its share link remains visible in the
  backend, struck through and accompanied by an explanation that it is not yet
  reachable.
- **Veröffentlichen** exposes the automatic page. **Zurück in den Entwurf** blocks
  new requests immediately, while access already granted remains reusable until
  its original expiry.
- Existing pre-live test offers may be migrated directly to the new status model;
  no compatibility layer for the old editor is required.

### Creating an offer

The create screen contains exactly three decisions:

1. **Titel**.
2. **Was bekommen Besucher?** — either **PDF / Datei** with a private upload or
   **Link (Seite oder Video)** with a URL.
3. **Für welche Newsletter-Liste?** — one existing list or **Keine Liste – nur
   Datei verschicken**.

Saving creates a draft and opens its detail page. The application derives the key
from the title, the delivery type from the selected resource (private file, internal
same-domain page, or anonymous external HTTPS redirect), the consent mode from the
list choice (`list_required` or `no_list`), and an access lifetime of seven days.
These derived values are not asked on the create screen. The empty offer list
explains title, resource and testing/publishing in three short steps and leads to
**Erstes Angebot anlegen**.

### Offer detail and preview

The detail page has a wide preview area and a narrow action column, stacked on
small screens. Preview tabs show **Angebotsseite**, **Bestätigungsmail**,
**Auslieferungsmail** and **Dankeseite** through the real public/mail templates with
the current offer texts, without sending mail.

The action column contains, in this order:

1. the share link, copyable only while published;
2. **Testlauf an mich senden**, addressed to the authenticated backend user and
   clearly marked as a test;
3. publish/draft status actions and **+ Neue Folge aus diesem Angebot**;
4. collapsed **Texte anpassen**, containing only optional per-offer overrides where
   an empty value means the standard text;
5. collapsed **Erweitert**, containing consent mode, lifetime, allowed `?quelle=`
   values, search-engine exclusion, key and embed tag, and parameterized redirects
   under the existing personal-data safeguards.

A test run exercises the visitor flow but is isolated from production audience
data: it creates no real list subscription, claim statistic, export row or delivery
statistic. It may use synthetic/test records dedicated to that purpose. The preview
and test paths must never expose a draft automatic page to anonymous visitors.

### Standard texts

**Standardtexte** is a first-class menu entry. German and English defaults cover
the offer page, confirmation and delivery mails, sender/logo presentation and the
download thank-you page. Defaults are neutral wherever possible (for example
"E-Mail-Adresse eintragen", "Jetzt anfordern", "Download starten" and "Vielen
Dank!"); where direct address cannot be avoided, German uses **du**. There is no
Du/Sie switch.

Editors set standard texts once and may override individual fields per offer.
Empty offer fields resolve to the current standard text, including in all previews.
The standard-text screen includes a live offer-page preview. Mail branding is
optional and neutral when no logo or brand values are configured.

### Backend table UX

- Audience tables expose only their most important functions directly. A row has
  at most one direct icon action with a tooltip; every secondary action belongs in
  an ellipsis action group, on the detail page, or in bulk actions.
- Actions use short verbs such as **Exportieren** and **Kopieren**, or an icon with
  a tooltip. Sentences and explanatory copy are not table links; explanations
  belong in form help text or on detail pages.
- Clicking a row opens its record. Delete is available on the detail page and as a
  bulk action, never as a prominent row link.
- List, offer, and contact tables remain usable without horizontal scrolling at a
  viewport width of 1280 pixels.

### Public result and delivery pages

All Audience pages — offer form, mailbox prompt, confirmation, already confirmed,
result, expired access, unsubscribe and error — use the consumer theme with a
centered, accessible layout and package-owned prefixed CSS requiring no consumer
build. They work without JavaScript and retain the required noindex/no-store
headers.

Private-file access first shows a themed thank-you page with **Vielen Dank!**, a
download button and **Zur Startseite**. The download begins without JavaScript and
the page remains available. An already-confirmed result is not a dead end: it points
to the delivery email and back to the automatic offer page where available,
otherwise to the home page.

Queued deliveries that remain pending beyond the documented threshold are visible
as a backend warning. Installation documentation states that a queue worker must
run, or that small sites may intentionally use `QUEUE_CONNECTION=sync`; cooldown
behaviour is documented separately so operators can distinguish it from a stopped
worker.

## Security and privacy

- Email and internal IDs never appear in generated URLs by default.
- **Email in external URLs** requires both: config flag
  `audience.allow_personal_data_in_urls` (default `false`) and the Laravel gate
  `audience.map-personal-data` (default: allowed for every backend user once the
  flag is on; host apps may override it). When enabled, selecting the field shows a
  persistent warning and requires acknowledgement; the mapping is audited.
- All verifiers/tokens are high-entropy, hash-only, purpose-scoped and expiring.
- GET never changes state; POST confirms.
- Private files only on non-public disks; downloads validate the access token.
- External targets are editor-configured HTTPS only, never visitor input.
- Rate limits, anti-enumeration, CSRF, honeypot, minimum fill time retained;
  per-address resend cooldown added.
- Confirmation, result, and access pages always emit `noindex,nofollow`, use
  private/no-store caching, and apply a strict referrer policy.
- **Erasure (default):** deletes contact, subscriptions, consent events, claims,
  deliveries and access tokens.
  **Optional suppression entry:** if enabled in config, a keyed hash of the email
  is kept so the address is not re-added by sync or accidental re-entry; it holds
  no other data. Documentation explains the options without legal advice.
- **Unsubscribe:** proof is retained and anonymized after the configured period
  (existing behaviour).

## Mail boundaries

Only transactional mail caused by an individual action: confirmation mail,
delivery mail, optional admin failure notice. Application mailer by default,
optional package mailer, locale-aware, publishable views, queued.

## Events and extension seams

After-commit events: `ContactCreated`, `SubscriptionRequested`,
`SubscriptionConfirmed`, `SubscriptionUnsubscribed`, `ClaimRequested`,
`ClaimConfirmed`, `ClaimFulfilled`, `DeliverySucceeded`, `DeliveryFailed`,
`ContactDeleted`.

Delivery drivers use a package contract so that later packages (secure handoff,
library, bulk sender) can extend Audience without modifying it. Data needed by a
later bulk-sending package (list membership, unsubscribe state, unsubscribe URL
generation) is exposed through a documented service, not only through tables.

If a missing Core seam is discovered: stop with
`BLOCKED_BY_CORE_SEAM: <description>`; no private workaround.

## Retention and observability

Configurable pruning of unconfirmed subscriptions and claims and expired access
tokens. Dashboard: requested, confirmed, fulfilled, failed claims by offer, list,
source tag, and source page. Audit view separates list consent, claim
confirmation, delivery and sync unsubscribes.

## Documentation

README and installation guide; operator guide (lists, offers, consent modes,
automatic pages, series, export, unsubscribe sync, testing, troubleshooting);
external link guide; privacy/data inventory and retention guide; developer guide
(events, delivery drivers, extension points). Consumer-specific checklists stay in
the consumer projects. Legacy Newsletter README points to Audience.

## Rollout

1. Tag Newsletter v1.4.0 as frozen baseline (no further fixes).
2. Rebrand the repository and port every existing test before new behaviour.
3. Prove parity of pure list signup under Audience.
4. Add offers, consent modes, claims, fulfilment/access, private file and internal
   delivery, `leadmagnet` provider, automatic offer pages.
5. Add external anonymous and parameterized redirects.
6. Add list export and "Abmeldungen abgleichen".
7. Package verification matrix plus real mail, file, page and redirect smoke tests
   in a non-production environment.
8. Install Audience in Camindu and build the first real lead magnet.
9. Switch Leibnizer to Audience by fresh installation (transfer contacts via CSV if
   any), verify, remove old tables, archive the legacy repository.

## Acceptance criteria

- A non-technical editor creates a list and a PDF offer and copies a working link
  without building a page, editing code, config, or database.
- "Neue Folge aus diesem Angebot" creates the next offer of a series in one step.
- An offer is also insertable via Plugin Tag picker and discoverable via Core usages.
- All three consent modes work and are explained in the UI.
- A new contact confirms and receives the resource; a contact already confirmed for
  the offer's list receives a further offer directly by mail without a new click.
- An unsubscribed contact must re-confirm before a `list_required` resource.
- Access links work repeatedly until expiry; afterwards re-request works.
- Repeated clicks and queue retries never fulfil a claim twice.
- Private files are never reachable through a stable public path.
- Email never appears in an external URL unless the config flag is enabled and the
  editor acknowledged the warning.
- List export and both unsubscribe-sync modes work with preview, and never delete.
- Newsletter v1.4.0 behaviour is covered and works from Audience.
- Audience installs with Section Engine Core and Filament only; Editorial is absent
  from dependencies and testbench.

## Later (explicitly out of 1.0, foundations must allow it)

- Separate bulk/drip sending package with pluggable transports.
- Download library for verified contacts.
- Cookie-based recognition of known contacts.
- Prepared connections with single-use server-to-server handoff.
- Files from Core's asset manager once Core offers private areas.
- Access-protected internal pages (requires a Core seam).
- Roles/permissions beyond the config flag and gate.
- Mailer API synchronization (e.g. unsubscribe webhooks).

## Builder calls left open

Class/file boundaries, indexes, Filament composition, enum values, queue and route
names, test partitioning, delivery record shape, and the exact `list_optional`
direct-delivery ordering — as long as this design is preserved.
