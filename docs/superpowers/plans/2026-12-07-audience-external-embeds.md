# Audience External Embeds Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add generic Shadow-DOM newsletter embeds with per-list branding and centrally hosted Double-Opt-in to every Audience installation.

**Architecture:** A new `ExternalEmbed` record binds a stable public key and exact allowed origins to one list. Package-served JavaScript renders the existing accessible form inside Shadow DOM, while embed-specific stateless endpoints validate CORS, encrypted context, source URL, and list ownership before reusing the existing subscription service. Per-list branding overrides installation defaults for external signup and list DOI.

**Tech Stack:** PHP 8.3, Laravel 11–13, Filament 5, Blade, vanilla Web Components/Shadow DOM, PHPUnit 11–12, Node test runner with JSDOM.

**Spec:** `docs/superpowers/specs/2026-12-07-audience-external-embeds-design.md`

## Global Constraints

- The package remains consumer-neutral and has no Camindu, Leibnizer, Editorial, SaaS, iframe, cookie-detection, or consumer-build dependency.
- Existing `{{ newsletter:… }}` behavior, proof, DOI, queue, mail, unsubscribe, export, and offers remain compatible.
- External form submission never puts email addresses or untrusted return URLs in URLs.
- Exact allow-listed origins, encrypted embed-bound contexts, rate limits, honeypot, and anti-enumeration are mandatory.
- Public pages remain accessible without JavaScript and retain noindex/no-store headers.
- Every production behavior begins with a failing test and each task ends in its own commit.

## Review Focus

- A valid public key from a disallowed or missing origin must receive no usable CORS response and create nothing.
- A context issued for one embed/list must fail on every other embed route even if the origin is allowed for both.
- Source URLs with another origin, credentials, query strings, fragments, control characters, or excessive length must not enter proof or redirects.
- An embed disabled after form rendering must reject submission while already-sent DOI links remain confirmable.
- Per-list logo/accent inputs must not create script/style injection, leak private storage, or remove the installation-wide fallback.

---

### Task 1: Persistence and list branding

**Files:**
- Create: `database/migrations/create_section_engine_audience_external_embeds_table.php.stub`
- Create: `src/Models/ExternalEmbed.php`
- Create: `database/factories/ExternalEmbedFactory.php`
- Create: `src/Support/ListBranding.php`
- Modify: `src/Models/{NewsletterList,Subscription}.php`, `src/Support/{FormContext,MailBranding,SafeSourceUrl}.php`, `src/Mail/ConfirmSubscriptionMail.php`, package provider, test migrations/factories
- Test: `tests/Feature/ExternalEmbedModelTest.php`, `tests/Feature/MailBrandingTest.php`

**Interfaces:**
- Produces: `ExternalEmbed::allowsOrigin(?string $origin): bool`, `ExternalEmbed::allowsPageUrl(?string $url): bool`, `ListBranding::forList(NewsletterList $list, string $locale): array`, `FormContext::createExternal(...)`.

- [ ] Write model/migration/branding tests and verify RED.
- [ ] Add schema, casts, relations, origin normalization, external context, and list-over-global branding.
- [ ] Run focused model and mail tests; expect PASS.
- [ ] Commit `feat: add external audience embed domain`.

### Task 2: Hosted form, CORS endpoints, and DOI return flow

**Files:**
- Create: `src/Http/Middleware/ExternalEmbedCors.php`
- Create: `src/Http/Requests/ExternalSubscribeRequest.php`
- Create: `src/Http/Controllers/ExternalEmbedController.php`
- Create: `resources/views/external/hosted.blade.php`, `resources/views/form/branding.blade.php`
- Modify: `routes/web.php`, form/page views, `ConfirmController`, `SubscribeController` or shared response seams
- Test: `tests/Feature/ExternalEmbedHttpTest.php`, confirmation/page tests

**Interfaces:**
- Produces: hosted fallback, HTML fragment, stateless subscribe and preflight routes; exact-origin CORS headers; branded DOI pages; safe external return.

- [ ] Write failing HTTP tests for allowed/disallowed origins, tampered contexts, proof, headers, hosted fallback, disabled embeds, and DOI return.
- [ ] Implement the minimum routes, middleware, requests, controllers, views, and confirmation integration.
- [ ] Run focused signup/confirmation/page tests; expect PASS.
- [ ] Commit `feat: add external audience signup flow`.

### Task 3: Package-served Shadow-DOM component

**Files:**
- Create: `resources/js/external-embed.js`
- Create: `src/Http/Controllers/ExternalEmbedScriptController.php`
- Create: `tests/js/external-embed.test.mjs`
- Modify: routes and archive assertions

**Interfaces:**
- Produces: `<audience-newsletter embed="…">`, script URL route, light-DOM fallback preservation, accessible form/error/success behavior.

- [ ] Write JSDOM tests for Shadow DOM rendering, source URL stripping, isolated submission, validation, success, failure fallback, and duplicate script loading; verify RED.
- [ ] Implement the unbuilt vanilla component and package-served script response.
- [ ] Run JavaScript and focused route/archive tests; expect PASS.
- [ ] Commit `feat: add shadow dom audience component`.

### Task 4: Filament administration and copyable integration instructions

**Files:**
- Create: `src/Filament/Resources/ExternalEmbedResource.php`
- Create: `src/Filament/Resources/ExternalEmbeds/Pages/{ListExternalEmbeds,CreateExternalEmbed,EditExternalEmbed}.php`
- Create: `src/Support/ExternalEmbedSnippet.php`
- Modify: plugin registration, list form/detail actions, translations
- Test: `tests/Feature/ExternalEmbedsAdminTest.php`, `tests/Feature/ListsAdminTest.php`, translation tests

**Interfaces:**
- Produces: external-embed CRUD, origin/list/return validation, copyable snippet, per-list branding controls, list-detail create shortcut, compact table.

- [ ] Write failing Filament tests for fields, preselection, validation, row/action layout, branding upload configuration, and exact snippet.
- [ ] Implement resource, pages, snippet service, list branding section/action, and de/en/es copy.
- [ ] Run focused admin and translation tests; expect PASS.
- [ ] Commit `feat: manage external audience embeds`.

### Task 5: Documentation and full verification

**Files:**
- Modify: `README.md`, `docs/{installation,admin,embedding,privacy,developer}.md`, architecture tests, main rollout plan

- [ ] Add failing documentation/archive assertions for external embeds, allowed origins, CSP, hosted DOI, public branding disk, queue, and no consumer build.
- [ ] Document installation, editor workflow, HTML snippet, fallback, privacy/proof, and operational requirements.
- [ ] Run `composer validate --strict`, `composer test`, `npm test`, `composer format:check`, `composer analyse`, and archive inspection.
- [ ] Update plan status with date, commits, test evidence, and remaining deployment work.
- [ ] Commit `docs: document external audience embeds`.
