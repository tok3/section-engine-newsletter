# Externe Weiterleitungen

Externe Angebote leiten nach einem gültigen Audience-Zugriff auf ein vom Redakteur festgelegtes Ziel weiter. Besucher können weder Ziel, Angebot noch Mapping über Formular- oder Query-Parameter auswählen.

## Ziel und Modi

Das Ziel muss eine vollständige HTTPS-URL ohne Zugangsdaten und ohne Fragment sein. Bereits in der Ziel-URL konfigurierte Query-Parameter bleiben unverändert; doppelte Parameternamen sowie Mapping-Namen, die einen vorhandenen Zielparameter überschreiben würden, werden abgelehnt.

- **Anonym:** Audience verwendet die gespeicherte Ziel-URL unverändert und hängt keine Werte an.
- **Mit festgelegten Parametern:** Eine geordnete Mapping-Tabelle ordnet Parameternamen einer Wertquelle zu. Unterstützt werden fester Text, öffentliche Kontaktreferenz, Angebots- und Listenschlüssel, Quellen-Tag und eine zufällige Anfragereferenz.

Vorschau und Testmail verwenden für Kontakt-, Anfrage-, Quellen- und E-Mail-Werte ausschließlich deutlich synthetische Daten. Sie lesen dafür keine Kontakte oder Claims. Feste Redakteurstexte sowie Angebots- und Listenschlüssel bleiben sichtbar, damit Encoding und Zielsystem geprüft werden können.

## E-Mail-Adressen in URLs

E-Mail-Mapping ist standardmäßig deaktiviert. Es erscheint nur, wenn beide Bedingungen erfüllt sind:

```php
// config/audience.php
'allow_personal_data_in_urls' => true,
```

```php
use Illuminate\Support\Facades\Gate;

Gate::define('audience.map-personal-data', function ($user): bool {
    return $user->mayConfigureAudiencePersonalData();
});
```

Definiert die Anwendung das Gate nicht selbst, erlaubt Audience es bei aktivem Config-Flag für angemeldete Backend-Benutzer. Das Paket bringt keine Rollen und keine Policies mit. Das Config-Flag bleibt der globale Ausschalter und wird auch beim tatsächlichen Redirect erneut geprüft.

Beim E-Mail-Mapping bleibt eine Warnung im Formular sichtbar. Speichern erfordert eine ausdrückliche Bestätigung. Anlegen, Ändern und Entfernen der Mapping-Konfiguration erzeugt einen append-only Auditdatensatz mit Zeitpunkt, Akteur, IP, User-Agent und den Mapping-Snapshots. Auditdaten enthalten weder erzeugte Ziel-URLs noch Kontaktwerte.

## Betrieb und Protokollierung

Audience protokolliert erzeugte externe URLs nicht und übernimmt sie nicht in Fehlermeldungen oder Delivery-Zusammenfassungen. Die Zugriffsantwort setzt eine strikte Referrer-Policy. Browser, Reverse Proxies, Zielsysteme und deren Analytics können vollständige Ziel-URLs dennoch speichern. Vor E-Mail-Mapping müssen Betreiber diese Systeme, Aufbewahrungsfristen und Empfänger bewusst prüfen.

Mapping-Werte werden RFC-3986-kompatibel percent-encodiert. Ein ungültiges oder nachträglich unsicher verändertes Ziel führt zu einer neutralen 404-Antwort; die Ziel-URL wird dabei nicht ausgegeben.
