# Audience External Embeds Design

**Status:** Approved for implementation on 2026-12-07 by direct instruction.

## Intent

Audience installations may collect newsletter consent from other websites without an iframe or a dependency on Camindu. Each installation remains its own data controller and technical hub: its database, mail transport, lists, proof, confirmation pages, and unsubscribe flow stay local to that consuming application.

The first version embeds pure newsletter signup only. Offer/PDF embeds may reuse the same seam later but are not part of this increment.

## Public integration

An external site includes one package-served script and one custom element:

```html
<audience-newsletter embed="partner-footer">
    <a href="https://audience-host.example/audience/embed/partner-footer">Newsletter abonnieren</a>
</audience-newsletter>
<script defer src="https://audience-host.example/audience/embed.js"></script>
```

The custom element renders the form into an open Shadow DOM so host-page CSS cannot break labels, fields, messages, or buttons. The light-DOM link remains the no-JavaScript/network-error fallback. Consumers need no npm build.

## Ownership and configuration

An `ExternalEmbed` belongs to exactly one `NewsletterList` and stores:

- an editor-facing name and stable public key;
- one or more exact allowed origins;
- locale, optional return URL, and active state;
- timestamps and soft deletion for operational history.

The public key selects the embed, but never acts as a secret. The server maps it to the list; visitors cannot select a different list or consent text. Multiple embeds may point to one list while preserving their own source key and website URL in consent proof.

Per-list branding stores an optional brand name, uploaded logo, and accent color. It appears in the external form, hosted fallback, subscription confirmation mail, DOI confirmation page, and result pages. Empty values fall back to the installation-wide Audience mail branding. Logos use the configured public branding disk and require the normal Laravel storage link where applicable.

## Signup and DOI flow

1. The component requests a fresh rendered form from its Audience installation and passes only the host page origin and pathname.
2. Audience validates the browser `Origin` against the embed allow-list and returns CORS only for that exact origin.
3. The component submits `FormData` to the embed-specific endpoint. The encrypted form context binds list, embed, locale, source page, consent snapshot, and render time.
4. Existing rate limits, honeypot, fill-time check, anti-enumeration response, queue configuration, proof events, and DOI mail delivery remain authoritative.
5. The mail link confirms on the Audience installation. The page uses the list branding and may return to the original source page only while its origin remains allowed; otherwise it offers the configured embed return URL or installation home page.

Confirmation and result pages remain `noindex,nofollow`, `no-store, private`, with `Referrer-Policy: no-referrer`. Email addresses never appear in URLs.

## Security boundaries

- Allowed origins are normalized exact `scheme://host[:port]` values. HTTPS is required except `localhost` and loopback addresses for local development.
- CORS echoes only a matched origin and sends `Vary: Origin`; wildcard origins and credentialed requests are forbidden.
- The component omits query strings and fragments from captured source URLs.
- Cross-origin POST is stateless and CSRF-exempt, but accepts only an encrypted, embed-bound context and an allowed `Origin`.
- Unknown, inactive, deleted, wrong-origin, wrong-list, stale, or tampered embeds fail without creating contacts or proof.
- Source origin, source page, embed key, consent snapshot, IP, and user agent are retained in the existing immutable proof trail.
- No iframe, cookie detection, tracking library, external SaaS dependency, or Camindu-specific runtime content is introduced.

## Backend UX

The Audience panel gains **External embeds**. Editors can create an embed, choose an active list, add allowed origins, set locale and return URL, enable/disable it, and copy the complete HTML snippet. The list detail links directly to creating an embed for that list.

List editing gains a compact branding section with brand name, logo upload, accent color, and a preview/help explanation. Table actions follow the existing compact Audience table rules.

## Documentation and operations

Installation documentation explains public-disk setup, `APP_URL`, mail/queue requirements, CSP `script-src`/`connect-src` implications, allowed origins, fallback behavior, and the central DOI flow. The feature is generic and distributable with the Composer archive.

## Non-goals

- Embedding offers or protected downloads in this increment.
- A shared Tok3/Camindu SaaS or cross-installation contact database.
- Arbitrary HTML/form storage, Mailchimp synchronization, campaign sending, tenant billing, custom domains, or visitor-controlled return URLs.
