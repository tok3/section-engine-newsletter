# Section Engine Audience Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Replace the frozen Newsletter package with Section Engine Audience on the same Git history, preserve the proven list-signup behaviour, and then add editor-operated offers and secure delivery in the design's rollout order.

**Architecture:** The package keeps Section Engine Core as its only CMS integration boundary and registers separate `newsletter` and `leadmagnet` Live Tag providers. Existing list consent remains a distinct domain from offer claims; claim confirmation mints an idempotent, time-limited access grant, while delivery and external handoff effects have their own idempotency boundaries. Consumer migrations happen only after the package is verified independently.

**Tech Stack:** PHP 8.3, Laravel 11–13, Filament 5, Orchestra Testbench, PHPUnit 11/12, PHPStan/Larastan, Blade, vanilla JavaScript/jsdom, Composer-first distribution.

**Spec:** `docs/superpowers/specs/2026-11-18-section-engine-audience-design.md`

## Global Constraints

- Work only in `tok3/section-engine-audience`; never modify Section Engine Core or Editorial from this repository.
- Use only Core's documented `LiveTagProvider`, `LiveTokenRenderContext`, `LiveTagUsageFinder`, `LiveTagRegistry`, and `SectionEngineAccess` seams. If one is insufficient, stop with `BLOCKED_BY_CORE_SEAM: <description>`.
- Audience 1.0 depends on Laravel 11–13, Filament 5, and Section Engine Core only; Editorial must not enter the dependency graph or testbench.
- Installation is Composer-first. Consumers need no npm or build step.
- Preserve generic, configurable branding, copy, URLs, and locales; no Leibnizer- or Camindu-specific package content.
- Preserve full-IP and User-Agent proof for every consent/action step until the configured erasure or retention path deliberately deletes or minimizes it.
- Public forms work without JavaScript and retain labels, `aria-describedby`, `aria-live`, and focus handling.
- GET never changes consent or performs irreversible fulfilment. Confirmation and state changes use POST.
- Email or internal database IDs never enter generated URLs by default.
- No campaign composer, bulk sending, CRM sync, runtime licence check, Editorial integration, arbitrary editor code, or protected-members-area semantics.
- Every production change starts with a failing test. Each implementation task gets one Conventional Commit. Run relevant tests before each commit and the complete matrix before completion.
- Do not push or create any tag except the explicitly authorized legacy `v1.4.0` tag. Audience release tags and remote changes require separate authorization.
- Internal planning files under `docs/superpowers/**` remain excluded from Composer archives and public documentation.
- **Current execution boundary:** implement only rollout steps 1–3. Rollout steps 4–10 remain unchecked and must not be started in this session.

## File Structure

- Package identity and bootstrapping: `composer.json`, `composer.lock`, `src/SectionEngineAudienceServiceProvider.php`, `src/SectionEngineAudiencePlugin.php`, `config/section-engine-audience.php`, `testbench.yaml`, `workbench/app/Providers/AudienceAdminPanelProvider.php`.
- Existing list signup: `src/LiveTags/NewsletterLiveTagProvider.php`, controllers/services/models under `src/`, `routes/web.php`, `resources/views/{form,mail,pages}`, `resources/lang/{de,en,es}`, and `database/migrations/*audience*`.
- Offers and access: new `src/{Models,Enums,Services,Http,Contracts,Delivery,Connections}` classes, new migrations/factories, `resources/views/{offer,delivery}`, and Filament resources.
- Core discovery: providers implement `LiveTagProvider`; admin usage screens call `LiveTagUsageFinder::usagesFor()`/`summaryFor()`; all admin visibility/actions use package policies plus `SectionEngineAccess`.
- Verification: ported PHPUnit tests under `tests/`, jsdom tests under `tests/js`, Composer validation/archive checks, Pint, and PHPStan.
- Consumer rollout: `/Users/tobias/Sites/leibnizer-dev`, `/Users/tobias/Sites/leibnizer`, and `/Users/tobias/Sites/camindu` each receive their own repository-local commits and verification; package-specific copy never moves back into Audience.

## Review Focus

- A saved `{{ newsletter:key }}` token must still resolve through Core after the package rename and render the same accessible form; covered in Rollout 3 parity tests.
- A repeat request for an already-confirmed list subscription must not rewrite original consent proof; covered by the ported request/confirmation tests in Rollout 3 and claim tests in Rollout 4.
- Claim confirmation, repeated clicks, queue retries, and mail scanners must not duplicate grants, consent changes, delivery mail, or handoffs; covered in Rollouts 4 and 6.
- An unsubscribed contact must be able to claim a claim-only offer without silent resubscription; covered in Rollout 4.
- Direct PII mapping must be impossible without the dedicated ability and persistent acknowledgement, while anonymous redirects remain the default; covered in Rollout 5.

---

## Rollout 1 — Freeze Newsletter v1.4.0

### Task 1: Verify or create the frozen legacy tag

**Files:** None.

**Interfaces:**
- Consumes: the release commit whose `composer.json` still names `tok3/section-engine-newsletter` and whose complete matrix is green.
- Produces: an annotated `v1.4.0` tag pointing at that exact commit; the working branch remains free for Audience changes.

- [ ] **Step 1: Verify the clean baseline and release identity**

Run: `git status --short --branch && git show -s --format='%H %s' HEAD && composer validate --strict && composer test && npm test && composer format:check && composer analyse -- --no-progress`

Expected: only the approved internal spec/plan may be untracked; Composer is valid; 148 PHPUnit tests and 9 JavaScript tests pass; Pint and PHPStan pass.

- [ ] **Step 2: Verify the tag target**

Run: `git cat-file -t v1.4.0 && git rev-parse v1.4.0^{} HEAD`

Expected: type `tag`, and both hashes are `1967232e91b5a06fd3723dc8be28f2adf780f4ae`. If the tag is absent, create `git tag -a v1.4.0 -m 'Section Engine Newsletter 1.4.0' 1967232`; if it points elsewhere, stop instead of rewriting it.

- [ ] **Step 3: Record the freeze boundary**

No source commit is created for a pre-existing correct tag. Never move or recreate the tag, and do not push it in this session.

## Rollout 2 — Rebrand the working repository and port every test

### Task 2: Rename the complete package surface to Audience

**Files:**
- Create: `tests/Architecture/PackageIdentityTest.php`
- Rename: `config/section-engine-newsletter.php` → `config/section-engine-audience.php`
- Rename: `src/SectionEngineNewsletterServiceProvider.php` → `src/SectionEngineAudienceServiceProvider.php`
- Rename: `src/SectionEngineNewsletterPlugin.php` → `src/SectionEngineAudiencePlugin.php`
- Rename: `workbench/app/Providers/NewsletterAdminPanelProvider.php` → `workbench/app/Providers/AudienceAdminPanelProvider.php`
- Rename: the three `database/migrations/*section_engine_newsletter*` stubs to `*section_engine_audience*`
- Modify: `composer.json`, `composer.lock`, `package.json`, `phpunit.xml.dist`, `phpstan.neon.dist`, `testbench.yaml`, `AGENTS.md`, `README.md`, `CHANGELOG.md`, `docs/*.md`
- Modify: every PHP file under `src/`, `database/factories/`, `routes/`, and `tests/`
- Modify: every Blade/CSS/JavaScript hook under `resources/views/`, language namespace usage under `resources/lang/`, and `tests/js/form.test.mjs`

**Interfaces:**
- Consumes: the frozen Newsletter behaviour and the existing Core interfaces without alteration.
- Produces: Composer package `tok3/section-engine-audience`; namespace `Tok3\SectionEngineAudience`; `SectionEngineAudienceServiceProvider`; `SectionEngineAudiencePlugin`; config/view/translation/route/command/rate-limiter/session namespace `section-engine-audience`; table prefix `section_engine_audience_*`; test namespace `Tok3\SectionEngineAudience\Tests`; list Live Tag prefix still exactly `newsletter`.

- [ ] **Step 1: Write the failing package-identity test**

Create `PackageIdentityTest::test_package_uses_only_the_audience_identity()` to assert the Composer name/autoload/provider, Audience config/provider/plugin files and classes, route and table prefixes, and absence of the legacy PHP namespace/package/config/view/route/table identifiers from production, test, workbench, and public-documentation paths. Exclude `docs/superpowers/**` and historical legacy release notes from the absence scan. Construct forbidden strings in fragments so the test does not flag itself.

- [ ] **Step 2: Run the identity test and watch it fail**

Run: `vendor/bin/phpunit tests/Architecture/PackageIdentityTest.php`

Expected: FAIL because the repository still exposes the Newsletter package identity.

- [ ] **Step 3: Rename package bootstrapping and namespaces**

Rename the files above and replace `Tok3\SectionEngineNewsletter` with `Tok3\SectionEngineAudience`. Change the Composer/package/testbench/workbench identity, provider/plugin IDs, config key, publish namespaces, command name, rate-limiter name, session keys, route names/default route prefix, view namespace, and translation namespace to Audience. Keep `NewsletterLiveTagProvider::prefix(): string` returning `newsletter` and keep newsletter-specific copy/model concepts where they describe list consent rather than package identity.

- [ ] **Step 4: Rename persistence and frontend package hooks**

Rename every migration filename and `section_engine_newsletter_*` table to `section_engine_audience_*`; update model `$table` values, foreign keys, factories, retention SQL, and tests. Rename package-owned CSS hooks from `.sen-newsletter*`/`--sen-*` to `.sea-newsletter*`/`--sea-*`, and JavaScript data hooks to `data-sea-newsletter-*`; keep semantic `newsletter-*` form anchors so existing source-fragment behaviour remains stable. Rename the missing-provider marker to `data-section-engine-audience-missing`.

- [ ] **Step 5: Port public and internal documentation**

Describe the current rebranded list-signup capability as Audience without promising not-yet-built offers. Replace install/config/provider/route/table examples with Audience names, mark Newsletter v1.4.0 as the frozen legacy line in `CHANGELOG.md`, and keep `{{ newsletter:… }}` examples unchanged. Update `AGENTS.md` to the Audience package scope while retaining the Core-seam stop rule and no-campaign boundary.

- [ ] **Step 6: Regenerate Composer metadata and run focused tests**

Run: `composer update --lock --no-install --no-scripts && composer dump-autoload && vendor/bin/phpunit tests/Architecture/PackageIdentityTest.php tests/Feature/PackageBootTest.php tests/Feature/FormTest.php && npm test`

Expected: Composer lock/root metadata names Audience; identity, boot, and form tests pass; all 9 jsdom tests pass using the new hooks.

- [ ] **Step 7: Commit the rebrand**

Run: `git add AGENTS.md CHANGELOG.md README.md composer.json composer.lock config database docs package.json phpstan.neon.dist phpunit.xml.dist resources routes src testbench.yaml tests workbench && git commit -m "refactor: rename newsletter package to audience"`

Expected: one commit containing the mechanical rename, ported tests, internal spec, and this plan; no offer/claim/delivery functionality.

## Rollout 3 — Prove pure list-signup parity under Audience

### Task 3: Verify the complete legacy behaviour and token compatibility

**Files:** No production files. Add a test only if the ported suite does not already make the `{{ newsletter:… }}` Core rendering assertion explicit.

**Interfaces:**
- Consumes: `SectionEngineAudienceServiceProvider` registering `NewsletterLiveTagProvider` through Core's `LiveTagRegistry`.
- Produces: evidence that the v1.4.0 list signup, double opt-in, unsubscribe, proof, admin, localization, accessibility, mail, retention, and no-JS/JS behaviour remains green while saved `newsletter` tags still render.

- [ ] **Step 1: Run the explicit compatibility slice**

Run: `vendor/bin/phpunit tests/Feature/PackageBootTest.php tests/Feature/FormTest.php tests/Feature/SubscribeTest.php tests/Feature/ConfirmationTest.php tests/Feature/UnsubscribeTest.php`

Expected: PASS; `LiveTagRegistry::has('newsletter')` is true; `PageRenderer` turns `{{ newsletter:news }}` into the Audience form; subscribe/confirm/unsubscribe flows use Audience routes and tables.

- [ ] **Step 2: Run the complete package matrix**

Run: `composer validate --strict && composer test && npm test && composer format:check && composer analyse -- --no-progress && git diff --check`

Expected: 148 ported PHPUnit tests and 9 JavaScript tests pass with no skips; Composer, Pint, PHPStan, and whitespace checks pass.

- [ ] **Step 3: Verify Composer-first distribution**

Run: `composer archive --format=tar --dir=/tmp && tar -tf /tmp/tok3-section-engine-audience-*.tar | rg '(^|/)(docs/superpowers|node_modules|vendor|AGENTS\.md)(/|$)'`

Expected: Composer builds the Audience archive; the final `rg` returns no matches, proving internal planning/build dependencies are absent. Delete only the generated `/tmp/tok3-section-engine-audience-*.tar` after inspection.

- [ ] **Step 4: Record parity**

No commit is needed when verification adds no file. If an explicit compatibility test was missing, add it test-first and commit only that test as `test: prove newsletter tag compatibility`.

## Rollout 4 — Offers, claims, grants, private/internal delivery, and `leadmagnet`

### Task 4: Add the offer and claim persistence model

**Files:**
- Create: migrations for `section_engine_audience_offers`, `*_claims`, `*_access_grants`, `*_deliveries`, and append-only claim evidence
- Create: `src/Models/{Offer,Claim,AccessGrant,Delivery}.php`, matching factories and status/type enums
- Modify: existing contact/list/subscription models and the base Audience migration only while Audience 1.0 remains unreleased
- Test: `tests/Feature/{OfferModels,ClaimModels,Erasure}Test.php`

**Interfaces:**
- Produces: one optional list per offer; at most one pending claim per contact/offer; hash-only verifiers; unique fulfilment/idempotency keys; repeatable unexpired grant; deliberate contact-erasure cascades and detachable/minimizable evidence.

- [ ] Write migration/model tests first for uniqueness, state casts, hash-only storage, retention, and cascades; run them RED.
- [ ] Implement the schema, models, factories, enums, and relationships; run the focused tests GREEN.
- [ ] Commit `feat: add audience offer and claim domain`.

### Task 5: Add offer administration and the `leadmagnet` provider

**Files:**
- Create: `src/Filament/Resources/OfferResource.php` and offer pages/schemas; `src/LiveTags/LeadMagnetLiveTagProvider.php`; preview views; Audience policy/ability classes
- Modify: `SectionEngineAudiencePlugin`, `SectionEngineAudienceServiceProvider`, translations, navigation, existing list/contact resources
- Test: `tests/Feature/{OffersAdmin,LeadMagnetProvider,Authorization}Test.php`

**Interfaces:**
- Consumes: Core `LiveTagProvider`, `LiveTokenRenderContext`, `LiveTagUsageFinder`, and `SectionEngineAccess` exactly as shipped.
- Produces: active `leadmagnet` insert options, generated/editable keys, disabled editor previews, usage summaries, and progressive Filament forms with claim-only/optional/required newsletter modes.

- [ ] Test the provider registration, picker grouping, escaping, preview, key lifecycle, policy abilities, and compliance acknowledgement RED.
- [ ] Implement admin/provider/view/translation code without visitor fulfilment; run GREEN.
- [ ] Commit `feat: manage audience offers`.

### Task 6: Implement claim confirmation and idempotent access grants

**Files:**
- Create: claim request/confirmation controllers, requests, `RequestClaim`, `ConfirmClaim`, limiter/fingerprint support, claim mail, routes, views, and events
- Modify: `routes/web.php`, config, mail branding, list-subscription service where atomic dual-purpose confirmation is required
- Test: `tests/Feature/{ClaimRequest,ClaimConfirmation,ClaimConsent,ClaimAbuse}Test.php`

**Interfaces:**
- Produces: pending-claim renewal with rotated verifier/cooldown; purpose-separated proof; POST confirmation transaction; exactly one grant; generic public responses; no silent resubscription.

- [ ] Write RED tests for new/already-confirmed/unsubscribed contacts, all three consent modes, scanner-safe GET, replayed POST, cooldown, and atomic rollback.
- [ ] Implement the minimal request/confirmation services, mail, events, routes, and accessible views; run GREEN.
- [ ] Commit `feat: confirm audience claims and grant access`.

### Task 7: Add private-file and internal-destination delivery

**Files:**
- Create: delivery contracts/registry, private file and internal redirect drivers/controllers, delivery mail/job, storage validation, result/access views
- Modify: offer admin delivery step, config, routes, models/events, operator/privacy/developer docs
- Test: `tests/Feature/{PrivateFileDelivery,InternalDelivery,DeliveryMail,DeliveryIdempotency}Test.php`

**Interfaces:**
- Produces: immediate working access links; safe private download headers; public internal redirects labelled as non-protection; after-commit, retry-safe delivery mail; `DeliverySucceeded`/`DeliveryFailed`.

- [ ] Write RED tests for expiry/revocation, path isolation, headers, repeatable access, once-only delivery effects, queue retry, and sanitized failures.
- [ ] Implement drivers, access routing, jobs/mail, admin fields, events, and docs; run GREEN.
- [ ] Commit `feat: deliver confirmed audience offers`.

## Rollout 5 — Anonymous and parameterized external redirects

### Task 8: Add safe external URL delivery and explicit field mapping

**Files:**
- Create: external redirect driver/value objects, URL mapping validator/builder, synthetic preview/test action, mapping audit fields
- Modify: offer form, policies, config, translations, external redirect/operator/privacy docs
- Test: `tests/Feature/{ExternalRedirect,ExternalMapping,ExternalMappingAuthorization}Test.php`

**Interfaces:**
- Produces: HTTP(S)-only fixed destinations; anonymous default; allow-listed fixed/public-ref/email/offer/list/source/claim values; PII warning plus acknowledgement and ability; synthetic previews that never use real contact data.

- [ ] Test URL schemes, encoding, duplicate parameters, fragments, sensitive-field authorization/acknowledgement, referrer policy, and visitor inability to supply targets RED.
- [ ] Implement validation/building/admin disclosure and docs; run GREEN.
- [ ] Commit `feat: add external audience redirects`.

## Rollout 6 — Prepared connections and single-use handoffs

### Task 9: Add the connection contract and reference receiver

**Files:**
- Create: connection/handoff migrations, models, encrypted secret casts, adapter contract/registry, code mint/redeem services, admin resource, reference receiver fixture
- Modify: offer connection selection, policies, routes, config, developer/external redirect docs
- Test: `tests/Feature/{ConnectionsAdmin,HandoffRedemption,ConnectionContract}Test.php`

**Interfaces:**
- Produces: administrator-only secret management; editor-selectable active connection/path; short-lived hash-only single-use code; server-to-server redemption returning only allowed fields; bounded timeout/retry and sanitized errors.

- [ ] Test secret hiding, origin/path allow-lists, fresh code per access click, one successful redemption, expiry/race/replay, allowed fields, and reference receiver conformance RED.
- [ ] Implement connection, handoff, adapter, fixture, authorization, and docs; run GREEN.
- [ ] Commit `feat: add secure audience handoffs`.

## Rollout 7 — Replace Newsletter in Leibnizer development

### Task 10: Switch the development consumer without changing saved tags

**Files (consumer repository `/Users/tobias/Sites/leibnizer-dev`):**
- Modify: `composer.json`, `composer.lock`, `app/Providers/Filament/AdminPanelProvider.php`, `app/Console/Commands/LeibnizerSetup.php`, `resources/css/app.css`, `resources/setup/startseite/3-newsletter.html`, `resources/views/themes/leibnizer/partials/article-end.blade.php`, `tests/Feature/LeibnizerSetupTest.php`
- Create/modify: Audience config and clean Audience migrations only as required by the package install

**Interfaces:**
- Consumes: released/candidate Audience package; saved `{{ newsletter:… }}` content remains byte-for-byte compatible.
- Produces: development install using Audience provider/plugin/config/table/CSS names and recreated test list/copy; no legacy data migration.

- [ ] In the consumer repository, first add failing setup/render tests for Audience identity and the unchanged saved newsletter tags.
- [ ] Replace package/provider/config/setup/style references, migrate the clean schema, and run the consumer's full matrix.
- [ ] Commit in the consumer repository only: `refactor: replace newsletter with audience`.

## Rollout 8 — Complete package and Leibnizer verification

### Task 11: Run release matrices and non-production smoke tests

**Files:** Test fixtures or defect fixes only; every fix follows RED→GREEN and gets its own Conventional Commit in the owning repository.

**Interfaces:**
- Produces: package matrix, Leibnizer matrix, Composer archive inspection, and real non-production mail/file/internal/anonymous/parameter/handoff evidence.

- [ ] Run Audience `composer validate --strict`, PHPUnit, jsdom, Pint, PHPStan, archive inspection, and dependency check proving Editorial is absent.
- [ ] Run Leibnizer development's complete test/build matrix and render existing newsletter placements.
- [ ] Smoke-test a list signup plus one offer of each delivery/handoff type with a real mail transport in non-production; verify database proof/idempotency and logs contain no raw secrets.
- [ ] With separate authorization, create the Audience `v1.0.0` release commit/tag and push the full history to the new `section-engine-audience` remote. Otherwise stop with a release-ready report.

## Rollout 9 — Replace the live consumer and retire legacy storage

### Task 12: Deploy Audience to Leibnizer live, verify, then clean up

**Files (consumer repository `/Users/tobias/Sites/leibnizer`):** the same package/provider/setup/style/test surfaces as Rollout 7, plus a separately reviewed legacy-table cleanup migration only after live verification.

**Interfaces:**
- Produces: live Audience install with verified list signup and offers; legacy Newsletter tables removed only after evidence that no rollback/data preservation need remains; legacy repository marked superseded.

- [ ] Prepare and test the live consumer commit without touching production data.
- [ ] Deploy through the established consumer process; verify list signup, confirmation, unsubscribe, offer access, queue, scheduler, and admin authorization.
- [ ] After an explicit post-verification decision, add/run the one-way legacy table cleanup and archive/supersede the old repository. These destructive/external actions require fresh authorization.

## Rollout 10 — First independent product use in Camindu

### Task 13: Install Audience and ship Camindu's first real lead magnet

**Files (consumer repository `/Users/tobias/Sites/camindu`):** determine the repository's actual panel/setup/theme/test files in a separate Camindu design and implementation plan; do not add Camindu copy or assets to the package.

**Interfaces:**
- Consumes: Audience v1.0.0 and documented editor workflow.
- Produces: a real Camindu offer created through Audience's generic UI, plus consumer tests and operator feedback filed as package issues rather than hidden consumer workarounds.

- [ ] Write and approve a Camindu-local mini-design for the actual asset, consent mode, delivery type, copy, and placement.
- [ ] Install/register Audience test-first, create the offer through the operator workflow, insert it through Core's Plugin Tag picker, and run the Camindu matrix.
- [ ] Record product-use findings; fix package defects in Audience through separate RED→GREEN tasks, never by adding a private Core or Camindu-only seam.

## Self-Review

- Spec coverage: all ten rollout steps, package/compatibility strategy, data domains, consent modes, fulfilment, three external handoff levels, admin/policies, security/privacy, mail/events, retention, docs, and both consumers are assigned to tasks.
- Step scan: Rollouts 1–3 contain command-level RED/GREEN and verification steps because they are authorized now; later tasks define exact ownership, interfaces, failure cases, and commit boundaries without transcribing implementation bodies.
- Type consistency: list subscriptions stay separate from `Claim`; confirmation produces one `AccessGrant`; repeatable access may mint fresh one-use `Handoff` records; `Delivery` owns operational idempotency.
- Core seams: the installed Core provides all seams required for Rollouts 1–3. Future tasks must re-check them at task start and stop on a missing seam.
- Proportion: independent consumer work is kept in repository-local tasks; this package plan identifies exact known Leibnizer surfaces but defers Camindu-specific product design until that consumer is in scope.
