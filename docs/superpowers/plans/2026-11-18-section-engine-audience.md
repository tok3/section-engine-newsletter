# Section Engine Audience 1.0 Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Ship `tok3/section-engine-audience` 1.0 as a self-service package for proven list signup and individually requested offers, then validate it in Camindu before replacing Newsletter in Leibnizer.

**Architecture:** Keep list consent, offer claims, fulfilment, reusable access, and operational delivery as separate domains. Audience integrates with Section Engine Core only through `LiveTagProvider`, `LiveTokenRenderContext`, `LiveTagUsageFinder`, `SectionEngineAccess`, and `ThemePageResponse`; missing Core support stops the rollout with `BLOCKED_BY_CORE_SEAM`. External delivery in 1.0 is limited to anonymous or visually mapped HTTPS redirects.

**Tech Stack:** PHP 8.3, Laravel 11–13, Filament 5, Section Engine Core `^1.3` (consumer smoke-tested with Core 1.10), PHPUnit 11–12, PHPStan/Larastan, Pint, Blade, and Node's built-in test runner for the existing form script.

**Spec:** `docs/superpowers/specs/2026-11-18-section-engine-audience-design.md` (Revision 2)

## Global Constraints

- Audience depends on Section Engine Core, never Section Engine Editorial.
- Use only the documented Core seams named above. If one is missing, stop with `BLOCKED_BY_CORE_SEAM: <description>`; do not add a workaround or edit Core.
- Preserve `{{ newsletter:… }}` and Newsletter v1.4.0 list-signup behaviour while adding `{{ leadmagnet:… }}`.
- No campaign composer, bulk/drip sender, bounce processing, marketing automation, general contact import, public account area, or license enforcement.
- Revision 2 excludes prepared server-to-server integrations and access-protected internal pages from 1.0.
- Do not create package roles, abilities, policy classes, or a permission UI. The sole sensitive switch is config `audience.allow_personal_data_in_urls` plus Laravel gate `audience.map-personal-data`.
- Offer pages and public forms work without JavaScript and meet the existing label, `aria-describedby`, `aria-live`, and focus-management guarantees.
- Normal installation is Composer-first; consumers need no npm or asset build.
- Branding, URLs, locales, examples, and documentation stay consumer-neutral.
- Every signup, confirmation mail, confirmation, delivery, unsubscribe, sync, erasure, and admin action appends immutable proof with timestamp, full IP, and user agent where an HTTP request exists.
- Every production change starts with a failing test. Run relevant tests before each Conventional Commit and the complete matrix before a rollout is called complete.
- Consumer-specific checklists stay in the Camindu and Leibnizer projects, not in the package documentation.

## Locked implementation decisions

- Rename the existing internal `Subscriber` domain to `Contact` when the offer domain lands; the public compatibility surface remains the `newsletter` tag, not the old PHP class names.
- A contact has nullable `verified_at` and an opaque, generated `public_reference`; email remains normalized and unique.
- At most one pending claim exists per contact/offer. A nullable unique `pending_key` enforces this invariant; fulfilment clears it, and a later request creates a new claim.
- For `list_optional`, a verified contact who ticks the list box receives the resource directly. If the list is not already confirmed, a separate list DOI request is created or renewed; resource access never waits for that optional consent.
- `list_required` never revives an unsubscribed subscription silently. It creates a new proof-bearing DOI request and fulfils only after confirmation.
- `no_list` verifies the address/claim but never creates a subscription.
- Access tokens and confirmation verifiers are high-entropy and stored only as keyed hashes. One access token is reusable until its configured expiry; expiry leads back to the offer request flow.
- Offer access defaults to seven days through `audience.access_lifetime_days` and remains overridable per offer; claim resend cooldown defaults to ten minutes per normalized address/offer.
- Automatic pages use Core `ThemePageResponse::make(...)`. The prefix is `audience.offer_page_prefix`, default `angebot`.
- Automatic offer pages are indexable by default. Each offer has a **Suchmaschinen ausschließen** flag that emits `noindex,nofollow` only when enabled; confirmation, result, and access pages always emit `noindex,nofollow` with private/no-store caching.
- Source attribution reads the configurable parameter `audience.source_parameter`, default `quelle`. Values are accepted only when they are at most 64 characters and either exactly listed on the offer or match nullable `audience.source_pattern`; all other values are ignored.
- Optional erasure suppression stores only a keyed HMAC of the normalized email when `audience.retain_suppression_hashes` is true; the default is false.
- Deactivation or deletion stops new claims. Already issued access remains valid until its original expiry so an editor action does not invalidate a fulfilled promise.

## Planned file structure

- Existing list flow: rename `Subscriber` files to `Contact`, keep `NewsletterList`, `Subscription`, and `SubscriptionEvent`, and retain the current controllers/views for `newsletter` compatibility.
- Offer domain: `src/Models/{Offer,Claim,AccessGrant,Delivery}.php`, enums in `src/Enums`, and focused actions in `src/Actions/Offers` and `src/Actions/Claims`.
- Delivery: `src/Contracts/DeliveryDriver.php`, `src/Delivery/{PrivateFileDriver,InternalRedirectDriver,ExternalRedirectDriver}.php`, plus driver registry and mail dispatch services.
- Public HTTP: offer request/confirmation/access controllers, form requests, routes, Blade form/result/mail views, and `ThemePageResponse` composition.
- Admin: Filament contact/list/offer/delivery resources, list export and unsubscribe-sync pages/actions, offer duplication, preview, test mail, and Core usage discovery.
- Public package seams: `src/Contracts/ListMembershipReader.php`, `src/Services/ListAudience.php`, and `src/Services/UnsubscribeUrlGenerator.php` for later sender packages.
- Tests mirror the domain boundaries under `tests/Feature`, with architecture checks under `tests/Architecture` and existing JavaScript accessibility coverage retained.

## Review Focus

- Concurrent requests for the same contact/offer must still leave exactly one pending claim and one live verifier; pin this in Rollout 4 claim tests.
- Mail scanners, repeated POSTs, queue retries, and worker restarts must not create another grant or delivery; pin this in Rollout 4 fulfilment tests.
- Source query values containing control characters, overlong input, unknown values, or regex misses must be ignored without changing the selected offer/list/delivery; pin this in Rollout 4 page tests.
- External targets with non-HTTPS schemes, credentials, fragments, duplicate mapped parameters, or visitor-supplied targets must be rejected or normalized safely; pin this in Rollout 5 redirect tests.
- Unsubscribe-sync mode B must never unsubscribe members confirmed after the cut-off, including contacts also present in malformed/duplicate CSV rows; pin this in Rollout 6 sync tests.

---

## Rollout 1 — Freeze Newsletter v1.4.0 — COMPLETE

### Task 1: Preserve the legacy baseline

**Evidence:** annotated tag `v1.4.0` points to legacy commit `1967232`; no Audience changes are part of that tag.

- [x] Run the legacy PHP, JavaScript, formatting, and analysis matrix.
- [x] Create the frozen `v1.4.0` tag from the verified Newsletter state.
- [x] Record that Newsletter receives no further fixes and that Audience starts from its Git history.

## Rollout 2 — Rebrand the package and port every existing test — COMPLETE

### Task 2: Replace the package identity without adding behaviour

**Evidence:** commit `0956476` (`refactor: rename newsletter package to audience`) and archive hygiene commit `4ecb34e`.

- [x] Rename Composer package, PHP namespace, service provider, plugin, config, translations, routes, views, CSS hooks, table names, factories, fixtures, and tests to Audience.
- [x] Keep the `newsletter` Live Tag name as the compatibility contract.
- [x] Port every existing PHP and JavaScript test; exclude `.phpunit.cache` from Git and Composer archives.
- [x] Verify no `tok3/section-engine-newsletter`, `Tok3\SectionEngineNewsletter`, or `section_engine_newsletter_*` runtime identity remains.

## Rollout 3 — Prove pure list-signup parity — COMPLETE

### Task 3: Verify Newsletter v1.4.0 behaviour under Audience

**Files:** existing `tests/Feature/*`, `tests/Architecture/PackageIdentityTest.php`, and `tests/js/form.test.mjs`.

- [x] Prove subscription request, DOI confirmation, unsubscribe, erasure, consent proof, localization, rate limits, pruning, mail rendering, accessible forms, admin screens, and Core tag discovery.
- [x] Prove `{{ newsletter:… }}` still renders the same pure list form and preserves anti-enumeration responses.
- [x] Run the complete matrix: 150 PHP tests / 1213 assertions, 9 JavaScript tests, Pint, PHPStan, Composer validation, and archive inspection.

## Rollout 4 — Offers, consent modes, claims, access, core delivery, and automatic pages — COMPLETE

**Evidence:** commits `b59482f`, `d2db24f`, `269f9c2`, `a5f9848`, and `0debcca`; review fixes `bf7f461`, `d51a8a6`, and `9bde01a` cover direct fulfilment of an existing pending claim, correct re-request links, and pending-claim races.

### Task 4: Establish contact, offer, claim, access, and delivery persistence

**Files:**
- Rename: `src/Models/Subscriber.php` → `src/Models/Contact.php`, `src/Filament/Resources/SubscriberResource.php` → `ContactResource.php`, related event/service/factory/tests
- Create: `src/Models/{Offer,Claim,AccessGrant,Delivery,Suppression}.php`
- Create: `src/Enums/{ConsentMode,ClaimStatus,DeliveryType,DeliveryStatus}.php`
- Create: `database/factories/{Contact,Offer,Claim,AccessGrant,Delivery}Factory.php`
- Rename: `config/section-engine-audience.php` → `config/audience.php`; update every config reference to the Revision-2 `audience.*` key
- Modify: `database/migrations/create_section_engine_audience_tables.php.stub`, model/admin tests

**Interfaces:**
- Produces: `Offer::findActiveByKey(string $key): ?Offer`, `Contact::normalizeEmail(string $email): string`, relationships matching the Revision 2 domain, and database uniqueness for contact email, offer key, subscription contact/list, pending claim, fulfilment key, and claim delivery.

- [x] Add failing model/migration tests for all states, relationships, offer/list snapshots, source page/URL/tag, locale, request/confirmation proof, opaque references, soft deletion, hash-only secrets, verified contacts, delivery attempts/sanitized failures, and cascade erasure.
- [x] Add failing after-commit event tests for renamed `ContactCreated`/`ContactDeleted` events while preserving the existing subscription requested/confirmed/unsubscribed contracts.
- [x] Run `vendor/bin/phpunit tests/Feature/ModelsTest.php tests/Feature/ContactErasureTest.php`; expect failures for absent models/schema.
- [x] Rename `Subscriber` internals to `Contact`, update the unreleased Audience base migration, and add the offer-domain schema/enums/factories with no legacy data migration.
- [x] Add suppression-HMAC tests proving default full erasure and the opt-in hash-only record; implement suppression without retaining email or metadata.
- [x] Run the model, erasure, existing list, architecture, and static-analysis tests; expect PASS.
- [x] Commit `feat: add audience offer domain`.

### Task 5: Build the editor-first offer workflow

**Files:**
- Create: `src/Data/DeliveryInput.php`, `src/Actions/Offers/DuplicateOffer.php`
- Create: `src/Filament/Resources/OfferResource.php`, its pages/schemas/actions, `src/Filament/Resources/DeliveryResource.php`, `src/Filament/Widgets/AudienceOverview.php`, and contact/list/claim proof panels
- Modify: `src/Filament/Resources/NewsletterListResource.php`, `src/SectionEngineAudiencePlugin.php`, `resources/lang/{de,en,es}/admin.php`
- Test: `tests/Feature/{OffersAdmin,OfferDuplication,OfferValidation}Test.php`

**Interfaces:**
- Produces: `DuplicateOffer::handle(Offer $source, string $title, DeliveryInput $delivery): Offer`; generated editable global key; one-screen create/edit; copyable automatic-page URL; synthetic destination preview; Core usage display through `LiveTagUsageFinder`.

- [x] Write failing admin tests for all three consent modes and explanations, conditional list rules, private-disk validation, internal target warning, collapsed advanced fields, the default-off **Suchmaschinen ausschließen** switch, copy link, tag/usage display, test mail, activation warnings, the specified navigation, and generic localized copy.
- [x] Write failing overview/audit tests for requested, confirmed, fulfilled, and failed claims grouped by offer/list/source tag/source page, while keeping list consent, claim confirmation, delivery, and sync-unsubscribe proof visibly distinct.
- [x] Write failing duplication tests proving **Neue Folge aus diesem Angebot** copies list, consent mode, copy, presentation, source settings, and lifetime while requiring a new title and file/target and generating a new key.
- [x] Run the three focused suites; expect failures for missing resources/actions.
- [x] Implement the minimal Filament resources and duplication action. All backend users see all features; add no role, policy, or ability layer.
- [x] Run focused suites, existing admin tests, Pint, and PHPStan; expect PASS.
- [x] Commit `feat: add self-service audience offers`.

### Task 6: Fulfil once and deliver reusable private/internal access

**Files:**
- Create: `src/Contracts/DeliveryDriver.php`, `src/Delivery/{DeliveryRegistry,PrivateFileDriver,InternalRedirectDriver}.php`
- Create: `src/Actions/Claims/FulfilClaim.php`, `src/Actions/Delivery/DispatchDelivery.php`
- Create: `src/Events/{ClaimFulfilled,DeliverySucceeded,DeliveryFailed}.php` and after-commit listeners
- Create: `src/Support/{AccessToken,IssuedAccessLink}.php`, delivery mail/view
- Create: `src/Http/Controllers/AccessController.php`, private file response support
- Test: `tests/Feature/{ClaimFulfilment,AccessLink,PrivateFileDelivery,InternalDelivery,DeliveryRetry}Test.php`

**Interfaces:**
- Produces: `FulfilClaim::handle(Claim $claim): IssuedAccessLink`, `DeliveryDriver::response(AccessGrant $grant): Symfony\Component\HttpFoundation\Response`, and `DeliveryRegistry::driver(DeliveryType $type): DeliveryDriver`.

- [x] Write failing tests proving an eligible confirmed claim receives access synchronously, only one fulfilment/delivery exists, the returned link can be rendered immediately, and delivery mail queues only after commit.
- [x] Write failing tests for repeated `FulfilClaim` calls, queue retries, worker restarts, failure records with sanitized messages, and retry without duplicate mail.
- [x] Write failing access tests for repeated use before expiry, expiry/re-request copy, hash-only storage, purpose scope, mandatory `noindex,nofollow`, private/no-store caching, strict referrer policy, safe download headers, non-public disk enforcement, and deactivated/deleted offers retaining already-issued access.
- [x] Write failing internal-target tests proving the access route redirects but the target itself is deliberately not protected.
- [x] Run focused suites; expect failures for missing fulfilment/drivers.
- [x] Add failing event tests for `ClaimFulfilled`, `DeliverySucceeded`, and `DeliveryFailed`; every event must dispatch after commit with no raw token.
- [x] Add failing prune tests for configurable removal of unconfirmed subscriptions/claims and expired access tokens, plus due-date anonymization of retained unsubscribe proof without removing it early.
- [x] Implement the transaction, access issuer, delivery idempotency boundary, after-commit events, queued transactional mail, the two drivers, and extensions to `PruneCommand`.
- [x] Run focused suites, mail/list regression tests, Pint, and PHPStan; expect PASS.
- [x] Commit `feat: add audience fulfilment and access`.

### Task 7: Implement claim request and confirmation decisions

**Files:**
- Create: `src/Data/{OfferRequestData,RequestProof,ClaimRequestResult,ClaimConfirmationResult}.php`
- Create: `src/Actions/Claims/{RequestClaim,ConfirmClaim}.php`
- Create: `src/Http/Requests/ClaimRequest.php`, `src/Http/Controllers/{ClaimRequestController,ClaimConfirmationController}.php`
- Create: claim confirmation mail/view and confirmation/result views
- Modify: rate-limit support, routes, config, translations
- Test: `tests/Feature/{ClaimRequest,ClaimConfirmation,ClaimRenewal,ClaimAbuseProtection}Test.php`

**Interfaces:**
- Produces: `RequestClaim::handle(Offer $offer, OfferRequestData $input, RequestProof $proof): ClaimRequestResult` and `ConfirmClaim::handle(Claim $claim, string $verifier, RequestProof $proof): ClaimConfirmationResult`.
- Consumes: Task 6 `FulfilClaim`; existing `RequestSubscription` for proof-bearing list DOI; Task 4 models.

- [x] Write a failing decision-table test for unknown contacts; required-list new/pending/unsubscribed/confirmed contacts; optional-list checked/unchecked contacts; no-list contacts; verified/unverified contacts; and the identical public response.
- [x] Pin the locked optional-list rule: verified contacts receive direct resource fulfilment while an independently pending list DOI is requested or renewed.
- [x] Write failing tests for one-pending-claim renewal, old-verifier invalidation, fulfilled-claim replacement, resend cooldown per address/offer, concurrent requests, GET read-only behaviour, repeated/scanner GETs, repeated confirmation POSTs, POST proof, immediate result-button rendering, mandatory `noindex,nofollow` plus private/no-store on confirmation/result responses, and anti-enumeration.
- [x] Add failing after-commit event tests for `ClaimRequested` and `ClaimConfirmed`, and proof tests covering request, sent mail, confirmation, direct delivery, and admin actions without exposing raw tokens.
- [x] Run focused suites; expect failures for absent actions/controllers.
- [x] Implement request/confirmation transactions and after-commit mail dispatch, reusing Task 6 fulfilment and existing normalization, honeypot, minimum-fill, CSRF, locale, rate-limit, and proof patterns.
- [x] Run focused suites plus pure-list tests, Pint, and PHPStan; expect PASS.
- [x] Commit `feat: add audience claim consent flow`.

### Task 8: Add `leadmagnet` tags and automatic offer pages

**Files:**
- Create: `src/LiveTags/LeadMagnetLiveTagProvider.php`, `src/Http/Controllers/OfferPageController.php`, `src/Support/AcceptedSourceTag.php`
- Create: `resources/views/offer/{default,compact,fields,status}.blade.php`
- Modify: service provider, routes, config, translations, public form script/styles only where shared hooks require it
- Test: `tests/Feature/{LeadMagnetTag,OfferPage,OfferSourceAttribution,OfferAccessibility}Test.php`

**Interfaces:**
- Produces: `LeadMagnetLiveTagProvider` for `{{ leadmagnet:key }}`; `OfferPageController` routes `/{prefix}/{list-key}/{offer-key}` and `/{prefix}/{offer-key}`; `AcceptedSourceTag::fromRequest(Offer $offer, Request $request): ?string`.
- Consumes: Core `LiveTokenRenderContext` and `ThemePageResponse::make(string $title, string|HtmlString $html, ?string $locale = null, array $options = [])`.

- [x] Write failing provider tests for picker groups **Angebote / Lead-Magneten**, active offers, variants, escaping, preview, and Core usage discovery without disturbing `newsletter`.
- [x] Write failing route/theme tests for list and no-list URLs, disabled/inactive/mismatched offers, configurable prefix, localized theme rendering, copyable URL, indexable-by-default pages, per-offer `noindex,nofollow`, and no-JavaScript submission.
- [x] Write failing `?quelle=` tests for exact allow-list matches, configured-pattern matches, unknown/overlong/control-character values, absent values, and attempts to select offer/list/delivery by query parameter.
- [x] Write failing accessibility tests for labels, described errors, live status, focus, and both presentation variants.
- [x] Run focused suites; expect failures for missing provider/routes/views.
- [x] Implement provider, pages, accepted-source service, shared form components, and Core registrations. If `ThemePageResponse` cannot support the required theme response, stop with the mandated Core-seam marker.
- [x] Run all Rollout 4 tests, pure-list parity, JavaScript tests, Pint, and PHPStan; expect PASS.
- [x] Commit `feat: add automatic audience offer pages`.

## Rollout 5 — External anonymous and parameterized redirects — COMPLETE

**Evidence:** commits `a8ca132`, `43bf2df`, and `1fd4d5d`; anonymous redirects append nothing, parameter mappings are HTTPS-only and editor-owned, and email mapping remains fail-closed behind the config flag plus `audience.map-personal-data`.

### Task 9: Add safe external delivery and the single personal-data gate

**Files:**
- Create: `src/Delivery/ExternalRedirectDriver.php`, `src/Services/ExternalUrlBuilder.php`, mapping value objects/enums, offer-mapping audit model/table
- Modify: offer admin form, service provider, config, translations, privacy/external-link docs
- Test: `tests/Feature/{ExternalRedirect,ExternalMapping,PersonalDataGate,ExternalPreview}Test.php`

**Interfaces:**
- Produces: `ExternalUrlBuilder::build(Offer $offer, Claim $claim): string` and synthetic-only `ExternalUrlBuilder::preview(Offer $offer): string`.
- Authorization rule: email mapping is available only when `config('audience.allow_personal_data_in_urls') === true` and `Gate::allows('audience.map-personal-data')`; define the gate as allow-all for authenticated backend users only when the host has not already defined it.

- [x] Write failing target tests for HTTPS-only editor-configured URLs, no visitor target input, credentials, fragments, existing/duplicate query keys, Unicode/encoding, and safe error output.
- [x] Write failing mapping tests for fixed text, contact public reference, offer key, list key, accepted source tag, and claim reference; prove anonymous mode adds nothing.
- [x] Write failing email-mapping tests for flag off, gate denied, both enabled, persistent warning, required acknowledgement, audited mapping changes, and host gate override. Assert there are no package roles or policy classes.
- [x] Write failing preview tests proving only synthetic identities appear and no real contact is read.
- [x] Run focused suites; expect failures for missing builder/driver/UI.
- [x] Implement mapping, audit, preview, config, the overridable gate default, and redirect driver; never log full generated URLs containing personal data.
- [x] Run focused suites, Rollout 4 delivery tests, Pint, and PHPStan; expect PASS.
- [x] Commit `feat: add external audience redirects`.

## Rollout 6 — List export and “Abmeldungen abgleichen” — COMPLETE

**Evidence:** commits `61512a8`, `1deab08`, `ff5cd3a`, `277eb2e`, and `4ba6be2`; confirmed-only export is the default, full export is explicit, and high-impact/empty mode-B reconciliation is guarded.

### Task 10: Expose list membership and stream a per-list CSV

**Files:**
- Create: `src/Contracts/ListMembershipReader.php`, `src/Services/{ListAudience,ListExport,UnsubscribeUrlGenerator}.php`
- Create: Filament list export action/page
- Modify: list resource, translations, developer/operator docs
- Test: `tests/Feature/{ListAudienceService,ListExport}Test.php`

**Interfaces:**
- Produces: `ListMembershipReader::confirmed(NewsletterList $list, ?CarbonImmutable $confirmedBefore = null): iterable`, `ListExport::stream(NewsletterList $list): StreamedResponse`, and `UnsubscribeUrlGenerator::for(Subscription $subscription): string`.

- [x] Write failing service tests for confirmed/unsubscribed separation, stable documented DTO fields, unsubscribe URL generation, large-list iteration without loading all rows, and erased contacts.
- [x] Write failing CSV tests for email, status, subscription/confirmation dates, source tag, locale, consent proof references, UTF-8, quoting/formula-injection safety, authorization-by-backend-access only, and consumer-neutral filenames.
- [x] Run focused suites; expect failures for absent services/actions.
- [x] Implement the public services and streamed export without exposing table internals as the extension contract.
- [x] Run focused suites, admin tests, Pint, and PHPStan; expect PASS.
- [x] Commit `feat: add audience list export`.

### Task 11: Preview and execute unsubscribe reconciliation

**Files:**
- Create: `src/Enums/UnsubscribeSyncMode.php`, `src/Data/{UnsubscribeSyncInput,UnsubscribeSyncPreview,UnsubscribeSyncResult}.php`
- Create: `src/Services/{ParseUnsubscribeInput,PreviewUnsubscribeSync,ExecuteUnsubscribeSync}.php`
- Create: Filament page/action for **Abmeldungen abgleichen**
- Modify: `src/Enums/SubscriptionEventType.php`, list resource, translations, operator/privacy docs
- Test: `tests/Feature/{UnsubscribeSyncPreview,UnsubscribeSyncExecution,UnsubscribeSyncCsv}Test.php`

**Interfaces:**
- Produces: `PreviewUnsubscribeSync::handle(NewsletterList $list, UnsubscribeSyncInput $input): UnsubscribeSyncPreview` and `ExecuteUnsubscribeSync::handle(NewsletterList $list, UnsubscribeSyncInput $input, Illuminate\Contracts\Auth\Authenticatable $admin, RequestProof $proof): UnsubscribeSyncResult`.
- Modes: A `unsubscribe_supplied`; B `keep_supplied` with required cut-off applied only to subscriptions confirmed at or before it.

- [x] Write failing parser/preview tests for paste input, CSV upload, chosen email column, BOM/delimiter/blank/invalid/duplicate rows, normalized addresses, unknown-address counts, both modes, and no mutation during preview.
- [x] Write failing execution tests proving only confirmed list subscriptions are unsubscribed, mode B protects post-cut-off confirmations, unknowns are ignored/reported, contacts are never deleted, and reruns are idempotent.
- [x] Assert each change appends `unsubscribed_via_sync` with timestamp, full request IP/user agent where available, source note, and admin identifier.
- [x] Run focused suites; expect failures for absent services/page/event.
- [x] Implement parser, deterministic preview token/input hash, transactional execution, event proof, confirmation screen, and impact warning.
- [x] Run focused suites, ordinary unsubscribe/erasure tests, Pint, and PHPStan; expect PASS.
- [x] Commit `feat: add unsubscribe reconciliation`.

## Rollout 7 — Package verification and non-production smoke tests — COMPLETE

**Evidence:** commits `0546e27`, `7d5b393`, `c36a3f3`, `b89c9b1`, `8a0a458`, `d6a5319`, `4ba38b1`, `8eae93b`, `dc2a6e8`, `eaee10e`, `2f02d80`, `08650b6`, and `f6d9ebb`; the last complete package matrix passed with 326 PHP tests / 2542 assertions, 10 JavaScript tests, Pint, PHPStan, strict Composer validation, and a consumer production build.

### Task 12: Verify the distributable package as a whole

**Files:**
- Modify: `README.md`, `docs/{installation,admin,embedding,privacy,developer}.md`
- Create where useful: focused smoke-test fixtures/scripts that contain no credentials or consumer-specific content
- Test: complete repository matrix and a clean Composer install fixture

**Interfaces:**
- Produces: operator documentation for lists, three consent modes, offers, automatic pages, series duplication, export, reconciliation, testing, and troubleshooting; developer documentation for events, delivery drivers, membership services, retention, and data inventory.

- [x] Add documentation assertions/architecture tests proving no Editorial dependency, no consumer-side Node build, no package license check, no old package identity, and no internal planning docs in the Composer archive.
- [x] Run `composer validate --strict`, `composer test`, `npm test`, `composer format:check`, `composer analyse`, archive inspection, and supported PHP/Laravel/Testbench matrix jobs; all must pass.
- [x] Install the built archive in a clean fixture with Section Engine Core and Filament only; migrate, boot the panel, render both Live Tags, and verify published views/config/routes.
- [x] In `/Users/tobias/Sites/camindu` (Laravel 13, Filament 5, Core 1.10), use real SMTP delivery to an actual mailbox and a non-public local disk to smoke-test list signup and each offer delivery type, themed pages, repeated access, expiry, failures, source attribution, export, and both reconciliation modes; do not use a log mailer.
- [x] Inspect queues, database proof, HTTP headers, storage, and logs for idempotency and absence of raw secrets/unintended PII.
- [x] When `audience.allow_personal_data_in_urls` is disabled after an email mapping was saved, keep the public 404 fail-closed behaviour and show a persistent backend warning on every affected offer.
- [x] Fix only failures covered by a new regression test, rerun the full matrix, and commit each independently reviewable fix conventionally.
- [x] Commit documentation as `docs: document section engine audience` when verification is green.

## Editor UX (Revision 2.1) — COMPLETE

**Evidence:** specification/prototype commits `41f1e82` and `f78ac8f`; implementation and follow-up commits `c69d0ef`, `b20260f`, `097bc09`, `388d5be`, `d37b918`, `55eace3`, `3284d9d`, `81b4ba7`, `66601f1`, `116a925`, `5993c10`, and `6ee2599`.

- [x] Replace the editor-facing active switch with draft/published status; new offers start as drafts, draft pages return 404, and already-issued access survives a return to draft.
- [x] Reduce initial offer creation to title, file/link choice, and optional list; derive key, delivery type, consent mode, and seven-day lifetime.
- [x] Add the guided offer detail with publish controls, share link, isolated test run, **Neue Folge aus diesem Angebot**, optional text overrides, and advanced settings.
- [x] Add editable neutral German/English standard texts as their own backend navigation item.
- [x] Render the real automatic offer form, confirmation mail, delivery mail, and download thank-you page inside the preview tabs; remove placeholder previews.
- [x] Align the empty-state steps, draft-link presentation, field validation messages, public Audience pages, reusable private downloads, mail branding, and stalled-queue warning with the approved UX.
- [x] Keep `{{ newsletter:… }}` pure-list signup compatibility unchanged and keep consumer names/content out of package runtime files.

## Backend UX cleanup — COMPLETE

**Evidence:** list/offer key guidance `7b0772a`; offer list preselection `f8f1cd5`; compact tables and list-detail actions `b148b8d`; contact-column overflow fix `1ecd6d4`; concise blocked-delivery status `e0f40a2`; governing documentation `2732ba6`.

- [x] Generate editable list keys live from the name, show the live `{{ newsletter:… }}` tag, and warn before changing a key that already has usages or subscriptions. Verify equivalent offer-key behaviour.
- [x] Preselect the last-used active list for new offers, falling back to the newest active list; offer **Keine Liste – nur Datei verschicken** only as an explicit choice or when no active list exists (`f8f1cd5`).
- [x] Make list, offer, and contact rows open their record; reduce direct row actions to one contextual copy icon plus an ellipsis group where needed; move delete to detail/bulk actions.
- [x] Put confirmed export, full audit export, reconciliation, and new-offer actions on the list detail page.
- [x] Verify all three tables at 1280 px without horizontal scrolling and capture the three table screenshots plus the list-detail screenshot.
- [x] Run the complete package verification matrix: strict Composer validation, 334 PHP tests / 2622 assertions, 10 JavaScript tests, Pint, and PHPStan all pass.

## Generic external list embeds — COMPLETE

**Evidence:** design `f051177`; domain and branding `e1071f8`; hosted/CORS/Double-Opt-in flow `636047c`; package-served Shadow-DOM component `c692aa3`; Filament administration and copyable setup `404ca50`; static-analysis correction `b405915`; public documentation `69ad01c`.

- [x] Add installation-neutral external embeddings that bind one public key and exact HTTPS origins to one Audience list; no consumer or central service is hard-coded.
- [x] Serve an accessible no-build `<audience-newsletter>` Web Component with open Shadow DOM and a working Light-DOM/No-JavaScript fallback.
- [x] Reuse the existing rate limits, honeypot, encrypted consent context, proof events, queue mail and Double Opt-in; retain only source origin/path and never visitor query/fragment.
- [x] Restrict CORS and submissions to exact configured origins without credentials; bind every context to embed and list; return only to an origin that remains allowed.
- [x] Add per-list sender name, public logo and accent color to external form, confirmation mail, confirmation page and result pages with installation-branding fallback.
- [x] Add the Filament resource with origin/return validation, list preselection, disable behavior, compact table and directly copyable integration code.
- [x] Document CSP, public branding storage, `APP_URL`, mail/queue, privacy/proof ownership and the generic per-installation operating model.
- [x] Run the complete matrix on 2026-12-07: strict Composer validation, 352 PHP tests / 2822 assertions, 15 JavaScript tests, Pint, PHPStan and Composer archive inspection all pass.

**Open for consumers:** install a pushed package commit, run the migration, create each installation's own embed records, configure public `APP_URL`, branding storage, SMTP/queue and CSP, then smoke-test the real external origin before launch. This is deployment work, not package implementation.

## Rollout 8 — Install Audience in Camindu first — IN PROGRESS

### Task 13: Validate the first real product use

**Files:** Camindu consumer project only for its install/config/content checklist; no Camindu-specific package files.

- [x] Integrate Audience on Camindu branch `feature/audience` through a local Composer path repository, without touching Editorial or adding Camindu content to the package (`b4ca247`, `154de4d`).
- [x] Create list **KI im Unternehmen** (`ki-im-unternehmen`) with Camindu-owned neutral copy through the consumer setup seeder.
- [x] Embed `{{ newsletter:ki-im-unternehmen variant="compact" }}` as the final Smart Section on every public page (`8857796`). Core resolves the Live Tag in ordinary Smart Sections, so there is no Core seam blocker; the form now sits directly above, not inside, the footer.
- [x] Create **KI-Inventur-Check** in `list_required` mode with seven-day access, private local storage, and draft status. Its automatic page correctly returns 404 while the offer is a draft.
- [x] Add and validate a visibly labelled, technically valid placeholder PDF. Package architecture coverage rejects Camindu-specific names/content (`4f8d029`).
- [x] Trigger the real SMTP smoke flow: the list confirmation and offer-test confirmation were processed successfully, for **2 actually sent test mails**.
- [ ] Finish the current SMTP smoke flow. On 2026-11-23 Camindu held five ready `default` jobs with zero attempts (three `ConfirmSubscriptionMail`, one `ConfirmOfferTestRunMail`, and one `DeliverOfferTestRunMail`). The visible workers belonged to VeraLinear, not Camindu. A synchronous SMTP control mail was accepted without error, isolating the remaining problem to queue operation. Start a Camindu worker deliberately, decide whether to process or discard the stale test jobs, and then verify a fresh confirmation and delivery before acceptance.
- [ ] Replace the placeholder with the real **KI-Inventur-Check** PDF and approve the final offer/list/mail/page copy, source allow-list, and download success criteria.
- [ ] Verify the real product paths for new, already confirmed, pending, and unsubscribed contacts; repeated access; automatic page and `leadmagnet` picker/usage discovery; export; and both reconciliation modes.
- [ ] Remove the Rollout-7/editor smoke data before launch: `r7-*` lists/offers, `ux-*` offers, test contacts/subscriptions/claims/test runs, and `storage/app/private/audience-smoke/*`. Replace and remove the placeholder PDF only after the final PDF is installed.
- [x] Keep all Camindu names, copy, setup data, and files in the Camindu repository; package runtime files remain consumer-neutral.
- [ ] Record final product-use acceptance, mail/download evidence, cleanup evidence, and rollback steps in Camindu.

### Live-gang checklist for Audience 1.0 and Camindu

- [ ] Create the new GitHub repository `section-engine-audience` only after explicit authorization; preserve the existing repository history.
- [ ] Push the approved release state and create tag `1.0.0` only after explicit authorization and a green release matrix.
- [ ] Replace Camindu's local Composer path repository with the new VCS repository/version, update the lock file, and verify a clean production-style Composer install.
- [ ] Install the final PDF and remove all smoke/test data listed above before opening the offer or signup to real visitors.
- [ ] Set server `APP_URL` to Camindu's real public HTTPS address before caching configuration or starting workers; verify generated mail, confirmation, unsubscribe, offer, and download links.
- [ ] Configure and test the production SMTP `MAIL_*` settings without committing credentials; send a real confirmation and delivery mail to an approved mailbox.
- [ ] Configure a writable, non-public production disk for private offer files; prove the PDF is unreachable directly and byte-identical through a valid access link.
- [ ] Run a supervised queue worker for the configured Audience/default queue, with restart/deployment handling and monitoring for stalled `queued` deliveries.
- [ ] Run migrations, cache configuration/routes/views as appropriate, restart workers, and perform the final list signup, offer DOI, download, expiry/re-request, unsubscribe, export, reconciliation preview, and failure-path smoke checks.
- [ ] Confirm backups and rollback for database, storage, package version, and Camindu deployment before publishing.

## Rollout 9 — Switch Leibnizer by fresh installation

### Task 14: Replace the frozen legacy consumer safely

**Files:** Leibnizer consumer projects and legacy repository metadata only; package remains generic.

- [ ] Inventory development/live lists, tags, settings, templates, and whether any real contacts appeared after the original audit.
- [ ] Confirm the expectation that there are no real contacts. If contacts exist, Tobias owns the one-time CSV transfer and validation; back up legacy tables and define rollback before changing the consumer.
- [ ] Install Audience fresh, recreate lists/config/copy, update provider/package references while retaining existing `{{ newsletter:… }}` content, and transfer contacts by CSV only if needed.
- [ ] Run pure-list parity plus mail, unsubscribe, erasure, admin, Core picker/usage, and theme smoke tests in development, then repeat the approved deployment checks in live.
- [ ] After explicit destructive approval and a verified rollback window, remove old `section_engine_newsletter_*` tables.
- [ ] Mark the legacy repository superseded and archive it only after both Leibnizer environments are verified; keep the `v1.4.0` tag/history discoverable.

## Self-review against Revision 2

- [x] Exactly nine rollout steps are represented, in the same order as the approved spec; Rollouts 1–7 and Editor UX Revision 2.1 are complete, Rollout 8 is in progress.
- [x] All three consent modes and the verified-contact direct-delivery matrix are assigned to tests and actions.
- [x] Automatic pages, **Neue Folge aus diesem Angebot**, the `quelle` allow-list/pattern rule, export, and both **Abmeldungen abgleichen** modes are explicit tasks.
- [x] The only personal-data authorization is the config flag plus `audience.map-personal-data`; no package policy/role subsystem is planned.
- [x] Camindu precedes Leibnizer, and Leibnizer uses a fresh installation with optional CSV transfer.
- [x] Revision-2 exclusions remain outside all implementation tasks.
- [x] Private files, internal targets, external redirects, access reuse/expiry, fulfilment/delivery idempotency, erasure/suppression, events, retention, observability, docs, and Core-only installation have owners and verification steps.

## Resolved rollout inputs

1. Automatic offer pages are indexable by default and use the per-offer **Suchmaschinen ausschließen** switch; confirmation, result, and access pages are always `noindex,nofollow` and private/no-store.
2. Rollout 7 runs in `/Users/tobias/Sites/camindu` with Laravel 13, Filament 5, Core 1.10, real SMTP delivery, and a non-public local disk.
3. Camindu's first offer is the draft PDF **KI-Inventur-Check** in `list_required` mode. Setup, copy proposal, private storage, and placeholder PDF exist; the real PDF and final copy approval remain open.
4. Leibnizer is expected to have no real contacts at cut-over; if that changed, Tobias owns the one-time CSV transfer and validation.
5. Core resolves Audience Live Tags inside ordinary Smart Sections. Camindu uses that seam for the newsletter signup directly above the footer; no Core workaround or Core change was needed.
6. The offer detail previews use the real public form, confirmation-mail, delivery-mail, and thank-you-page templates with current offer text and synthetic preview data.

## Maintenance log

- 2026-12-15 — Made the required offer checkbox label editable and localizable in `9385360`: installations can set a central standard and override it per offer; editor previews and public forms resolve the same value, and the immutable consent snapshot now contains both the displayed consent text and the required checkbox label. Full verification: 354 PHP tests / 2835 assertions, 15 JavaScript tests, Pint, PHPStan, and strict Composer validation pass.
- 2026-12-14 — Clarified the offer editor preview in `5f69f50`: the real public templates remain visible but deliberately non-interactive, and the editor now explains that input and sending are disabled there and that the isolated test run is the correct end-to-end check. In Camindu production, the mailer was changed from `log` to the installation's existing SMTP configuration, the stale queue worker configuration was restarted, and a fresh offer test confirmation completed with zero pending and zero failed jobs. Confirmation-link delivery still remains part of the final consumer smoke flow.
- 2026-12-07 — Generic external list embeds completed in `f051177`, `e1071f8`, `636047c`, `c692aa3`, `404ca50`, `b405915`, and `69ad01c`: each Audience installation can now expose its own lists on exact allow-listed external websites through a package-served Shadow-DOM component, central Double Opt-in and per-list branding. Final package matrix: 352 PHP tests / 2822 assertions, 15 JavaScript tests, strict Composer validation, Pint, PHPStan, and Composer archive inspection. Consumer installation, migration, CSP/`APP_URL`/SMTP/queue setup and real-origin smoke tests remain offline deployment tasks.
- 2026-11-29 — Added the mandatory GitHub-first agent workflow in `99a41d7`: every assignment now starts with a fetched ahead/behind and worktree-state report; foreign changes or a branch behind `origin` stop work; worktrees, destructive handling of foreign changes, direct server copies, and unapproved push/merge/release/deploy are prohibited; every handoff must state the exact commit and whether it is pushed, merged, deployed, or still offline.
- 2026-11-23 — Sent one synchronous control mail through Camindu's configured SMTP transport to the authorized `eq3w.de` catch-all. The mailer completed without exception, logs contain no SMTP/transport failure, and the queue remained unchanged at five pending jobs with zero failed jobs. This confirms the configured SMTP path independently of the still-missing Camindu worker; no stale Audience job was processed.
- 2026-11-23 — Missing Camindu test mail diagnosed without changing application state: SMTP remains configured and the connection values still match the previously working Leibnizer reference, configuration is not cached, no failed jobs or SMTP errors exist, and all five queued Audience mails have zero attempts. Root cause is operational: no Camindu queue worker was running; the observed workers use `/Users/tobias/Sites/veralinear/app`. No queued mail was processed during diagnosis.
- 2026-11-20 — Backend UX cleanup completed in `2732ba6`, `7b0772a`, `f8f1cd5`, `b148b8d`, `1ecd6d4`, and `e0f40a2`. List/offer keys now guide editors safely, all Audience tables use compact record-opening layouts, list operations live on the detail page, and the 1280 px screenshot check plus the full package matrix pass. Rollouts 4–7 and Editor UX 2.1 remain complete; Rollout 8 remains open for the real PDF, final product-path acceptance, test-data cleanup, and documented Camindu acceptance. The live-gang checklist still requires the authorized GitHub repository/tag `1.0.0`, Camindu's VCS switch, and production `APP_URL`, SMTP, private disk, and queue worker.
