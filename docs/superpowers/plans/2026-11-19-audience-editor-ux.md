# Audience Editor UX Revision 2.1 Implementation Plan

> **Execution:** Implement task by task in the main repository with a focused commit after each green test slice.

**Goal:** Replace the technical offer editor with the approved draft-first, three-input workflow, real-template previews, isolated test runs and centrally managed standard texts while preserving all newsletter behaviour.

**Architecture:** Offers gain an explicit `OfferStatus` and are published through dedicated actions. A small `OfferTextResolver` combines translated package defaults, singleton editor settings and per-offer overrides for every public page and mail. Backend previews render the same Blade and mail templates against a non-persisted copy of current form state. Test runs use their own tokenized records and routes, never contacts, subscriptions, claims, deliveries or exports.

**Tech stack:** PHP 8.3, Laravel 11–13, Filament 5, Section Engine Core `ThemePageResponse`, Blade, Livewire, PHPUnit.

**Binding sources:**

- `docs/superpowers/specs/2026-11-18-section-engine-audience-design.md`, section “Editor UX (Revision 2.1)”
- `docs/superpowers/specs/2026-11-19-audience-editor-ux-prototype.md`

## Global constraints

- Work only in `/Users/tobias/Sites/section-engine-newsletter`; no worktrees.
- No push, tag, merge to main or Editorial changes.
- Stop with `BLOCKED_BY_CORE_SEAM: <description>` if Core lacks a required public seam.
- Every observable production change begins with a failing focused test.
- `{{ newsletter:… }}` and pure-list signup remain unchanged.
- External targets remain editor-owned HTTPS URLs. Personal-data mappings retain the config-flag, gate, acknowledgement, audit and logging safeguards.

## Task 1: Draft/published lifecycle, minimal creation and offer list

**Production:**

- Add `OfferStatus` (`draft`, `published`) and an additive migration that maps existing `active` values, then removes the obsolete column.
- Replace all request, automatic-page and Live Tag availability checks with published status. Access grants do not consult current offer status.
- Add an offer-draft builder that generates a unique slug and derives delivery type/configuration, consent mode and seven-day lifetime from title, file/link and optional list.
- Replace the create form with one card containing exactly title, resource choice plus upload/URL, and list/no-list choice. Submit label: “Als Entwurf speichern”.
- Add the approved empty state and reduce the list to title, list, status, request/confirmed counts and “Öffnen”.
- Duplicated episodes always start as drafts.

**Tests:** lifecycle migration/model scopes, draft 404 and request rejection, existing access after unpublishing, derivation for private/internal/external targets, exact create fields/defaults, empty state, table columns/counts, newsletter regression.

**Commit:** `feat: add draft-first offer creation`

## Task 2: Standard texts and shared text resolution

**Production:**

- Add singleton audience settings storage for localized offer defaults and optional mail brand/logo values.
- Add `OfferTextResolver`: package translation defaults → saved standard texts → non-empty offer overrides; expand `{Titel}` with the current offer title.
- Route offer forms, confirmations, delivery mails, result/download pages and metadata through the resolver.
- Add the Filament page “Standardtexte” with German/English tabs, offer-page/email/download fields, logo/brand fields and a live real-template offer preview.
- Register navigation as Angebote · Listen · Kontakte · Standardtexte. Keep delivery diagnostics reachable without adding it to that primary sequence.
- Rewrite German/English package defaults to the approved neutral wording.

**Tests:** persistence and fallback order, placeholders, neutral translations, all public/mail consumers use resolver, navigation/page authorization, logo fallback and preview rendering.

**Commit:** `feat: add editable audience standard texts`

## Task 3: Offer detail, publishing controls and real-template previews

**Production:**

- Replace the edit form with the approved wide preview/main column and narrow action column, mobile stacked.
- Render offer-page and thank-you previews through `ThemePageResponse`, and both mail previews through the actual mail Blade components. Use current live form state without sending mail.
- Show a struck-through, non-copyable draft share URL; published URLs are copyable.
- Add publish and return-to-draft actions, status badge and existing “Neue Folge” action in the approved order.
- Put optional per-offer localized fields in collapsed “Texte anpassen”; put consent, lifetime, source whitelist, search exclusion, key/embed tag and protected external mappings in collapsed “Erweitert”.
- Keep the disabled-personal-data-mapping warning visible.

**Tests:** component order/layout, draft/published link behaviour, actions, preview output/current overrides/no mail side effect, advanced safeguards, duplicate draft semantics.

**Commit:** `feat: build guided offer detail editor`

## Task 4: Isolated “test run to me” flow

**Production:**

- Add a short-lived `OfferTestRun` record with hash-only verifier/access tokens and no relationships to contacts, subscriptions, claims or deliveries.
- Start only for the authenticated backend user’s valid email address. Send a clearly marked test confirmation mail using the real confirmation template.
- Confirmation uses GET for display and POST for state change; after confirmation send the real delivery template with a test access link.
- Test access exercises private download, internal destination or synthetic external redirect without real visitor data or personal-data URL values.
- Respect configured mailer/queue and show the approved non-statistical status copy in the editor.

**Tests:** recipient selection, mail/template/queue behaviour, hash-only and expiry checks, GET safety, confirmation/delivery, private-file bytes, synthetic redirects, and absence of contact/subscription/claim/delivery/export records.

**Commit:** `feat: add isolated offer test runs`

## Task 5: Public-page and operational regressions

**Production:**

- Retain and, only where resolver integration requires it, adjust the existing centered theme pages, mailbox success replacement, download thank-you/automatic start, repeatable access and already-confirmed return links.
- Retain the existing queue-worker installation guidance, cooldown troubleshooting and stale-queued-delivery dashboard warning.
- Update operator/installation documentation for the new editor, statuses, Standardtexte, test runs and publication behaviour.

**Tests:** all public page content/headers/links in both locales, noindex/no-store, no-JavaScript download start, expired/re-request behaviour, queue warning and pure newsletter regression.

**Commit:** `docs: document guided audience offer workflow` (plus a focused production commit first if a regression fix is actually required)

## Task 6: Complete verification and Camindu screenshots

- Run full PHPUnit, JavaScript tests, Pint check, PHPStan, Composer validation and `git diff --check`.
- Update Camindu’s path dependency only if needed to load the committed package; do not modify Editorial.
- Run Camindu package integration/smoke checks without sending unrequested mail.
- Capture: empty offer list, new offer, draft detail, published detail, Standardtexte, public offer/result/download pages in light and dark themes.
- Confirm package and Camindu branches/statuses and report commits, checks, screenshots and any remaining issue. Stop before Rollout 8.

**Commit:** no package production commit unless verification exposes a test-first defect.
