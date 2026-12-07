# Installation

## Composer und Datenbank

PHP 8.3+, Laravel 11–13, Filament 5 und `tok3/section-engine ^1.3.0` sind erforderlich. Composer muss auf beide privaten Paketquellen zugreifen können. Beispiel für einen Entwicklungscheckout im benachbarten Verzeichnis:

```json
{"repositories":[{"type":"path","url":"../section-engine-audience","options":{"symlink":true}},{"type":"vcs","url":"git@github.com:tok3/section-engine.git"}]}
```

In vorhandene Repositories integrieren, diese nicht überschreiben. Alternativ die private VCS-Quelle `git@github.com:tok3/section-engine-audience.git` registrieren und später eine verfügbare Release-Version anfordern. Zur lokalen Entwicklung:

```sh
composer require tok3/section-engine-audience:dev-main
php artisan vendor:publish --tag=section-engine-audience-migrations
php artisan migrate
```

Laravel entdeckt den Service Provider automatisch. Die Migrationen erzeugen alle Tabellen mit Präfix `section_engine_audience_` für Listen, externe Einbettungen, Kontakte, Abonnements, Nachweise, Angebote, Anfragen, Zugriffe, Auslieferungen, Standardtexte und isolierte Angebotstestläufe. Die Herkunftsseiten-ID hat bewusst keinen Foreign Key.

## Filament

Im vorhandenen Panel, zusätzlich zum Section-Engine-Plugin:

```php
use Tok3\SectionEngineAudience\SectionEngineAudiencePlugin;

$panel->plugin(SectionEngineAudiencePlugin::make());
```

Zugriff erhalten ausschließlich Benutzer, für die `SectionEngineAccess::allows()` gilt. Das Paket eröffnet keinen eigenen öffentlichen Admin-Zugang. Das Plugin registriert Angebote, Listen, Kontakte, externe Einbettungen, Standardtexte und das 30-Tage-Widget. Neue Angebote werden mit Titel, Datei/Link und optionaler Liste als Entwurf angelegt und anschließend in ihrer Detailansicht getestet und veröffentlicht.

## Öffentliches Listen-Branding und externe Websites

Ein optionales Logo pro Liste wird auf einer öffentlichen Disk gespeichert, weil externe Formulare, Bestätigungsmails und Double-Opt-in-Seiten es ohne Admin-Sitzung laden. Der Standard ist `public` mit dem Verzeichnis `audience/list-branding`. Bei der lokalen Public-Disk muss der normale Laravel-Link vorhanden sein:

```sh
php artisan storage:link
```

Die Einstellung lässt sich veröffentlichen und an eine andere ausdrücklich öffentliche Disk anpassen:

```php
'branding' => [
    'disk' => 'public',
    'directory' => 'audience/list-branding',
],
```

Dieser Datenträger ist ausschließlich für das sichtbare Listenlogo gedacht. Angebotsdateien gehören weiterhin auf `audience.private_disk` und dürfen nicht öffentlich sein. `APP_URL` bezeichnet bei externen Einbettungen die öffentliche Adresse der Audience-Installation; von dort kommen Script, Fallback, Double Opt-in und Mails. Die erlaubten Ursprünge der einbettenden Websites werden anschließend pro Einbettung im Backend festgelegt.

Personenbezogene Daten in externen URLs bleiben standardmäßig deaktiviert. Falls der Betrieb diesen Sonderfall bewusst benötigt, `audience.allow_personal_data_in_urls` aktivieren und optional das Gate `audience.map-personal-data` in der Host-Anwendung enger definieren. Audience definiert das Gate nur, wenn die Anwendung es noch nicht bereitstellt, und bringt keine eigenen Rollen oder Policies mit. Siehe [Externe Weiterleitungen](external-links.md).

## Angebote und private Dateien

Für Dateiangebote muss `audience.private_disk` ausdrücklich auf eine nicht öffentliche Laravel-Disk zeigen. Audience lehnt eine als `public` konfigurierte Disk und Disks mit öffentlicher URL ab. Ein lokales Beispiel:

```php
// config/filesystems.php
'disks' => [
    'audience-private' => [
        'driver' => 'local',
        'root' => storage_path('app/private/audience'),
        'visibility' => 'private',
        'throw' => true,
    ],
],

// config/audience.php
'private_disk' => 'audience-private',
'offer_page_prefix' => 'angebot',
'source_parameter' => 'quelle',
'source_pattern' => null,
'allow_personal_data_in_urls' => false,
'delivery_queue_warning_minutes' => 5,
```

`offer_page_prefix` bestimmt die öffentlichen automatischen Angebotsseiten. `source_parameter` benennt den optionalen Herkunftsparameter; angenommen werden nur die pro Angebot freigegebenen Werte und optional das globale `source_pattern`. Bestätigungs-, Ergebnis- und Zugriffsseiten sind immer `noindex,nofollow` sowie `private, no-store`. Automatische Angebotsseiten sind standardmäßig indexierbar; der Schalter „Suchmaschinen ausschließen“ setzt sie pro Angebot auf `noindex,nofollow`.

Entwürfe sind öffentlich immer 404. Erst **Veröffentlichen** schaltet die automatische Seite und Live-Tag-Ausgabe frei. **Zurück in den Entwurf** verhindert neue Anfragen, ohne bestehende Zugriffslinks vorzeitig ungültig zu machen.

## Mail und Queue

Der Standard-Laravel-Mailer wird benutzt, sofern `audience.mailer` nicht gesetzt ist. Für lokale Prüfungen:

```dotenv
MAIL_MAILER=log
```

Unter Laravel 11+ heißt die Variable `MAIL_MAILER`, nicht das ältere `MAIL_DRIVER`.

Ein echter Betrieb benötigt einen funktionierenden Laravel-Mailer und korrekte `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` und `APP_URL`.

> **Wichtig:** `APP_URL` muss die echte, von Empfängern erreichbare öffentliche Adresse der Website enthalten. Bestätigungs-, Abmelde- und Zugriffslinks in Queue-Mails werden aus `APP_URL` erzeugt, nicht aus dem Host der ursprünglich aufgerufenen Seite. Ein Wert wie `http://localhost` erzeugt deshalb auch in erfolgreich versendeten Mails unbrauchbare localhost-Links. Nach einer Änderung den Konfigurationscache leeren (`php artisan config:clear`) und dauerhaft laufende Queue-Worker neu starten (`php artisan queue:restart`).

Auch die sichere Rückleitung nach einer Bestätigung vergleicht die Herkunft mit `APP_URL`. Log-Mails enthalten Bestätigungslinks und müssen entsprechend geschützt werden.

```sh
php artisan vendor:publish --tag=section-engine-audience-config
```

In `config/audience.php`:

```php
'mailer' => null, // null = Laravel-Standard
'queue' => null,  // null/leer = Versand nach der HTTP-Antwort; sonst Queue-Verbindungsname
'from' => ['address' => null, 'name' => null], // Laravel mail.from als Standard
'mail' => [
    'brand_name' => null,
    'logo_url' => null,
    'logo_width' => null, // Darstellungsbreite in Pixeln, 1–280
    'accent_color' => null, // #RGB oder #RRGGBB
    'footer' => null, // String oder z. B. ['de' => '…', 'en' => '…']
],
'private_disk' => 'audience-private',
'offer_page_prefix' => 'angebot',
'allow_personal_data_in_urls' => false,
```

Alle Audience-Mails sind Laravel-Markdown-Mails und übernehmen das konfigurierte Laravel-Mail-Theme. `mail.brand_name` und `mail.logo_url` ergänzen optional einen gemeinsamen Markenkopf; `mail.logo_width` legt dessen Darstellungsbreite zwischen 1 und 280 Pixeln fest. Für breite Wortmarken sind PNG- oder JPEG-Dateien mailclient-kompatibler als SVG. `mail.accent_color` ergänzt eine Akzentlinie als Hex-Farbe und `mail.footer` einen allgemeinen oder lokalisierten Footer. Bleiben die Werte leer, fügt Audience kein eigenes Branding hinzu. Für ein eigenes Mail-Theme können Laravels Mail-Views mit `php artisan vendor:publish --tag=laravel-mail` veröffentlicht und `mail.markdown.theme` beziehungsweise die Theme-CSS der Anwendung angepasst werden.

> **Queue-Verbindungen brauchen einen laufenden Worker.** Sobald `audience.queue` beispielsweise auf `database` steht, muss für genau diese Anwendung und Verbindung dauerhaft ein Worker laufen (`php artisan queue:work database`). Sonst bleiben Bestätigungs- und Auslieferungsmails in `queued` liegen. Das Audience-Dashboard warnt standardmäßig nach fünf Minuten; `delivery_queue_warning_minutes` passt diese Schwelle an.

Das gilt ebenso für **Testlauf an mich senden**. Ohne `audience.queue` werden die beiden Testlauf-Mails synchron versendet; mit einer konfigurierten Verbindung werden sie verschlüsselt eingereiht. Testläufe verwenden die Backend-Kontoadresse und keine echten Audience-Kontakte.

**Für den Produktionsbetrieb wird eine dauerhafte Queue wie `database` oder `redis` mit laufendem Worker empfohlen.** Für kleine Websites kann stattdessen `QUEUE_CONNECTION=sync` verwendet und `audience.queue` auf `sync` gesetzt werden. Dann werden Jobs unmittelbar im Webprozess ausgeführt; ein Worker ist nicht nötig, die Entkopplung und dauerhafte Speicherung ausstehender Jobs entfallen jedoch.

Ohne konfigurierte Queue wird die Bestätigungsmail nach dem Datenbank-Commit für einen Terminierungs-Callback registriert und erst nach dem Senden der HTTP-Antwort verschickt. Dafür wird kein Queue-Worker benötigt; der PHP-Prozess bleibt bis zum Ende des Versandversuchs beschäftigt. Dieser Callback ist keine dauerhaft gespeicherte Versandaufgabe. Versandfehler werden über Laravels `report()` gemeldet und ändern die bereits gesendete generische Antwort nicht. Auch Fehler beim Einreihen einer Mail in die konfigurierte Queue ändern die Antwort nicht. Bei fehlgeschlagenem Versand wird kein `confirmation_sent` protokolliert.

Bei z. B. `queue => 'database'` die Laravel-Queue-Tabelle und einen Worker für diese Verbindung einrichten: `php artisan queue:work database`. Die Mailjobs werden nach dem Datenbank-Commit eingereiht und verschlüsselt. Schlüsselwechsel und Queue-Betrieb nach den Laravel-Regeln planen. `confirmation_sent` wird erst nach tatsächlicher Mailer-Übergabe protokolliert.

## Scheduler

Das Paket registriert `section-engine-audience:prune` täglich. Der Betreiber muss den Laravel-Scheduler minütlich ausführen, z. B. per Cron:

```cron
* * * * * cd /path/to/application && php artisan schedule:run >> /dev/null 2>&1
```

Manuell: `php artisan section-engine-audience:prune`. Einzelheiten zur Wirkung in [Datenschutz](privacy.md).

## Views und Sprachen

Optional veröffentlichen:

```sh
php artisan vendor:publish --tag=section-engine-audience-views
php artisan vendor:publish --tag=section-engine-audience-translations
```

Deutsch, Englisch und Spanisch sind vollständig enthalten. Der Listeneditor übernimmt die Website-Sprachen aus `section-engine.locales.available`; der Einwilligungstext für `section-engine.locales.default` ist Pflicht. Neue Listen werden in den drei mitgelieferten Sprachen vorbefüllt, andere konfigurierte Sprachen mit englischen Texten. `audience.default_locale` bleibt optional: `null` übernimmt die Core-Standardsprache, ein expliziter Wert bleibt als Text-Fallback erhalten. CSRF- und Session-Middleware sind erforderlich. Nur der signierte RFC-8058-One-Click-Endpunkt ist von CSRF ausgenommen. Für vollständig gecachte Seiten muss ein frischer, sitzungsgebundener Formularbereich vorgesehen werden; Formularkontexte sind zeitlich begrenzt und enthalten CSRF-Tokens.

## Entfernung

Vor Entfernung Bestätigungsprozesse beenden und benötigte Daten exportieren. `composer remove tok3/section-engine-audience` entfernt die dynamische Darstellung; gespeicherte Seiten bleiben durch das Core-Verhalten für unbekannte Provider renderbar. Datenbanktabellen werden dabei nicht automatisch gelöscht. Eine bewusste Datenlöschung, Mail-Queue-Bereinigung und Entfernung der Panel-Registrierung liegen beim Betreiber.
