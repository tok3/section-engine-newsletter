# Entwicklerschnittstellen

Namespace: `Tok3\SectionEngineAudience`. Laravel entdeckt `SectionEngineAudienceServiceProvider`; das Panel registriert `SectionEngineAudiencePlugin::make()` separat.

## Core-Anbindung

Der Provider registriert `NewsletterLiveTagProvider` und `LeadMagnetLiveTagProvider` über `LiveTagRegistry::register()`. Parsing, sicheres Einsetzen, Editor-Platzhalter und Verhalten bei fehlendem Paket gehören zum Core. Die Implementierungen erhalten `LiveTag` und `LiveTokenRenderContext` mit Locale, Editorflag, optionaler Seite und URL. `insertOptions()` liefert aktive Listen beziehungsweise Angebote.

Die Admin-Oberfläche nutzt `LiveTagUsageFinder::usagesFor('newsletter', $key)` und `SectionEngineAccess::allows()`. Herkunftsseiten werden lazy über `config('section-engine.models.page')` einschließlich Soft Deletes aufgelöst; die historischen IDs werden nicht verändert. Es gibt keinen Seitenlöschungs-Observer.

## Domain-Events

Unter `Tok3\SectionEngineAudience\Events`:

- `SubscriptionRequested`: neues oder erneut angemeldetes Abonnement; öffentliche Property `subscription`.
- `SubscriptionConfirmed`: tatsächlicher Übergang Pending → Confirmed; `subscription`.
- `SubscriptionUnsubscribed`: tatsächlicher Übergang → Unsubscribed; `subscription`.
- `ContactDeleted`: endgültig gelöschter Teilnehmer; `contact` enthält den gerade gelöschten Modelzustand.

Events werden nach erfolgreichem Transaktions-Commit ausgelöst. Wiederholtes Bestätigen/Abmelden erzeugt keinen weiteren Zustandswechsel. Eine zulässige Pending-Mailwiederholung ist kein neuer Statuswechsel. Listener dürfen personenbezogene Daten nicht unbedacht dauerhaft kopieren; der Löschumfang des Pakets umfasst keine fremden Listener-Daten.

Ein Abmeldungsabgleich löst für jeden tatsächlichen Statuswechsel ebenfalls `SubscriptionUnsubscribed` aus. Der unterscheidbare, append-only Nachweis trägt den Typ `unsubscribed_via_sync` und dokumentiert Admin, Request-Nachweis, Modus, Quellenotiz und Eingabe-Hash. Vorschau und Wiederholungen ohne Statuswechsel erzeugen kein Ereignis.

Angebotszustellungen lösen `ClaimFulfilled`, `DeliverySucceeded` oder `DeliveryFailed` erst nach erfolgreichem Transaktions-Commit aus. Claims und Deliveries besitzen zusätzlich append-only Ereignisse. Wiederholte Bestätigungen, Zugriffsklicks und Jobversuche erzeugen keine zweite Erfüllung oder zweite erfolgreiche Zustellung.

## Angebotsauslieferung

`DeliveryDriver::response(AccessGrant $grant): Response` ist der einheitliche Vertrag der drei Pakettreiber. `DeliveryRegistry` ordnet `DeliveryType::PrivateFile`, `InternalRedirect` und `ExternalRedirect` den eingebauten Treibern zu. Version 1 bietet bewusst keine konfigurierbare Treiberregistrierung; neue Typen erfordern eine Paketänderung mit Schema-, Backend- und Sicherheitsprüfung.

`FulfilClaim` erzeugt unter Sperre genau einen `AccessGrant` und genau eine `Delivery`. `DispatchDelivery` least eine Auslieferung transaktional, ignoriert bereits erfolgreiche beziehungsweise noch laufende Versuche und speichert nur eine knappe Fehlerklasse. Der Access-Controller prüft den Token-Hash und Ablauf bei jedem Zugriff und delegiert erst dann an den Treiber. Private Dateien werden gestreamt, interne Ziele auf denselben Anwendungshost begrenzt und externe Ziele ausschließlich aus gespeicherter HTTPS-Konfiguration gebaut.

## Listen-Schnittstellen

`ListMembershipReader::confirmed(NewsletterList $list, ?CarbonImmutable $confirmedBefore = null)` liefert bestätigte Mitgliedschaften in begrenzten Datenbank-Chunks als unveränderliche `ListMembership`-DTOs, niemals als Eloquent-Modelle. Der optionale Stichtag ist einschließlich und wird vor dem Datenbankvergleich auf UTC normalisiert. Die DTO-Felder umfassen Adresse, Status und Zeitpunkte, Herkunft, Sprache, öffentliche Kontakt- und Abonnementreferenz, Ereignisreferenzen sowie einen signierten Abmeldelink. `UnsubscribeUrlGenerator::for()` erzeugt denselben menschenlesbaren, signierten Bestätigungsweg für spätere Versandpakete.

`ListExport::stream()` erzeugt den geschützten, UTF-8-kodierten CSV-Export pro Liste über eine direkte HTTP-Stream-Route; der Download läuft nicht durch Livewires gepufferten Action-Transport. Ohne Scope-Argument exportiert er ausschließlich bestätigte Empfänger (`ListExportScope::Confirmed`). `ListExportScope::Complete` ist die ausdrücklich bestätigte administrative Prüfvariante mit allen Status und einem unterscheidbaren Dateinamen. Die technische Escape-Spalte macht Excel-geschützte Adressen beim erneuten Einlesen verlustfrei rückführbar. Referenzen wie `subscription:123` und `event:456` sind stabile Domain-Referenzen für den Abgleich mit dem Audience-Nachweis, keine öffentliche Zugriffsberechtigung.

Die Bestätigung eines Abmeldungsabgleichs ist kryptografisch an Liste, unveränderte Eingabe und die in der Vorschau ermittelte Zielmenge gebunden. Werden vor der Ausführung weitere Abonnements abmeldeberechtigt, ist eine neue Vorschau erforderlich. Eine vollständig ausgeführte Vorschau darf dagegen gefahrlos erneut gesendet werden und erzeugt keine zusätzlichen Ereignisse.

## Externe Einbettungen

`ExternalEmbed` gehört genau einer `NewsletterList`. `allowed_origins` enthält normalisierte exakte Ursprünge; `ExternalOrigin` akzeptiert HTTPS sowie HTTP nur für lokale Entwicklungsadressen. `FormContext::createExternal()` bindet zusätzlich den Einbettungsschlüssel an den verschlüsselten Listen- und Einwilligungskontext. `ExternalEmbedSnippet` erzeugt den vollständigen Web-Component-Code für das Backend.

Die öffentlichen Routen heißen `external.script`, `external.show`, `external.form`, `external.preflight` und `external.subscribe`. Nur der Cross-Origin-POST ist CSRF-ausgenommen. Er bleibt stateless und wird stattdessen durch exakten `Origin`, CORS ohne Credentials, die serverseitige Embed-Listen-Zuordnung, den verschlüsselten Kontext, Mindestfüllzeit, Honeypot und die bestehenden Rate Limits geschützt. Ein ungültiger oder deaktivierter Datensatz erhält keine nutzbare CORS-Antwort. Bereits erzeugte Double-Opt-in-Links verwenden weiterhin die normale Bestätigungsroute.

`resources/js/external-embed.js` wird unverändert über `external.script` ausgeliefert und registriert `<audience-newsletter>`. Es verwendet ein offenes Shadow DOM, lässt den Light-DOM-Link als Fehler-/No-JS-Fallback stehen und erfasst aus `window.location` nur Origin und Pfad. Es gibt keinen Consumer-Build. Die Datei muss deshalb im Composer-Archiv bleiben.

## Konfiguration

Alle Schlüssel stehen unter `audience`:

| Schlüssel | Standard | Bedeutung |
| --- | --- | --- |
| `route_prefix` | `audience` | Präfix der öffentlichen Routen |
| `default_locale` | `null` | `null` übernimmt `section-engine.locales.default`; ein expliziter Wert überschreibt den Fallback der Listentexte |
| `mailer`, `queue` | `null` | Standard-Mailer, Versand nach HTTP-Antwort; Queue als Verbindungsname |
| `from.address`, `from.name` | `null` | Fallback auf `mail.from` |
| `branding.disk`, `branding.directory` | `public`, `audience/list-branding` | Öffentlicher Speicherort für optionale Listenlogos |
| `confirmation_ttl_hours` | 48 | Bestätigungslink-Laufzeit |
| `context_ttl_hours` | 168 | Formularkontext-Laufzeit |
| `resend_cooldown_minutes` | 10 | Pending-Wiederholungssperre |
| `claim_resend_cooldown_minutes` | 10 | Wiederholungssperre offener Angebotsanfragen |
| `access_lifetime_days` | 7 | Standardlaufzeit neuer Angebotszugriffe |
| `delivery_lease_minutes` | 10 | Lease für idempotente Auslieferungsversuche |
| `delivery_queue_warning_minutes` | 5 | Dashboard-Warnschwelle für hängen gebliebene Zustellungen |
| `offer_page_prefix` | `angebot` | Präfix automatischer Angebotsseiten |
| `source_parameter` | `quelle` | Name des erlaubnisgeprüften Herkunftsparameters |
| `source_pattern` | `null` | Optionales zusätzliches Muster für freigegebene Quellenwerte |
| `private_disk` | `null` | Explizit konfigurierte, nicht öffentliche Disk für Dateiangebote |
| `retain_suppression_hashes` | `false` | Behält bei Erasure optional einen Einweg-Sperrhash |
| `min_fill_seconds` | 3 | Mindestfüllzeit |
| `require_checkbox` | `true` | Pflicht-Checkbox |
| `validate_dns` | `false` | Optionaler DNS-Check zusätzlich zu RFC-E-Mail-Validierung |
| `allow_personal_data_in_urls` | `false` | Erlaubt zusammen mit Gate und Pflichtbestätigung E-Mail-Mapping in externen Ziel-URLs |
| `rate_limits.per_ip` | 10 | Requests pro Minute/IP |
| `rate_limits.per_email` | 3 | Requests pro Stunde/normalisierter E-Mail und Liste |
| `prune.pending_days` | 30 | Löschfrist unbestätigter Abonnements |
| `prune.pending_claim_days` | 30 | Löschfrist nie bestätigter Angebotsanfragen |
| `prune.expired_access_days` | 30 | Löschfrist abgelaufener Zugriffe samt Claim-Nachweis |
| `prune.expired_test_run_days` | 7 | Löschfrist abgelaufener isolierter Angebotstestläufe |
| `prune.unsubscribed_proof_years` | 3 | IP-/User-Agent-Anonymisierung nach Abmeldung |
| `views.variants` | default/compact | Erlaubte Blade-Views |

Der verschlüsselte Kontext schützt Liste, Tag, Seiten-ID, URL, Locale, zufällige Formular-ID und Renderzeit. Zusätzlich enthält er den dargestellten `consent_snapshot` und einen Render-`instance`-Index für Rückmeldungen bei mehrfacher Einbindung. Kryptografische Unveränderbarkeit ersetzt weder CSRF noch eine korrekte Proxy-/IP-Konfiguration. Die Anwendung muss vertrauenswürdige Proxies passend konfigurieren, damit die vollständige Besucher-IP korrekt gespeichert wird.

## Routen und Antworten

Namen beginnen mit `section-engine-audience.`: `subscribe`, `confirm.show`, `confirm`, `unsubscribe.show`, `unsubscribe`, `unsubscribe.one-click`, `claim.request`, `claim.confirm.show`, `claim.confirm`, `access`, `list-export` und der geschützte Nachweis `proof`. Externe Formulare verwenden die oben genannten `external.*`-Routen. Isolierte Testläufe verwenden `test-run.confirm.show`, `test-run.confirm`, `test-run.access` und `test-run.download`. Automatische Seiten verwenden `section-engine-audience.offer-page.listed` beziehungsweise `.unlisted`. Die öffentlichen Formularrouten benutzen `web`; Abmeldungen verlangen eine Laravel-Signatur ohne Laufzeit. GET bestätigt/meldet niemals ab. RFC 8058 erwartet einen signierten POST mit `List-Unsubscribe=One-Click` und benötigt keinen CSRF-Token.

Mit `Accept: application/json`: Erfolg `{status:"success",title:"…",message:"…",email:"…",change:"…"}` (`title` seit 1.3.0, `email` und `change` seit 1.4.0; `Cache-Control: no-store, private`), Validierungsfehler HTTP 422. Alle gültigen Anmeldestatus und Rate-Limit-Fälle haben dieselbe Erfolgsantwort. Der Erfolg ersetzt nur die abgesendete Formularinstanz durch einen fokussierten Statushinweis. Ohne JS geschieht das nach dem Redirect zur Herkunfts-URL mit Formularanker und instanzgebundener Session-Rückmeldung. Ein belegter Honeypot oder zu schneller/ungültiger Kontext wird abgelehnt, ohne Teilnehmer anzulegen.

## Modell- und View-Erweiterung

Listen sind soft-deletable; Teilnehmer werden endgültig gelöscht. `SubscriptionStatus::label()` und `color()` definieren Statusdarstellung zentral. `SubscriptionEventType` enthält die Ereignistypen. Ereignisse lassen sich über Models nicht nachträglich ändern oder löschen; Retention und FK-Kaskaden sind bewusste Ausnahmen.

Views und Übersetzungen sind veröffentlichbar. Eigene Varianten über die View-Map registrieren. Die JavaScript-Erweiterung ist inline, wird pro Request einmal eingebunden und verwendet ausschließlich Browser-APIs. Verbraucher benötigen keinen Asset-Build.

Phase 2 ist nur ein Ausblick: Kampagnen, Versandjobs, Mail-Header für One-Click-Abmeldung, Zustellprotokolle und externe Integrationen sind nicht Bestandteil von v1.
