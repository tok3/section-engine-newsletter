# Section Engine Audience – Product and Package Design

**Status:** Draft for Tobias's approval
**Date:** 2026-11-18
**New package:** `tok3/section-engine-audience`
**New namespace:** `Tok3\SectionEngineAudience`
**Working repository:** the existing `section-engine-newsletter` repository and its Git history
**Legacy release:** `tok3/section-engine-newsletter` v1.4.0, frozen after the transition
**Depends on:** Laravel 11–13, Filament 5, and Section Engine Core only

## Intent

Turn the proven Section Engine Newsletter signup collector into a standalone,
editor-operated audience and lead-magnet plugin. A non-technical site operator
must be able to create an offer, attach a file, page, video, or external target,
optionally connect a separately presented newsletter consent to it, insert it
into an ordinary Section Engine page, and publish it without asking a developer
or administrator to wire individual offers.

The package collects contacts and defensible double-opt-in proof. It delivers
the specifically requested resource after confirmation. It does not become a
newsletter campaign or bulk-mailing engine.

## Product decision

The paid product is named **Section Engine Audience**. Its public Composer
package is `tok3/section-engine-audience`; its PHP namespace is
`Tok3\SectionEngineAudience`. The Filament navigation is labelled
**Kontakte & Angebote** in German and **Contacts & Offers** in English.

Audience 1.0 contains no runtime license server, license key check, or remote
phone-home behaviour. Commercial distribution and repository access are handled
outside the installed package so the runtime still depends only on Core and
Filament.

The old `tok3/section-engine-newsletter` repository remains available at its
last legacy release, v1.4.0, but receives no parallel feature development or
backports after Audience replaces it. It may later be published free or
archived, but that distribution decision does not create a second maintained
product line.

Audience is built from the existing repository and full Git history. When the
new package is ready, the history is pushed to a new repository and the old
repository is marked as replaced. Development does not begin as an unrelated
copy-and-paste codebase.

## Confirmed context and constraints

- The only consumers of the current Newsletter package are Leibnizer development
  and Leibnizer live.
- There are no real collected leads. Existing data is development/test data and
  does not require a production data migration.
- Leibnizer is the demonstrator and first practical consumer of Audience.
- Audience depends on Section Engine Core, never on Section Engine Editorial.
- Ordinary Section Engine Smart Sections, HTML sections, Live Token snippets,
  Plugin Tag insertion, usage discovery, and Theme Page responses are the CMS
  integration points.
- Any future Editorial integration is a separate bridge that depends on both
  packages. Neither package imports the other.
- Package features, labels, routes, storage, and documentation stay generic.
  Nothing in Audience is Leibnizer- or Camindu-specific.
- The normal installation is Composer-first and must not require a consumer-side
  Node or frontend build.
- The operator-facing workflow is self-service. Technical setup is allowed only
  once for genuinely secure third-party connections; editors then reuse those
  prepared connections without seeing secrets.

## Goals

1. Preserve the current, tested list, contact, double-opt-in, unsubscribe,
   consent-proof, export, localization, and accessible-form behaviour.
2. Add reusable offers that can deliver a private file, internal destination,
   video destination, or external link after confirmation.
3. Treat every offer request as its own claim, independently of whether the
   contact selected or previously confirmed a newsletter list.
4. Give editors an end-to-end Filament workflow with generated keys, previews,
   test actions, copyable tags, and Section Engine's existing Plugin Tag picker.
5. Support three external handoff levels: anonymous link, configurable URL
   parameters, and prepared secure connection.
6. Use safe defaults while retaining an explicit escape hatch for imperfect
   third-party systems that only accept query parameters.
7. Keep bulk newsletters, campaigns, and marketing automation outside the
   package.

## Non-goals

- No campaign composer, mailing schedule, mass delivery, bounce processing, or
  newsletter analytics.
- No Mailchimp, Brevo, or CRM synchronization in the first Audience release.
- No public user accounts, member library, paid access, course progress, or
  organization accounts.
- No DRM. A recipient can still copy a downloaded file or share content after
  gaining access.
- No arbitrary code, PHP callbacks, Blade expressions, or JavaScript entered by
  editors as delivery actions.
- No promise that an arbitrary external site can identify a visitor without
  supporting parameters or an integration contract.
- No Editorial dependency and no automatic article-specific placement.
- No indefinite maintenance of both Newsletter and Audience.
- No protected-members-area semantics for ordinary internal Section Engine
  pages in 1.0. An internal destination remains public unless a future Core
  access-control seam explicitly protects it.

## Anti-goals

The project fails even if it technically works when any of these are true:

- An editor must ask a developer to create or embed each new lead magnet.
- A list, source tag, offer, and delivery action are conflated into one mutable
  string.
- Raw email addresses are added to external URLs by default.
- A confirmation or delivery can run twice because of retries or repeated clicks.
- Removing Audience breaks ordinary Section Engine pages.
- Existing Newsletter behaviour regresses while the package is rebranded.
- Supporting an insecure external service silently lowers the safe defaults for
  all other installations.

## Approaches considered

### 1. Expand `section-engine-newsletter` in place

This keeps the smallest technical diff, but the name describes only one part of
the product and implies campaign sending that the package deliberately does not
provide. It would also make a later paid-product rename more expensive.

### 2. Keep Newsletter and build a paid lead-magnet add-on

This creates a tidy theoretical split but requires two packages, two release
streams, cross-package lifecycle rules, and duplicate support for a product with
only two controlled consumers. It works against the desired simple installation
and is rejected for now.

### 3. Replace Newsletter with Audience using the same history — selected

Audience absorbs the proven Newsletter domain, introduces offers and deliveries,
and becomes the single maintained paid plugin. The legacy package is frozen.
This gives the cleanest product story and keeps one codebase.

## Domain language

- **Contact:** one normalized email identity known to the installation.
- **List:** an audience purpose with localized newsletter consent and
  confirmation copy.
- **Subscription:** a contact's consent state for one list.
- **Consent event:** append-only proof of request, mail, confirmation,
  unsubscribe, or admin action.
- **Offer:** the editor-managed promise shown on a page, such as a PDF, skill,
  video, or external experience.
- **Claim:** one contact requesting one offer from one source. Claim
  confirmation verifies the requested delivery and is separate from newsletter
  consent. Claims are independent and repeatable even when a list subscription
  is already confirmed.
- **Access grant:** the time-limited permission minted once when a claim is
  confirmed. The recipient may use it repeatedly until it expires.
- **Delivery:** one idempotent action for a confirmed claim, such as issuing an
  access grant or sending its delivery mail.
- **Connection:** reusable technical configuration for a prepared external
  system. Editors choose it; only authorized administrators manage secrets.
- **Handoff:** a short-lived, single-use identity transfer minted for one access
  attempt under one claim and connection.
- **Source tag:** optional attribution/segmentation metadata. It never selects or
  implements an action.

## Package and compatibility strategy

Audience starts at version `1.0.0`. The package is rebranded throughout:
Composer name, PHP namespace, provider and plugin classes, configuration key,
translation namespace, routes, commands, view namespace, CSS hooks, table
prefixes, documentation, and test namespace.

The existing repository remains the working directory during development. Before
release, the full history is pushed to a new `section-engine-audience` remote.
The old remote is left at Newsletter v1.4.0 and marked as superseded.

Because there are no real leads, Audience creates a clean
`section_engine_audience_*` schema. It does not need an automatic migration of
legacy Newsletter records. The Leibnizer list and copy are recreated through its
existing setup flow. Old Newsletter tables are removed only after the new plugin
is verified in each consumer; removal is a separate explicit rollout step.

The pure list-signup provider keeps the familiar `newsletter` prefix so existing
saved page content can continue to render after the package swap:

```text
{{ newsletter:leibnizer }}
{{ newsletter:leibnizer tag=artikel variant=compact }}
```

Audience adds a first-class offer provider:

```text
{{ leadmagnet:ki-inventur-check }}
{{ leadmagnet:trainingsplan variant=compact }}
```

Editors normally never type these strings. `insertOptions()` exposes active
lists under **Newsletter-Anmeldungen** and active offers under
**Angebote / Lead-Magneten** in Section Engine's existing **Plugin-Tag
einfügen** action. Each offer screen also shows a copyable tag and plain-language
instructions.

## Data model

The exact migration types and indexes are left to the implementation plan, but
the domain boundaries are fixed.

### Lists, contacts, subscriptions, and consent events

The current Newsletter schema is ported under the Audience prefix with the
current behavioural guarantees:

- lists are soft-deletable and own localized consent, success, and confirmation
  copy;
- contacts normalize email addresses and can be permanently erased;
- subscriptions are unique per contact and list and carry pending, confirmed,
  or unsubscribed state plus consent snapshots and proof metadata;
- consent events are append-only during normal operation. Permanent contact
  erasure follows the configured evidence-retention policy: proof is either
  deleted with the contact or detached, data-minimized, and pseudonymized for a
  documented retention period. A retained proof row has no required foreign key
  back to the erased contact;
- public responses do not reveal whether an address already exists.

Contacts receive an opaque public reference generated independently of their
database ID and email address. The reference may be passed for attribution but
does not reveal the email.

### Offers

An offer may reference one newsletter list but is not required to do so. It has
one of three consent modes:

1. **Claim only** — the address is used to verify and deliver the requested
   resource; no newsletter subscription is created.
2. **Optional newsletter** — the offer shows a separate, unselected newsletter
   checkbox. This is the safe default when a list is selected.
3. **Newsletter required** — an advanced operator-selected mode for a deliberately
   coupled offer. Saving it requires an explicit compliance acknowledgement and
   the UI explains that the operator is responsible for an appropriate legal
   basis and wording.

The split is deliberate. Claim confirmation is always required for a gated
resource; newsletter consent is a separate purpose unless the operator
explicitly selects the advanced coupled mode. This is a product safeguard, not
legal advice. Article 7(4) GDPR requires particular scrutiny when a service is
conditional on consent to processing that is not necessary for that service;
the operator documentation links to the official
[GDPR text](https://eur-lex.europa.eu/eli/reg/2016/679/oj/eng/).

An offer contains:

- generated unique key and editable human title;
- optional description and source/segment default;
- active state;
- default and compact presentation variants;
- localized form heading, explanatory copy, call-to-action label,
  confirmation-mail copy, confirmed-result copy, and delivery-mail copy;
- delivery type and validated delivery configuration;
- optional list, consent mode, access lifetime, and delivery behaviour;
- timestamps and soft deletion.

Initial delivery types are:

1. **Private file** — uploaded to a configured private disk and delivered through
   an expiring package route.
2. **Internal destination** — a configured same-site URL or Section Engine page,
   reached through an Audience access link and redirected to a clean URL. The
   destination itself remains public and the Filament UI labels it accordingly;
   Audience 1.0 does not pretend that the redirect protects the target page.
3. **External redirect** — anonymous, parameterized, or connection-backed as
   described below.

Video is not a separate storage engine. It is represented by an internal video
page or an external destination such as Vimeo. Provider-specific video APIs are
out of scope for the first release.

### Claims

An offer has at most one pending claim per contact at a time. A repeated form
submission while that claim is pending renews it: Audience rotates the verifier,
invalidates the previous verifier, updates only request metadata that belongs to
the claim, and observes a resend cooldown. After a claim is confirmed, expired,
or failed, a later request creates a new distinct claim. A claim records:

- contact, optional list subscription, and offer;
- pending, confirmed, fulfilled, failed, or expired status;
- source page ID, source URL, locale, source tag, and exact offer/list snapshots;
- cryptographically random confirmation verifier stored only as a hash;
- expiry, confirmation, fulfilment, and failure timestamps;
- request and confirmation proof needed for the flow;
- an idempotency key for fulfilment.

A contact with an already confirmed list subscription still receives a fresh
offer-access confirmation email and must click it. Confirming that claim does not
rewrite or duplicate the original list consent proof. It confirms the specific
resource request and mints its access grant exactly once.

Public abuse controls combine endpoint/IP throttling with an offer-and-address
cooldown keyed by a secret-keyed, non-plaintext normalized-address fingerprint.
Rapid duplicate submissions do not create multiple pending claims or multiple
confirmation mails.

### Access grants

The confirmation POST synchronously confirms the claim and creates or reveals
its access grant in the same transaction. The result page can therefore show a
working resource link immediately. A grant has a random hash-only verifier,
scope, issue time, expiry, revocation state, and last-used metadata.

Creating the grant is once-only and idempotent. Using the access link is
repeatable until expiry so a recipient can return from the confirmation or
delivery mail. Repeated access does not repeat consent changes or delivery
effects. For a prepared external connection, each valid access click mints a
fresh short-lived handoff rather than reusing a claim-level handoff.

### Deliveries

Delivery records are append-oriented operational records linked to a claim. They
store delivery type, queued/running/succeeded/failed status, attempt count,
timestamps, and a sanitized failure summary. They do not duplicate contact PII
unnecessarily.

Access-grant issuance is synchronous inside confirmation so the result page is
never dependent on a queue race. Delivery mail and external operational work run
after database commit and are queueable. Each delivery channel has its own
idempotency key: repeated confirmation posts, browser refreshes, mail scanners,
queue retries, and worker restarts cannot duplicate the effect.

### Connections and handoffs

A connection is reusable configuration for a known external system. It stores a
name, connection type, allowed destination origins, encrypted credentials or
secrets when required, allowed outgoing fields, timeout/retry policy, and active
state. Editing secrets is restricted separately from using the connection in an
offer.

A handoff belongs to an access grant, claim, and connection. It uses a
cryptographically random, short-lived, single-use verifier stored only as a
hash. Successful redemption is recorded and consumes the verifier. Audience 1.0
ships the generic contract plus a reference receiver fixture and conformance
tests; it does not claim compatibility with a named third-party provider.

## Signup and fulfilment flows

### Pure list signup

The existing Newsletter flow is preserved: accessible form, encrypted context,
CSRF, rate limiting, honeypot, minimum fill time, generic public response,
GET confirmation preview, POST confirmation, append-only proof, signed
unsubscribe, and pruning.

### First claim for a new contact

1. Section Engine renders `{{ leadmagnet:offer-key }}`.
2. The form derives its list and delivery behaviour from the offer; visitors
   cannot manipulate them.
3. The visitor submits an email address, the required claim notice, and—when
   configured—a separate optional or required newsletter consent.
4. Audience creates the contact and pending claim in one transaction. It creates
   or renews a pending list subscription only when newsletter consent was
   selected or required.
5. The confirmation email states the promised resource and presents any selected
   newsletter purpose separately and clearly.
6. GET displays a confirmation page but does not confirm or deliver.
7. POST confirms the claim, mints the access grant, and—if applicable—confirms
   the selected list subscription atomically while recording distinct proof for
   each purpose.
8. The result page offers the working access link immediately.
9. After commit, Audience dispatches the configured delivery mail and other
   queueable side effects. The same access grant lets the recipient return until
   its configured expiry.

### Claim by an already confirmed contact

1. Public response remains indistinguishable from a new contact.
2. A new claim and claim verifier are created without changing the confirmed
   subscription or original consent proof.
3. The recipient clicks the fresh claim confirmation.
4. Audience confirms only that claim and issues its access grant.

### Unsubscribed contact

An unsubscribed contact may complete a claim-only offer without being
resubscribed. In optional-newsletter mode the newsletter box remains unselected;
if the visitor actively selects it, a new list double opt-in is required. In
newsletter-required mode, a new list double opt-in is required before the claim
is confirmed. A resource request never silently resubscribes the address.

## External redirect and identity transfer

Audience exposes three editor-selectable levels.

### 1. Simple external link

The editor enters an HTTPS destination. No contact identity is added. This fits
an unlisted video or any destination that does not need to identify the visitor.

### 2. External link with parameters

The editor uses a visual mapping table rather than writing template syntax. Each
row has:

- target parameter name;
- value source: fixed text, contact public reference, email, offer key, list key,
  source tag, or claim reference;
- example value and resulting URL preview.

Passing email or other PII is never preselected. Selecting a sensitive field
shows a persistent warning explaining that URLs may be retained by the browser,
destination logs, analytics, and referrers. The editor explicitly acknowledges
the warning before saving. The system permits the mapping because some
third-party forms, booking tools, and improvised sites offer no safer contract.

Destination URLs are restricted to editor-configured HTTP(S) values and cannot
be supplied by visitors. Audience validates the URL and renders a test action
with synthetic values; test mode never inserts a real contact's data.

### 3. Prepared connection

An authorized administrator configures a connection once. Editors then choose
the connection and an allowed target path without seeing credentials.

The generic secure flow is:

1. A valid Audience access click creates a fresh short-lived handoff verifier for
   the confirmed claim and access grant.
2. The browser is redirected with only the opaque code.
3. The destination exchanges the code server-to-server using the configured
   connection contract.
4. Audience returns only the fields allowed by that connection and claim.
5. The code is consumed and cannot be redeemed again.

Provider-specific adapters may be added later behind a connection contract.
The first release needs the generic connection and redemption seam, not a catalog
of third-party providers. The contract is proven against the package's reference
receiver fixture before release.

When the destination does not support parameters, signatures, an API, or a code
exchange, Audience cannot make it identify the contact. The UI states that limit
plainly and falls back to an anonymous redirect.

## Filament information architecture

The plugin registers one navigation group:

```text
Kontakte & Angebote
├── Übersicht
├── Kontakte
├── Listen
├── Angebote
├── Auslieferungen
└── Verbindungen
```

Audience defines Laravel policy abilities for viewing the module, managing
contacts/lists, managing offers, exporting contacts, viewing deliveries, mapping
sensitive fields, and managing connections/secrets. The host application maps
those abilities to its roles; Audience does not require Filament Shield.
`Verbindungen` is visible only to users authorized to manage integration
credentials. Other offer editors may select active connections, but only users
with the sensitive-mapping ability may place email or other direct PII in URL
parameters.

### Offer creation workflow

The offer form uses progressive disclosure:

1. **Grundlagen:** title, generated key, active state, description.
2. **Kontakt & Einwilligung:** choose claim-only, optional-newsletter, or the
   advanced required-newsletter mode; choose a list where applicable and an
   optional default source tag.
3. **Was wird ausgeliefert?:** file upload, internal destination, or external
   redirect.
4. **Nach der Bestätigung:** immediate result, delivery email, link lifetime,
   and button text.
5. **Datenübergabe:** hidden for file/internal delivery; anonymous, parameter
   mapping, or prepared connection for external delivery.
6. **Texte & Sprachen:** sensible localized defaults with optional overrides.
7. **Einbauen:** preview, send-test flow, copyable tag, Plugin Tag instructions,
   and saved usages from Section Engine Core.

The default path asks only for title, consent mode, and content/target. Advanced
copy, identity mapping, lifetimes, and connection choices stay collapsed until
needed.

### Self-service requirements

- Keys are generated from titles, validated, and editable before first use.
- File uploads use clear type/size validation and show the stored filename.
- Every destination has a preview and a synthetic-data test.
- Active offers appear automatically in Section Engine's Plugin Tag picker.
- The offer detail shows live, draft, archived, library, and token usages through
  Core usage discovery.
- Destructive actions show their effect on active embeds and existing claims.
- Editor preview renders a disabled but representative form.
- All forms and result pages work without JavaScript and remain accessible.
- Documentation is written for operators first, developers second.

## Security and privacy design

- Email and internal database IDs never appear in generated URLs by default.
- Direct PII query mapping is an explicit advanced escape hatch with a visible
  warning and audit metadata.
- Confirmation, access, and handoff verifiers are high-entropy random values;
  only hashes are stored. They expire, are scoped to one purpose, and are
  consumed where the flow requires single use.
- GET never changes consent state or triggers irreversible fulfilment. POST
  confirmation performs state changes. Mail-scanner opens remain harmless.
- Private files live outside a public executable path. Downloads validate the
  claim and return safe content headers.
- External target configuration accepts only HTTP(S), is protected by Filament
  authorization, and is never taken from visitor input.
- Server-to-server calls have explicit connect/request timeouts, bounded retries,
  sanitized error reporting, and test fakes.
- Connection secrets use encrypted storage and are hidden from serialization and
  ordinary editors.
- Public endpoints are rate-limited and retain the current anti-enumeration,
  CSRF, honeypot, and minimum-fill protections.
- Sensitive result pages use private/no-store caching and an appropriate
  referrer policy.
- Erasing a contact removes operational claims, access grants, deliveries, and
  handoffs through deliberate cascades. The configured evidence policy separately
  controls list-consent and claim-confirmation proof: delete it, or detach and
  minimize it for a defined retention period. Retained evidence remains
  pseudonymous data and is not described as anonymous. Package documentation
  explains the choices without presenting legal advice.

## Mail boundaries

Audience sends only transactional messages caused by an individual action:

- list/claim confirmation;
- confirmed resource delivery;
- optional operational failure notification to an administrator.

It never selects a list and sends a campaign. Transactional messages support the
application mailer, optional package mailer, locale, publishable views, and queues.

The official outbound-newsletter path is CSV export to an operator-chosen mail
system. Exports include list purpose, subscription state, confirmation and
unsubscribe timestamps, and the relevant consent snapshot/reference so the
operator can distinguish usable subscriptions from mere claim contacts. Bulk
sending remains outside the Audience package; a later adapter or separate
campaign package may consume the export/events without moving campaign logic
into Audience.

## Domain events and extension seams

Events are dispatched only after successful transaction commit and carry the
smallest useful domain object:

- `ContactCreated`
- `SubscriptionRequested`
- `SubscriptionConfirmed`
- `SubscriptionUnsubscribed`
- `ClaimRequested`
- `ClaimConfirmed`
- `AccessGranted`
- `DeliverySucceeded`
- `DeliveryFailed`
- `ContactDeleted`

Delivery drivers and connection adapters use package contracts. The package
ships only the drivers promised by this design. Consumer applications can add a
driver or listen to events without modifying Audience.

If implementation discovers a missing Section Engine Core seam, work stops with
`BLOCKED_BY_CORE_SEAM: <description>` rather than patching Core from this package
or adding a private workaround.

## Retention and observability

- Unconfirmed subscriptions and claims are pruned after configurable periods.
- Expired handoffs are removed promptly.
- Unsubscribed consent proof follows the existing configurable anonymization
  policy.
- Pending-claim renewal and confirmation-mail cooldowns are observable per offer
  without exposing full addresses in logs.
- Delivery history retains operational status without copying unnecessary PII.
- The dashboard reports requested, confirmed, fulfilled, and failed claims by
  offer, list, source tag, and source page.
- Audit views distinguish list consent from offer-claim confirmation and delivery.

## Documentation deliverables

- README and installation/replacement guide.
- Operator guide: lists, contacts, offers, delivery types, insertion, testing,
  exports, and troubleshooting.
- External redirect guide explaining anonymous, parameter, and connection modes.
- Privacy/data inventory and retention guide.
- CSV/export guide that distinguishes newsletter subscriptions from claim-only
  contacts.
- Developer guide for events, delivery drivers, connections, and code redemption.
- Leibnizer migration checklist kept in the Leibnizer project, not in the generic
  package documentation.
- The legacy Newsletter README points to Audience and states its maintenance
  status.

## Rollout sequence

1. Freeze and tag the existing Newsletter baseline at v1.4.0.
2. Rebrand the working repository and port every existing test before adding
   behaviour.
3. Prove feature parity for pure newsletter signup under Audience.
4. Add offers, claims, access grants, private-file/internal delivery, and the
   `leadmagnet` Live Tag provider.
5. Add external anonymous and parameterized redirects.
6. Add the connection/handoff contract, reference receiver fixture, and generic
   redemption flow.
7. Replace Newsletter with Audience in Leibnizer development; update provider,
   setup command, config, styles, and package references while keeping existing
   newsletter tags functional.
8. Run the complete package and Leibnizer verification matrices and perform
   real mail, file, internal-page, and redirect smoke tests in a non-production
   environment.
9. Replace the package in Leibnizer live, verify, and only then remove obsolete
   Newsletter tables and archive the legacy repository.
10. Install Audience in Camindu and build its first real lead magnet as the first
    product-use test outside Leibnizer.

## Acceptance criteria

- A non-technical editor can create and publish a PDF lead magnet without editing
  code, configuration, or a database.
- An active offer is insertable from an ordinary Section Engine Smart/HTML
  Section or Live Token editor and is discoverable from the offer admin screen.
- A new contact can confirm a claim and receive the promised resource without
  being silently subscribed to a newsletter.
- Optional newsletter consent is separate and unselected by default; the
  advanced required-newsletter mode requires an operator acknowledgement.
- An already confirmed contact can request another resource without altering the
  original consent proof and without duplicate delivery.
- An unsubscribed contact can receive a claim-only resource; resubscription
  always requires a fresh, explicit list double opt-in.
- Private files are not accessible through a stable public path.
- External redirects work anonymously, with explicit mapped parameters, and
  through a prepared single-use handoff connection.
- Raw email is never added to a URL unless an authorized editor explicitly maps
  it after a warning.
- Repeated clicks may reuse an unexpired access grant but cannot duplicate grant
  issuance, mail delivery, consent changes, or handoff redemption.
- Pure Newsletter behaviour from v1.4.0 remains covered and works from Audience.
- Audience installs with Section Engine Core and Filament alone; Editorial is
  absent from its dependency graph and testbench.
- Leibnizer development and live can move to Audience without preserving test
  leads or maintaining the old package in parallel.

## Independent review disposition

Claude independently reviewed this design on 2026-11-18 in the dedicated
Section Engine project chat **Designprüfung Section Engine Audience**. The review
identified ten architecture questions. This revision resolves them as follows:

1. claim confirmation and newsletter consent are separate, with claim-only,
   optional-newsletter, and explicitly acknowledged required-newsletter modes;
2. once-only fulfilment is separated from repeatable time-limited access;
3. an internal destination is explicitly public in 1.0, not a false content gate;
4. erasure and evidence retention use an explicit detach/minimize-or-delete policy;
5. CSV export is the official outbound path and bulk sending stays outside Audience;
6. one pending claim is renewed with cooldown protection; later requests create
   distinct claims;
7. Laravel policy abilities separate ordinary offer editing, PII mapping, exports,
   and connection-secret management without a Shield dependency;
8. the generic handoff remains in 1.0 and is proven with a reference receiver and
   contract tests rather than an invented provider claim;
9. Leibnizer development and live were verified as the two controlled v1.4.0
   consumers, so the replacement rollout remains necessary; and
10. Audience 1.0 has no runtime license enforcement.

## Builder calls intentionally left open

The implementation plan may choose exact class/file boundaries, index order,
Filament component composition, enum backing values, queue names, route names,
and test-file partitioning as long as it preserves this design. It may also
choose whether delivery records are immutable rows per attempt or one aggregate
row plus append-only attempts, provided idempotency and auditability remain clear.

