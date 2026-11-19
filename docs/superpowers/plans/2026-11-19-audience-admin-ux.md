# Audience Admin UX Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Deliver gap-free Audience admin forms, a readable and printable contact proof, and remove the legacy manual confirmation request.

**Architecture:** Filament forms use a keyed responsive `Grid` containing two keyed `Group` stacks. A consumer-neutral `ContactProofPresenter` prepares one structured proof representation for the Filament contact view and protected print view. The legacy list-page action and unused `ManageContacts::add()` entry point are deleted.

**Tech Stack:** PHP 8.3, Laravel 13, Filament 5, Livewire, Blade, PHPUnit/Pest-style Laravel assertions.

**Spec:** `docs/superpowers/specs/2026-11-19-audience-admin-ux-design.md`

## Global Constraints

- Work only in `/Users/tobias/Sites/section-engine-newsletter`; Camindu is used only for final consumer verification and screenshots.
- No worktrees, push, tag, merge to main, or Editorial changes.
- Stop with `BLOCKED_BY_CORE_SEAM: <description>` if Section Engine Core lacks a required seam.
- Test-first for observable behavior and one focused commit per task.

## Review Focus

- Mobile form grids remain one column while large screens have two independent stacks.
- Dynamic offer sections remain visible and validated after nesting them in groups.
- Contact proof escapes user-controlled text and never exposes secret hashes or raw model JSON.
- Timeline ordering remains deterministic when list and offer events share timestamps.
- Printable proof remains backend-authorized and includes historic consent/source evidence.

---

### Task 1: Responsive, gap-free Audience form stacks

**Files:**
- Modify: `src/Filament/Resources/NewsletterListResource.php`
- Modify: `src/Filament/Resources/OfferResource.php`
- Modify: `src/Filament/Resources/Lists/Pages/ReconcileUnsubscribes.php`
- Test: `tests/Feature/ListsAdminTest.php`
- Test: `tests/Feature/OffersAdminTest.php`
- Test: `tests/Feature/UnsubscribeSyncPreviewTest.php`

**Interfaces:**
- Produces keyed Filament grids `list-form-layout`, `offer-form-layout` and `sync-form-layout`, each with one default and two large-screen columns plus independent left/right groups.

- [ ] Add layout assertions for grid breakpoints, keyed groups and visible priority sections; run targeted tests and observe failures.
- [ ] Nest existing sections/fields without changing validation or persistence. Keep offer basics and delivery left; consent, expanded publishing and post-confirmation right; place lower-priority sections beneath their owning column.
- [ ] Group sync inputs into source/criteria and confirmation stacks without changing preview execution.
- [ ] Run the three targeted admin test files and commit `fix: remove gaps from audience admin forms`.

### Task 2: Structured contact detail and printable proof

**Files:**
- Create: `src/Support/ContactProofPresenter.php`
- Modify: `src/Filament/Resources/ContactResource.php`
- Modify: `src/Filament/Resources/Contacts/Pages/ViewContact.php`
- Modify: `src/Http/Controllers/ProofController.php`
- Replace: `resources/views/admin/proof-content.blade.php`
- Modify: `resources/views/admin/proof-entry.blade.php`
- Modify: `resources/views/admin/proof.blade.php`
- Modify: `resources/lang/{de,en,es}/admin.php`
- Test: `tests/Feature/ContactsAdminTest.php`

**Interfaces:**
- `ContactProofPresenter::present(Contact $contact): array` returns contact facts, subscriptions, claims and one timestamp-ordered timeline with localized human labels and safe scalar proof details.
- The existing protected `section-engine-audience.proof` route remains the print/export target.

- [ ] Add failing presenter/view tests for contact facts, historic consent, source page/URL/tag, list and offer status, readable event labels, deterministic order, escaping, absence of JSON field names, and the export button/authorization.
- [ ] Implement the presenter and semantic Filament/print views. Include IP, user agent and relevant sync/admin notes without exposing token hashes.
- [ ] Add `Nachweis exportieren` as a ViewContact header action opening the protected print view.
- [ ] Run `ContactsAdminTest` and commit `feat: present readable contact consent proof`.

### Task 3: Remove backend confirmation requests

**Files:**
- Modify: `src/Filament/Resources/Contacts/Pages/ListContacts.php`
- Modify: `src/Services/ManageContacts.php`
- Modify: `resources/lang/{de,en,es}/admin.php`
- Modify: `docs/admin.md`
- Test: `tests/Feature/ContactsAdminTest.php`

**Interfaces:**
- Contacts retain CSV export, filters, unsubscribe, proof and erasure; no backend entry point creates or requests a subscription.

- [ ] Replace legacy manual-add tests with a failing assertion that the `add` header action does not exist.
- [ ] Remove the action, `ManageContacts::add()`, dead imports, translation keys and operator documentation.
- [ ] Run `ContactsAdminTest` and commit `refactor: remove manual contact invitations`.

### Task 4: Verification and Camindu screenshots

**Files:**
- No intended source changes.

- [ ] Run package PHPUnit, JavaScript tests, Pint, PHPStan, Composer validation and `git diff --check`.
- [ ] Run Camindu integration tests without changing Editorial or Camindu content.
- [ ] Capture large-screen and mobile screenshots of list/offer forms plus the structured contact view from Camindu.
- [ ] Confirm both repositories are clean and report commits, checks, screenshots and any remaining issue.
