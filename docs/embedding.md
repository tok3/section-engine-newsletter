# Newsletter einbetten

## Liste vorbereiten

Eine Liste muss in Filament existieren, aktiv sein und einen Einwilligungstext mindestens in der unter `section-engine.locales.default` konfigurierten Standardsprache besitzen. Der Editor zeigt nur die Sprachen aus `section-engine.locales.available` und befüllt neue Listen mit editierbaren Standardtexten. Der Schlüssel ist eine eindeutige Zeichenfolge aus Kleinbuchstaben, Ziffern, Bindestrich und Unterstrich. Den Schlüssel nach bestehenden Einbindungen möglichst nicht ändern, da diese den Schlüssel speichern.

In eine HTML-Section, den HTML-Quelltext einer Smart Section oder ein HTML-Live-Token-Snippet einfügen:

```text
{{ newsletter:news }}
{{ newsletter:news tag=guide }}
{{ newsletter:news tag=guide variant=compact }}
```

Das erste Argument bezeichnet den Listenschlüssel. `tag` ist eine optionale freie Herkunftsmarkierung. Tags werden kleingeschrieben und müssen danach vollständig auf `[a-z0-9_-]{1,64}` passen. Ungültige Tags werden verworfen; das Formular und die Anmeldung bleiben möglich.

`variant` ist `default` oder `compact`. Unbekannte Varianten fallen auf `default` zurück. Beide mitgelieferten Varianten verwenden die gemeinsamen zugänglichen Felder und unterschiedliche CSS-Klassen. Das kompakte Layout kann über diese Klasse gezielt gestaltet werden.

## Auf einer anderen Website einbetten

Für eine fremde Website zuerst in Filament unter **Externe Einbettungen** Liste, Sprache, **Erlaubte Ursprünge** und optional eine Rückkehrseite speichern. Der Editor erzeugt anschließend den kompletten Code, zum Beispiel:

```html
<audience-newsletter embed="partner-footer">
    <a href="https://audience-host.example/audience/embed/partner-footer">Newsletter abonnieren</a>
</audience-newsletter>
<script defer src="https://audience-host.example/audience/embed.js"></script>
```

Das Script ist Teil des Composer-Pakets und wird von der Audience-Installation ausgeliefert; die Zielwebsite braucht keinen npm- oder Asset-Build. Die Web Component lädt das zugängliche Formular in ein offenes **Shadow DOM**, damit fremde Styles Felder, Labels, Fehlermeldungen und Buttons nicht versehentlich zerstören. Der Link im Element bleibt als funktionierende Fallback-Seite sichtbar, wenn JavaScript deaktiviert ist, das Script nicht lädt oder die Verbindung zur Audience-Installation scheitert. Es ist kein iFrame nötig.

Der Browser übermittelt beim Laden ausschließlich Origin und Pfad der Quellseite, niemals Query oder Fragment. Formabruf und Absenden senden keine Cookies. Audience gibt CORS nur für einen exakt hinterlegten Ursprung frei und bindet Einbettung, Liste, Sprache, Herkunft und Einwilligungssnapshot verschlüsselt an das Formular. Besucher können weder Liste noch Rückkehrziel wählen. Honeypot, Mindestfüllzeit, Rate Limits, neutrale Antworten und Double Opt-in entsprechen der internen Listenanmeldung.

Der Bestätigungslink führt bewusst zur Audience-Installation. Dort zeigen Mail, Bestätigungsseite und Ergebnis das optionale Branding der Liste. Nach dem bestätigenden POST geht es nur zur ursprünglichen Quellseite zurück, solange ihr Ursprung weiterhin erlaubt ist; andernfalls wird die gespeicherte Rückkehrseite angeboten. Die Zielwebsite muss also keine Double-Opt-in-Seite selbst einbauen.

Bei einer strengen Content Security Policy müssen Script und Formularverbindung zur Audience-Adresse erlaubt sein, beispielsweise:

```text
Content-Security-Policy: script-src 'self' https://audience-host.example; connect-src 'self' https://audience-host.example
```

Die Audience-Adresse muss öffentlich per HTTPS erreichbar sein, `APP_URL` muss auf sie zeigen und Mailer sowie gegebenenfalls Queue-Worker müssen dort laufen. Externe Einbettungen sammeln in dieser Version reine Listenanmeldungen; Angebote und geschützte Downloads bleiben bei Live Tag und automatischer Angebotsseite.

## Angebot einbetten

Ein veröffentlichtes Angebot lässt sich über den Core-Live-Tag einbetten:

```text
{{ leadmagnet:ki-inventur }}
{{ leadmagnet:ki-inventur variant=compact }}
```

Der Schlüssel kommt aus dem Angebotseditor; `variant` ist `default` oder `compact`. Der Core-Picker listet veröffentlichte Angebote und die Nutzungsanzeige im Backend findet gespeicherte `leadmagnet`-Einbettungen. Ein Entwurf bleibt auch über den Live-Tag öffentlich unsichtbar. Consent-Modus, lokalisierte Texte und Zielkonfiguration kommen ausschließlich aus dem gespeicherten Angebot, nicht aus Tag- oder Besucherparametern.

Automatische Angebotsseiten verwenden standardmäßig `/angebot/{liste}/{angebot}` beziehungsweise ohne Liste `/angebot/{angebot}`. Der Prefix ist über `audience.offer_page_prefix` konfigurierbar. `?quelle=wert` wird nur nach der Angebots-Whitelist und dem optionalen globalen Muster übernommen.

Bei **Newsletter als Gegenleistung** ist die Listeneinwilligung Pflicht. **Newsletter optional anbieten** trennt optionale Listeneinwilligung und Angebotsanforderung. **Nur ausliefern, keine Liste** zeigt keine Listencheckbox. Eine bereits für die Angebotsliste bestätigte Adresse erhält ein weiteres Angebot ohne neuen Bestätigungsklick; eine abgemeldete Adresse muss bei `list_required` erneut bestätigen.

## Was Besucher sehen

Ein sichtbares E-Mail-Label, den Einwilligungstext, standardmäßig eine Pflicht-Checkbox und den Anmeldebutton. Nach dem Absenden wird genau diese Formularinstanz durch einen fokussierten Hinweis mit `role="status"` ersetzt: Überschrift (`h2.sea-newsletter__title`, Standard „Fast geschafft“), ein Satz (`p.sea-newsletter__text`) mit der eingegebenen Adresse (`mark.sea-newsletter__email`, escaped, kein Link) und der Link „Andere Adresse eingeben“ (`a[data-sea-newsletter-change]`), der das Formular wieder zeigt. Die Adresse steht nur in der Antwort bzw. der einmaligen Session-Rückmeldung, nie in einer URL; Antworten mit Adresse senden `Cache-Control: no-store, private`. In eigenen Listentexten setzt `:email` die Adresse ein; Texte ohne `:email` bleiben unverändert. Der Hinweis fordert eindeutig zur Bestätigung über die E-Mail auf und bleibt für alle Adresszustände identisch; der Satz lässt sich pro Liste und Sprache bearbeiten, die Überschrift über die Sprachdatei (`success_title`). Themes können umgebende Inhalte mit `:has([data-sea-newsletter-success])` ausblenden, etwa den Werbetext neben dem Formular.

Jede zulässige Anmeldung außerhalb der standardmäßig zehnminütigen Wiederholungssperre erhält eine Bestätigungsmail – auch eine bereits bestätigte Adresse. Deren Status bleibt bestätigt, der ursprüngliche Bestätigungsnachweis unverändert und ein erneuter Klick auf den neuen Link harmlos. Innerhalb des Cooldowns wird keine weitere Mail angefordert; die öffentliche Antwort bleibt in allen Fällen gleich.

Der Mail-Link öffnet eine Seite im vorhandenen Website-Theme mit Bestätigungsbutton. Erst dieser POST bestätigt das Abonnement. Danach kehren Besucher zur ursprünglichen Seite zurück, sofern deren Schema und Host zu `APP_URL` passen. Dort ersetzt eine fokussierte Erfolgsmeldung alle Formulare derselben Liste; Formulare anderer Listen bleiben stehen. Bei fehlender oder fremder Herkunft erscheint stattdessen eine Ergebnisseite im Website-Theme. Der Link gilt standardmäßig 48 Stunden; abgelaufene Links zeigen mit HTTP 410 ein neues Anmeldeformular an. Eine Abmeldung erfolgt ebenfalls über eine signierte Theme-Seite mit POST-Button. Eine erneute Anmeldung benötigt wieder Double Opt-in.

Ohne JavaScript funktioniert das Formular über einen Redirect und ersetzt danach nur die abgesendete Instanz durch den fokussierbaren Hinweis. Mit JavaScript geschieht derselbe Austausch unmittelbar; Validierungs- und Netzwerkfehler bleiben im Formular und erhalten den Fokus. Mehrere Formulare auf einer Seite sind möglich.

Formular, Absendehinweis, Bestätigungsmail sowie Bestätigungs- und Abmeldeseiten verwenden die Locale der Seite, auf der das Formular ausgegeben wurde. Für listenbezogene Texte gilt: Seitensprache → aufgelöste Standardsprache → Paketübersetzung. Ohne explizites `audience.default_locale` ist die aufgelöste Standardsprache `section-engine.locales.default`; ein expliziter Paketwert bleibt als Fallback erhalten. Das Paket liefert vollständige Texte für `de`, `en` und `es`.

Bestätigungs-, Ergebnis- und Abmeldeseiten zeigen eine kleine Überschrift (`h1.sea-newsletter__title`), einen Satz (`p.sea-newsletter__text`) und einen Button oder Link. Die Texte stehen in der Sprachdatei (`confirm_title`/`confirm_text`, `confirmed_title`/`confirmed_text`, `unsubscribe_title`/`unsubscribe_text`, `unsubscribed_title`/`unsubscribed`, `invalid_title`, `expired_title`) und lassen sich wie alle Paketübersetzungen über `lang/vendor/section-engine-audience` überschreiben, zum Beispiel für eine förmliche Anrede.

## Gestaltung

Das Paket liefert neutrale Styles ohne Framework-Abhängigkeit inline aus, einmal pro Request. Alle Selektoren liegen in `:where()` und haben damit keine Spezifität; Regeln des Website-Themes gewinnen ohne `!important`. Die Klassen beginnen mit `sea-`. `.sea-newsletter--compact` stellt E-Mail-Feld und Button nebeneinander und bricht auf schmalen Viewports in eine Spalte um.

| Variable | Standard | Zweck |
| --- | --- | --- |
| `--sea-color` | `currentColor` | Text- und Akzentfarbe |
| `--sea-border` | `1px solid color-mix(in srgb, currentColor 55%, transparent)` | Rahmen; Fallback `1px solid currentColor` |
| `--sea-radius` | `.375rem` | Eckenradius |
| `--sea-gap` | `.75rem` | Abstand zwischen Feldern |
| `--sea-padding` | `.625rem .75rem` | Innenabstand von Eingaben und Button |
| `--sea-button-bg` | `transparent` | Button-Hintergrund; standardmäßig als Outline-Button |
| `--sea-button-color` | `currentColor` | Button-Textfarbe aus dem Website-Theme |
| `--sea-button-hover-bg` | nicht gesetzt | Optionaler Hover-Hintergrund; sonst 8 % der Textfarbe auf transparentem Grund |
| `--sea-focus` | `2px solid currentColor` | sichtbarer Fokusrahmen |
| `--sea-max-width` | `32rem` | maximale Formularbreite |

Die Paketstyles lassen sich nach Veröffentlichung der Konfiguration vollständig abschalten:

```php
'styles' => false,
```

Ein gefüllter Button lässt sich ausschließlich über die Variablen konfigurieren, zum Beispiel in normalem CSS:

```css
.newsletter-signup .sea-newsletter {
    --sea-button-bg: #18181b;
    --sea-button-color: #fff;
    --sea-button-hover-bg: #27272a;
    --sea-border: 1px solid #18181b;
}
```

Ein mögliches Tailwind-4-Override in der Anwendungs-CSS verwendet die Theme-Variablen statt der Tailwind-3-Funktion `theme()`:

```css
@layer components {
    .sea-newsletter {
        --sea-button-bg: var(--color-zinc-900);
        --sea-button-color: var(--color-white);
        --sea-button-hover-bg: var(--color-zinc-800);
        --sea-border: 1px solid var(--color-zinc-900);
        --sea-focus: 2px solid var(--color-sky-600);
        @apply text-zinc-900 dark:text-zinc-100;
    }

    .sea-newsletter__input {
        @apply rounded-lg border-zinc-300 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-950;
    }

    .sea-newsletter__button {
        @apply rounded-lg px-5 font-semibold hover:opacity-90;
    }
}
```

Views veröffentlichen:

```sh
php artisan vendor:publish --tag=section-engine-audience-views
```

Danach liegen Overrides unter `resources/views/vendor/section-engine-audience/`, einschließlich Formular-, Theme-Seiten- und Mail-Views. Sichtbare Labels, eindeutige IDs, `aria-describedby`, die `aria-live`-Statusregion, Fokusziele und CSRF-/Kontextfelder erhalten. Das Formular muss weiterhin ohne JavaScript absendbar sein. Browser-Zoom und ausreichende Kontraste/Zielgrößen mit den Projektstyles prüfen.

Eigene Variante ergänzen:

```php
'views' => ['variants' => [
    'default' => 'section-engine-audience::form.default',
    'compact' => 'section-engine-audience::form.compact',
    'sidebar' => 'newsletter.sidebar',
]],
```

Die neue View erhält dieselben Daten wie die Standardviews. Idealerweise die gemeinsamen Formularfelder einbinden.

## Editor und Fehlersuche

Im Editor sind die Formularcontrols deaktiviert und ein Hinweis nennt Liste und Tag. Unbekannte oder inaktive Listen sind im normalen Frontend leer; im Editor oder im Core-Designmodus erscheint ein markierter Platzhalter.

- Kein Formular: Schlüssel, Aktivierung und installierten Provider prüfen.
- Markierter Platzhalter: Liste fehlt oder ist inaktiv; Core meldet Renderfehler im Laravel-Log.
- Keine Mail: Mailer, Queue-Worker, Spamordner, Cooldown und Abonnementstatus prüfen. Die öffentliche Rückmeldung verrät den Status absichtlich nicht.
- Ungültiges Formular: Seite neu laden; Mindestfüllzeit standardmäßig drei Sekunden, Kontextlaufzeit sieben Tage. CSRF-/Session-Konfiguration und Seiten-Caching prüfen.
- Falsche Sprache: Seiten-/Preview-Locale, `section-engine.locales.available`, `section-engine.locales.default`, einen optionalen expliziten Paketwert `default_locale` sowie Listentexte und veröffentlichte Übersetzungen prüfen.

Provider-Tags als normalen Text außerhalb von HTML-Attributen, Kommentaren, Script-, Style- oder Textarea-Bereichen einsetzen. Zum wörtlichen Anzeigen die öffnenden Klammern als `&#123;&#123;` schreiben.
