# Daten, Einwilligungsnachweis und Aufbewahrung

Diese Seite beschreibt die technische Speicherung. Die Textbausteine sind neutral und müssen für den konkreten Betrieb geprüft und ergänzt werden. Sie sind keine Rechtsberatung.

## Gespeicherte Daten

- Teilnehmer: normalisierte E-Mail-Adresse, Sprache sowie Erstellungs-/Änderungszeitpunkt; keine Soft Deletes.
- Abonnement je Teilnehmer und Liste: Status, optionaler Tag, historische Herkunftsseiten-ID, Herkunfts-URL und -Sprache, exakter angezeigter Einwilligungstext einschließlich Checkboxlabel und SHA-256-Prüfsumme.
- Externe Einbettung: redaktioneller Name und Schlüssel, zugeordnete Liste, erlaubte Ursprünge, Sprache, optionale Rückkehrseite und Aktivstatus. Bei einer Anmeldung werden Einbettungsschlüssel sowie Origin und Pfad der Quellseite im vorhandenen Abonnement- und Ereignisnachweis gespeichert; Query und Fragment werden nicht übernommen.
- Anforderung und Bestätigung: Zeitpunkt, volle IP-Adresse und User-Agent; Abmeldung zusätzlich mit Zeitpunkt und voller IP im Abonnement.
- Append-only-Ereignisse: angefordert, Mail tatsächlich übergeben, bestätigt, abgemeldet, erneute Anmeldung und Admin-Aktion, jeweils Zeitpunkt, volle IP, User-Agent und Herkunft. Bei Admin-Aktionen wird der Akteur im Metadatenfeld festgehalten. Der User-Agent einer Abmeldung steht im Ereignis.
- Abmeldungsabgleich: Jede tatsächlich geänderte Mitgliedschaft erhält ein append-only Ereignis `unsubscribed_via_sync` mit Zeitpunkt, voller Admin-Request-IP, User-Agent, Admin-Kennung, Modus, Eingabe-Hash und der verpflichtenden Quellenotiz. Unbekannte Adressen werden nicht gespeichert; Kontakte und andere Listenmitgliedschaften werden nicht gelöscht.
- Bestätigungstoken: in der Datenbank ausschließlich SHA-256-Hash und Ablaufzeit. Der unverhashte Token steht im versendeten Link und gegebenenfalls im geschützten Mail-/Queue-Log.
- Angebotsanfragen: Kontakt- und Angebotsbezug, Status, Herkunft, Locale, Angebots-/Listen-/Einwilligungssnapshot, Zeitpunkte, vollständige Request-/Bestätigungs-IP und User-Agent. Offene Bestätigungsverifier und Zugriffstoken liegen nur als SHA-256-Hash vor.
- Zugriffsfreigaben und Auslieferungen: Claim-Bezug, Ablauf und letzter Zugriff sowie Typ, Status, Versuchszahl und Zeitpunkte. Fehlerzusammenfassungen enthalten nur die Fehlerklasse, niemals erzeugte externe URLs oder die E-Mail-Adresse.
- Claim-Nachweise: append-only Ereignisse für Anfrage, Mail, Bestätigung, Erfüllung und Zustellstatus samt notwendigen technischen Metadaten. Wiederholte erfolgreiche Zugriffe erzeugen keine zweite Erfüllung.
- Angebote mit externer Weiterleitung: editorseitige HTTPS-Zielkonfiguration und optionale Parameterzuordnung. Änderungen der Zuordnung werden append-only mit Akteur, Zeitpunkt, IP und User-Agent protokolliert. Die Audits enthalten keine erzeugten URLs und keine Kontaktwerte.
- Angebotstestläufe: Angebotsbezug, E-Mail-Adresse des angemeldeten Backend-Kontos, Locale, Bestätigungs-/Ablaufzeitpunkte sowie zweckgetrennte Hashes der Bestätigungs- und Zugriffstokens. Testläufe erzeugen keine Kontakte, Listenanmeldungen, Claims, Zugriffsfreigaben, Auslieferungen, Statistiken oder Exportzeilen. Externe Zielparameter verwenden ausschließlich dokumentierte synthetische Werte.

Die Herkunftsseiten-ID ist historisch, ohne Foreign Key. Sie bleibt auch bei endgültiger Löschung der Seite erhalten. Die Herkunfts-URL ist die dauerhafte Herkunft im Nachweis. Einwilligungstexte in vergangenen Ereignissen werden bei einer späteren Listenbearbeitung nicht überschrieben.

Zusätzlich können Laravel, Webserver und Mail-/Queue-Infrastruktur eigene Sessions, Logs, Warteschlangen und Backups führen. Deren Fristen sind außerhalb dieses Pakets zu konfigurieren.

Das externe Web Component sendet keine Cookies oder sonstigen Browser-Zugangsdaten an Audience. Die einbettende Seite lädt jedoch Script und Formular von der Audience-Installation; Betreiber müssen diese Übertragung, die gemeinsame Verantwortlichkeit beziehungsweise Auftragsverarbeitung und die Herkunftsspeicherung passend zu ihrer tatsächlichen Organisationsstruktur transparent beschreiben. Das optionale Listenlogo liegt öffentlich, enthält aber keine Kontaktdaten. Jede Installation speichert ausschließlich ihre eigenen Listen und Kontakte; das Paket baut keinen zentralen installationsübergreifenden oder Drittanbieter-Datenpool auf.

E-Mail-Adressen werden standardmäßig nie an externe URLs angehängt. Dafür müssen das Config-Flag `audience.allow_personal_data_in_urls`, das Laravel-Gate `audience.map-personal-data` und eine ausdrückliche Bestätigung im Angebotsformular gemeinsam vorliegen. Audience schreibt eine so erzeugte URL nicht in eigene Logs oder Fehlerzusammenfassungen. Browser, Proxies und externe Zielsysteme können sie trotzdem protokollieren; diese Verarbeitung liegt im Betriebskonzept der Anwendung. Details stehen unter [Externe Weiterleitungen](external-links.md).

## Bestätigungsmails und Fehler

Für den Produktionsbetrieb wird eine dauerhafte Queue mit laufendem Worker empfohlen. Ohne konfigurierte Queue erfolgt der Versand nach der HTTP-Antwort im terminierenden PHP-Prozess. Die öffentliche Antwort bleibt unabhängig vom Abonnementstatus und von Versand- oder Queue-Einreihungsfehlern gleich. Fehler werden über Laravels `report()` an die Anwendung gemeldet. Ein fehlgeschlagener Mailversand erzeugt keinen `confirmation_sent`-Nachweis; das Pending-Abonnement und das bereits gespeicherte Anforderungsereignis bleiben erhalten. Erst die tatsächliche Übergabe an den Mailer wird als `confirmation_sent` mit den ursprünglichen IP-/User-Agent-Daten protokolliert.

Außerhalb des konfigurierten Wiederholungs-Cooldowns löst jede zulässige Anmeldung eine Bestätigungsmail aus, auch wenn das Abonnement bereits bestätigt ist. Dabei bleibt der bestätigte Status samt ursprünglichen Bestätigungszeitpunkten, IP und User-Agent unverändert; protokolliert werden die neue Anforderung und, bei erfolgreicher Übergabe, der erneute Mailversand. Ein erneuter Bestätigungs-POST verändert den bestehenden Bestätigungsnachweis nicht. Betreiber sollten diese wiederholten transaktionalen Mails in Datenschutzhinweisen, Versandvolumen und Missbrauchsbeobachtung berücksichtigen.

## Aufbewahrung und Löschung

`section-engine-audience:prune` wird täglich über den Laravel-Scheduler aufgerufen:

- `pending`, nie bestätigt: Abonnement und zugehörige Ereignisse werden nach `prune.pending_days` (Standard 30 Tage seit letzter zulässiger Anforderung) gelöscht.
- Offene, nie bestätigte Angebotsanfragen werden nach `prune.pending_claim_days` (Standard 30 Tage) gelöscht.
- Abgelaufene Zugriffsfreigaben werden nach `prune.expired_access_days` (Standard 30 Tage nach Ablauf) samt zugehöriger Angebotsanfrage und Auslieferungsnachweisen gelöscht.
- Abgelaufene Angebotstestläufe werden nach `prune.expired_test_run_days` (Standard sieben Tage nach Ablauf) gelöscht.
- `unsubscribed`: Nach `prune.unsubscribed_proof_years` (Standard drei Jahre seit Abmeldung) werden alle IP-/User-Agent-Felder des Abonnements und seiner Ereignisse auf `null` gesetzt. Zeitpunkte, Einwilligungssnapshots, Herkunft und übrige Metadaten bleiben bestehen.
- Bestätigte Abonnements werden durch diesen Command nicht verändert.

Der Command löscht keine Teilnehmer-Stammdatensätze. Eine Adresse kann daher nach Entfernung ihres letzten Pending-Abonnements im Teilnehmerbestand bleiben, bis sie endgültig gelöscht wird. Betreiber müssen diese verbleibenden Daten in ihrem Löschkonzept berücksichtigen. Die Admin-Aktion „Endgültig löschen“ entfernt Adresse, alle Abonnements und alle Ereignisse kaskadierend. Soft Delete einer Liste löscht die Nachweise nicht.

Ereignisse sind gegen normale Eloquent-Updates und -Deletes geschützt. Ausnahmen sind die ausdrücklich vorgesehene Retention-Anonymisierung und kaskadierende Löschung bei Erasure; privilegierte direkte Datenbankzugriffe unterliegen der Verantwortung des Betreibers.

## Neutrale Textbausteine

> Bei Ihrer Newsletter-Anmeldung speichern wir Ihre E-Mail-Adresse und die zugehörige Liste. Zur Dokumentation der Anmeldung, Bestätigung und Abmeldung speichern wir Zeitpunkte, die vollständige IP-Adresse, Informationen zum verwendeten Browser sowie den angezeigten Einwilligungstext und die Herkunft der Anmeldung. Eine Anmeldung wird erst nach Ihrer ausdrücklichen Bestätigung über den zugesandten Link aktiviert.

> Nicht bestätigte Abonnements und ihre Nachweise entfernen wir nach [Frist]. Nach einer Abmeldung anonymisieren wir IP-Adressen und Browserinformationen im Nachweis nach [Frist]. Weitere gespeicherte Daten und die endgültige Löschung behandeln wir nach [betrieblichem Löschkonzept]. Für Fragen oder Löschanliegen erreichen Sie uns unter [Kontakt].

Verantwortlichen, Zweck, Rechtsgrundlage, Mail-Infrastruktur, Empfänger, Übermittlungen, Betroffenenrechte, Kontakt und tatsächliche Aufbewahrungsfristen ergänzt der Betreiber passend zu seiner Anwendung. Paketversion 1 synchronisiert keine Daten mit Newsletter-Drittanbietern und führt keinen Kampagnenversand aus.
