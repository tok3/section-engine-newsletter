# Verwaltung in Filament

## Listen

Unter „Kontakte & Angebote → Listen“ Listen anlegen, bearbeiten und deaktivieren. Ein Schlüssel ist eindeutig und enthält ausschließlich `[a-z0-9_-]`. Der Editor übernimmt ausschließlich die Schlüssel und Anzeigenamen aus `section-engine.locales.available`; der Einwilligungstext für `section-engine.locales.default` ist Pflicht. Bei einer Website-Sprache erscheinen die Felder ohne Sprachsuffix, bei mehreren Sprachen in einem benannten Tab pro Sprache.

Für jede Website-Sprache stehen Einwilligungstext, Erfolgshinweis nach dem Absenden, Betreff und Einleitung der Bestätigungsmail bereit. Beim Anlegen sind deutsche, englische und spanische Texte bereits editierbar ausgefüllt; andere Sprachen erhalten englische Vorbelegungen. Gespeicherte Werte sind normale Listeninhalte und lassen sich vollständig ändern. Fehlende Werte fallen bei der Ausgabe von der Seitensprache auf die Standardsprache und danach auf die Paketübersetzung zurück. `audience.default_locale` ist standardmäßig `null` und übernimmt damit die Core-Standardsprache; ein expliziter Paketwert bleibt als abwärtskompatibler Text-Fallback wirksam.

Die Tabelle zeigt Bestätigt/Pending/Abgemeldet getrennt und bietet einen kopierbaren Einbettungscode. Nur die Bearbeitungsseite enthält den Abschnitt „Eingebunden auf“. Er zeigt gespeicherte Einbindungen mit Bearbeitungslinks über den Core-Usage-Finder, einschließlich Entwürfen und archivierten Inhalten, oder einen eindeutigen Leerzustand. Löschen archiviert die Liste per Soft Delete; vorhandene Abonnements und Nachweise bleiben erhalten.

Die Standardaktion **Bestätigte Kontakte als CSV exportieren** streamt ausschließlich aktuell bestätigte Abonnements genau dieser Liste mit Status, Anforderungs-, Bestätigungs- und Abmeldedaten, Herkunft, Sprache, Nachweisreferenzen und signiertem Abmeldelink. Ihr Dateiname endet auf `-confirmed.csv`. Die Datei ist UTF-8-kodiert; Zellen mit Tabellenkalkulations-Formelpräfixen werden entschärft. Die technische Spalte `_audience_email_formula_escaped` bewahrt dabei formelartig beginnende Adressen für einen späteren Audience-Abgleich eindeutig auf und sollte nicht entfernt werden.

Die gesonderte Aktion **Vollständige Prüfdatei exportieren** verlangt eine ausdrückliche Bestätigung und erzeugt eine auf `-complete.csv` endende Datei einschließlich ausstehender und abgemeldeter Abonnements. Diese Datei dient ausschließlich der Prüfung und darf nicht in ein Versandsystem importiert werden.

### Abmeldungen abgleichen

Die Listenaktion **Abmeldungen abgleichen** verarbeitet entweder eingefügte E-Mail-Adressen oder eine hochgeladene CSV-Datei mit ausgewählter E-Mail-Spalte. Quelle und Zweck des Abgleichs werden als Pflichtnotiz dokumentiert.

- **Diese Adressen abmelden:** Meldet ausschließlich die aufgeführten, derzeit bestätigten Abonnements dieser Liste ab.
- **Nur diese behalten, alle anderen abmelden:** Behält die aufgeführten Adressen und meldet alle anderen bestätigten Abonnements ab, die bis einschließlich des gewählten Stichtags bestätigt wurden. Spätere Bestätigungen bleiben geschützt.

Zuerst erscheint immer eine Vorschau mit gültigen, doppelten, ungültigen, leeren, bekannten und unbekannten Adressen sowie der tatsächlichen Zahl geplanter Abmeldungen. Bis zur ausdrücklichen Bestätigung ändert sich nichts. Unbekannte Adressen werden nur gezählt und ignoriert. Der Abgleich löscht keine Kontakte; wiederholtes Ausführen erzeugt weder einen zweiten Statuswechsel noch einen zweiten Nachweis.

## Teilnehmer und Filter

Die Tabelle zeigt E-Mail-Adresse, Listen, Statuschips, Tags, Herkunft und Zeitpunkte. Die gemeinsamen Abonnementfilter umfassen Liste, Status, Tag, Herkunftsseiten-ID sowie den Zeitraum der Anforderung. Alle ausgewählten Kriterien müssen auf dasselbe Abonnement passen. Die E-Mail-Suche kann zusätzlich genutzt werden.

Herkunftsseiten werden bei Anzeige über das konfigurierte Page-Modell einschließlich archivierter Seiten aufgelöst. Die gespeicherte ID wird nie wegen einer Seitenlöschung geändert. Existiert die Seite nicht mehr, zeigt die Oberfläche „Seite gelöscht“ und die dauerhaft gespeicherte Herkunfts-URL. Ohne ursprünglich gespeicherte Seiten-ID erscheint „Keine Seite“.

## Aktionen

- **Bestätigung anfordern:** Adresse, aktive Liste, Sprache und optional Tag angeben. Neue Adressen werden ausschließlich als `pending` angelegt und erhalten eine Bestätigungsmail. Bestehende Anmeldungen folgen den normalen Status-/Cooldown-Regeln; es gibt keine direkte manuelle Bestätigung.
- **Abmelden:** Das betreffende Abonnement auswählen und bestätigen. Statuswechsel und Admin-Aktion werden mit IP, User-Agent, Zeitpunkt und Akteur protokolliert.
- **Endgültig löschen:** Die Bestätigung im Dialog löscht den Teilnehmer samt sämtlichen Abonnements und Ereignissen unwiederbringlich. Das Domain-Event `ContactDeleted` wird ausgelöst. Der entfernte Nachweis wird nicht in einer separaten Kopie aufbewahrt.
- **Gefilterte CSV exportieren:** Berücksichtigt E-Mail-Suche und Abonnementfilter. Pro passendem Abonnement entsteht eine Zeile mit Adresse, Liste, Status, Tag, Herkunft und Zeitpunkten. Andere Abonnements derselben Adresse werden bei unpassenden Filtern nicht exportiert. Tabellenkalkulations-Formelpräfixe werden beim Export entschärft.
- **Einwilligungsnachweis:** Öffnet eine geschützte druckbare HTML-Ansicht; über den Browser drucken oder als PDF speichern. Die Detailansicht enthält ebenfalls die vollständige Ereignishistorie. Es wird keine PDF-Bibliothek benötigt.

Das Dashboard-Widget zählt Abonnements mit Anforderungszeitpunkt innerhalb der letzten 30 Tage, gruppiert nach Liste und aktuellem Tag. Wiederholte Requests sind nicht einzelne neue Teilnehmer; der aktuelle Anforderungszeitpunkt wird bei zulässiger erneuter Anforderung aktualisiert.

## Externe Angebote

Beim Zieltyp „Externer HTTPS-Link“ ist der anonyme Modus der sichere Standard und verändert die Ziel-URL nicht. Der Modus mit Parametern bietet ausschließlich die dokumentierten Wertquellen an. Ziel und Mapping stammen aus dem Angebotseditor; Besucherparameter können sie nicht überschreiben.

E-Mail-Mapping wird nur bei freigeschaltetem Config-Flag und erlaubendem Gate angeboten. Das Formular zeigt dann dauerhaft eine Datenschutzwarnung und verlangt eine Bestätigung. Vorschau und Testmail verwenden synthetische Identitäten. Einzelheiten und die Betriebsgrenzen beschreibt [Externe Weiterleitungen](external-links.md).

Exportdateien und Ausdrucke enthalten personenbezogene Daten und sind vom Betreiber passend zu verwalten. Zugriff auf Ressourcen und Nachweise setzt den dokumentierten Core-Zugang voraus.
