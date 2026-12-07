# Section Engine Audience

`tok3/section-engine-audience` sammelt Kontakte und Newsletter-Anmeldungen für Section Engine mit Double Opt-in. Zusätzlich verwaltet es editorgeführte Angebote und liefert private Dateien sowie interne oder externe Ziele transaktional aus. Es gibt weiterhin keine Kampagnen, keinen Massenversand und keine Drittanbieter-Synchronisation.

## Voraussetzungen

PHP 8.3+, Laravel 11–13, Filament 5, Section Engine `^1.3.0`, eine relationale Datenbank und ein Laravel-Mailer. Das Paket ist privat und benötigt Composer-Zugriff auf die Paketquelle und Section Engine. Es wird kein npm- oder Build-Schritt für die Installation benötigt.

## Schnellstart

```sh
composer require tok3/section-engine-audience:dev-main
php artisan vendor:publish --tag=section-engine-audience-migrations
php artisan migrate
```

Die Composer-Quelle für dieses private Paket muss im Verbraucherprojekt hinterlegt sein. `dev-main` bezeichnet den Entwicklungsstand; für produktive Installationen eine geprüfte veröffentlichte Version verwenden, sobald verfügbar.

Im bestehenden Filament-Panel ergänzen:

```php
use Tok3\SectionEngineAudience\SectionEngineAudiencePlugin;

$panel->plugin(SectionEngineAudiencePlugin::make());
```

Unter „Kontakte & Angebote → Listen“ eine aktive Liste mit Einwilligungstext anlegen. Danach in eine HTML- oder Smart Section einfügen:

```text
{{ newsletter:news tag=guide variant=compact }}
```

Dieselbe Liste kann unter **Externe Einbettungen** auch auf einer anderen Website erscheinen. Audience erzeugt dafür einen vollständigen HTML-Code aus Web Component, Shadow DOM und zugänglichem Fallback-Link. Die fremde Website braucht weder npm-Build noch iFrame; Liste, Double Opt-in, Nachweis und Mailversand bleiben bei der jeweiligen Audience-Installation.

Den Laravel-Mailer und den Scheduler einrichten. Besucher geben ihre E-Mail-Adresse ein und bestätigen anschließend über einen POST-Button im Mail-Link. Die reine Öffnung des Links bestätigt nichts.

Angebote werden mit nur Titel, Datei/Link und optionaler Liste als Entwurf angelegt. Die Detailseite bietet echte Vorschauen, einen isolierten Testlauf an das angemeldete Backend-Konto und anschließend **Veröffentlichen**. Veröffentlichte Angebote verwenden `{{ leadmagnet:angebotsschluessel }}` oder ihre automatische Angebotsseite. Zentrale **Standardtexte** liefern neutrale Vorgaben, die pro Angebot einzeln überschrieben werden können. Details stehen in der [Filament-Verwaltung](docs/admin.md) und unter [Einbetten und gestalten](docs/embedding.md).

## Dokumentation

- [Installation](docs/installation.md)
- [Einbetten und gestalten](docs/embedding.md)
- [Listen und Kontakte verwalten](docs/admin.md)
- [Externe Weiterleitungen](docs/external-links.md)
- [Gespeicherte Daten und Aufbewahrung](docs/privacy.md)
- [Entwicklerschnittstellen](docs/developer.md)

## Entwicklung

```sh
composer install
npm ci
composer test
composer format:check
composer analyse
npm test
```

Node wird nur für die jsdom-Entwicklungstests gebraucht. Das Workbench-Panel registriert Core und Audience gemeinsam; Konfiguration in `testbench.yaml`.

Proprietäre Lizenz.
