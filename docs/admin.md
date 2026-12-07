# Verwaltung in Filament

## Listen

Unter „Kontakte & Angebote → Listen“ Listen anlegen, bearbeiten und deaktivieren. Ein Schlüssel ist eindeutig und enthält ausschließlich `[a-z0-9_-]`. Der Editor übernimmt ausschließlich die Schlüssel und Anzeigenamen aus `section-engine.locales.available`; der Einwilligungstext für `section-engine.locales.default` ist Pflicht. Bei einer Website-Sprache erscheinen die Felder ohne Sprachsuffix, bei mehreren Sprachen in einem benannten Tab pro Sprache.

Für jede Website-Sprache stehen Einwilligungstext, Erfolgshinweis nach dem Absenden, Betreff und Einleitung der Bestätigungsmail bereit. Beim Anlegen sind deutsche, englische und spanische Texte bereits editierbar ausgefüllt; andere Sprachen erhalten englische Vorbelegungen. Gespeicherte Werte sind normale Listeninhalte und lassen sich vollständig ändern. Fehlende Werte fallen bei der Ausgabe von der Seitensprache auf die Standardsprache und danach auf die Paketübersetzung zurück. `audience.default_locale` ist standardmäßig `null` und übernimmt damit die Core-Standardsprache; ein expliziter Paketwert bleibt als abwärtskompatibler Text-Fallback wirksam.

Die Tabelle zeigt Bestätigt/Pending/Abgemeldet getrennt und bietet einen kopierbaren Einbettungscode. Nur die Bearbeitungsseite enthält den Abschnitt „Eingebunden auf“. Er zeigt gespeicherte Einbindungen mit Bearbeitungslinks über den Core-Usage-Finder, einschließlich Entwürfen und archivierten Inhalten, oder einen eindeutigen Leerzustand. Löschen archiviert die Liste per Soft Delete; vorhandene Abonnements und Nachweise bleiben erhalten.

Der eingeklappte Abschnitt **Absenderdarstellung** ergänzt pro Liste optional Absendername, öffentliches Logo und Akzentfarbe. Diese Werte erscheinen gemeinsam im externen Formular, in der Listen-Bestätigungsmail sowie auf Bestätigungs- und Ergebnisseiten. Leere Werte fallen auf das allgemeine Audience-Mail-Branding zurück. Das Logo ist bewusst öffentlich; private Angebotsdateien werden hiervon nicht berührt.

## Externe Einbettungen

Unter **Externe Einbettungen** wird ein Formular für eine andere Website angelegt:

1. internen Namen, aktive Liste und Sprache auswählen,
2. jeden **Erlaubten Ursprung** exakt als `https://domain.tld` ohne Pfad eintragen,
3. optional eine Rückkehrseite auf einem dieser Ursprünge angeben und speichern,
4. den vollständigen HTML-Code im Abschnitt **Auf der Website einbauen** kopieren.

Der Schlüssel wird beim Tippen aus dem Namen erzeugt und bleibt editierbar. Ein Ursprung darf weder Pfad noch Query oder Fragment enthalten; HTTP ist ausschließlich für `localhost` und Loopback-Adressen in der Entwicklung zulässig. Der öffentliche Schlüssel ist keine Geheiminformation: Entscheidend sind die serverseitige Zuordnung zur Liste, die genaue Origin-Prüfung und der verschlüsselte Formularkontext.

**Deaktivieren** sperrt neue Formularabrufe und Anmeldungen sofort. Bereits verschickte Double-Opt-in-Links bleiben bestätigbar, damit ein Redaktionsschalter keinen begonnenen Nachweis ungültig macht. Mehrere Einbettungen dürfen auf dieselbe Liste zeigen und behalten im Nachweis ihren eigenen Schlüssel und Quellpfad.

Die Standardaktion **Bestätigte Kontakte als CSV exportieren** streamt ausschließlich aktuell bestätigte Abonnements genau dieser Liste mit Status, Anforderungs-, Bestätigungs- und Abmeldedaten, Herkunft, Sprache, Nachweisreferenzen und signiertem Abmeldelink. Ihr Dateiname endet auf `-confirmed.csv`. Die Datei ist UTF-8-kodiert; Zellen mit Tabellenkalkulations-Formelpräfixen werden entschärft. Die technische Spalte `_audience_email_formula_escaped` bewahrt dabei formelartig beginnende Adressen für einen späteren Audience-Abgleich eindeutig auf und sollte nicht entfernt werden.

Die gesonderte Aktion **Vollständige Prüfdatei exportieren** verlangt eine ausdrückliche Bestätigung und erzeugt eine auf `-complete.csv` endende Datei einschließlich ausstehender und abgemeldeter Abonnements. Diese Datei dient ausschließlich der Prüfung und darf nicht in ein Versandsystem importiert werden.

### Abmeldungen abgleichen

Die Listenaktion **Abmeldungen abgleichen** verarbeitet entweder eingefügte E-Mail-Adressen oder eine hochgeladene CSV-Datei mit ausgewählter E-Mail-Spalte. Quelle und Zweck des Abgleichs werden als Pflichtnotiz dokumentiert.

- **Diese Adressen abmelden:** Meldet ausschließlich die aufgeführten, derzeit bestätigten Abonnements dieser Liste ab.
- **Nur diese behalten, alle anderen abmelden:** Behält die aufgeführten Adressen und meldet alle anderen bestätigten Abonnements ab, die bis einschließlich des gewählten Stichtags bestätigt wurden. Spätere Bestätigungen bleiben geschützt.

Zuerst erscheint immer eine Vorschau mit gültigen, doppelten, ungültigen, leeren, bekannten und unbekannten Adressen sowie der tatsächlichen Zahl geplanter Abmeldungen. Bis zur ausdrücklichen Bestätigung ändert sich nichts. Unbekannte Adressen werden nur gezählt und ignoriert. Der Abgleich löscht keine Kontakte; wiederholtes Ausführen erzeugt weder einen zweiten Statuswechsel noch einen zweiten Nachweis.

„Nur diese behalten“ lässt sich ohne mindestens eine gültige Adresse nicht ausführen. Würde dieser Modus mehr als die Hälfte aller aktuell bestätigten Abonnements der Liste abmelden, zeigt die Vorschau eine deutliche Warnung und verlangt eine zweite Bestätigung.

## Teilnehmer und Filter

Die Tabelle zeigt E-Mail-Adresse, Listen, Statuschips, Tags, Herkunft und Zeitpunkte. Die gemeinsamen Abonnementfilter umfassen Liste, Status, Tag, Herkunftsseiten-ID sowie den Zeitraum der Anforderung. Alle ausgewählten Kriterien müssen auf dasselbe Abonnement passen. Die E-Mail-Suche kann zusätzlich genutzt werden.

Herkunftsseiten werden bei Anzeige über das konfigurierte Page-Modell einschließlich archivierter Seiten aufgelöst. Die gespeicherte ID wird nie wegen einer Seitenlöschung geändert. Existiert die Seite nicht mehr, zeigt die Oberfläche „Seite gelöscht“ und die dauerhaft gespeicherte Herkunfts-URL. Ohne ursprünglich gespeicherte Seiten-ID erscheint „Keine Seite“.

## Aktionen

- **Abmelden:** Das betreffende Abonnement auswählen und bestätigen. Statuswechsel und Admin-Aktion werden mit IP, User-Agent, Zeitpunkt und Akteur protokolliert.
- **Endgültig löschen:** Die Bestätigung im Dialog löscht den Teilnehmer samt sämtlichen Abonnements und Ereignissen unwiederbringlich. Das Domain-Event `ContactDeleted` wird ausgelöst. Der entfernte Nachweis wird nicht in einer separaten Kopie aufbewahrt.
- **Gefilterte CSV exportieren:** Berücksichtigt E-Mail-Suche und Abonnementfilter. Pro passendem Abonnement entsteht eine Zeile mit Adresse, Liste, Status, Tag, Herkunft und Zeitpunkten. Andere Abonnements derselben Adresse werden bei unpassenden Filtern nicht exportiert. Tabellenkalkulations-Formelpräfixe werden beim Export entschärft.
- **Einwilligungsnachweis:** Öffnet eine geschützte druckbare HTML-Ansicht; über den Browser drucken oder als PDF speichern. Die Detailansicht enthält ebenfalls die vollständige Ereignishistorie. Es wird keine PDF-Bibliothek benötigt.

Das Dashboard-Widget zählt Abonnements mit Anforderungszeitpunkt innerhalb der letzten 30 Tage, gruppiert nach Liste und aktuellem Tag. Wiederholte Requests sind nicht einzelne neue Teilnehmer; der aktuelle Anforderungszeitpunkt wird bei zulässiger erneuter Anforderung aktualisiert.

## Angebote

Die Angebotsverwaltung beginnt bewusst einfach. Im Leerzustand erklären drei Schritte Titel, Datei/Link und Testen/Veröffentlichen. **Neues Angebot** fragt nur drei Entscheidungen ab:

1. **Titel**,
2. **PDF / Datei** als privater Upload oder **Link (Seite oder Video)**,
3. eine Newsletter-Liste oder **Keine Liste – nur Datei verschicken**.

**Als Entwurf speichern** leitet Schlüssel, Zieltyp, Einwilligungsmodus und die siebentägige Standardlaufzeit automatisch ab und öffnet die Detailansicht. Gleichartige Schlüssel erhalten automatisch einen eindeutigen Suffix.

Angebote haben den sichtbaren Status **Entwurf** oder **Veröffentlicht**. Neue Angebote beginnen als Entwurf. Ihre automatische Seite liefert 404 und der durchgestrichene Link im Backend ist nicht kopierbar. **Veröffentlichen** schaltet den Link frei; **Zurück in den Entwurf** sperrt neue Anfragen sofort. Bereits gewährte Zugriffe bleiben bis zu ihrem Ablauf nutzbar.

Die Detailansicht zeigt links echte Vorschauen von Angebotsseite, Bestätigungs- und Auslieferungsmail sowie Dankeseite. Rechts folgen Link, Testlauf, Statusaktionen, **+ Neue Folge aus diesem Angebot**, optionale Textüberschreibungen und die eingeklappten Profieinstellungen. Vorschauen verwenden aktuelle Formwerte, die echten Templates und lösen keinen Versand aus.

Die drei Einwilligungsmodi sind:

- **Newsletter als Gegenleistung** (`list_required`): Eine neue oder abgemeldete Adresse muss die zugeordnete Liste bestätigen. Bereits bestätigte Listenmitglieder erhalten weitere Angebote dieser Liste direkt.
- **Newsletter optional anbieten** (`list_optional`): Die Ressource kann ohne Listenbeitritt angefordert werden; die Liste wird getrennt und ausdrücklich angeboten.
- **Nur ausliefern, keine Liste** (`no_list`): Das Angebot hat keine Liste und erteilt ausschließlich den Ressourcenzugriff.

Als Zieltypen stehen private Datei, internes Ziel und externer HTTPS-Link bereit. Private Dateien liegen ausschließlich auf der konfigurierten nicht öffentlichen Disk und werden über einen zeitlich begrenzten Zugriff gestreamt. Interne Ziele müssen relativ sein oder denselben Host wie `APP_URL` verwenden; das Ziel selbst wird durch Audience nicht zusätzlich geschützt. Zugriffsmails und wiederholte Job-Ausführung sind idempotent. Ein Zugriffslink kann bis zum Ablauf wiederholt benutzt werden; danach verlinkt die Ablaufseite nur dann auf eine erneute Anforderung, wenn das veröffentlichte Angebot erreichbar ist.

### Automatische Angebotsseiten und Einbettung

Veröffentlichte Angebote verwenden mit Liste `/{prefix}/{list}/{offer}`, ohne Liste `/{prefix}/{offer}`. Die automatische Angebotsseite ist standardmäßig indexierbar; **Suchmaschinen ausschließen** setzt `noindex,nofollow`. Das Kopierfeld zeigt die tatsächliche URL. Alternativ bindet `{{ leadmagnet:angebotsschluessel }}` dasselbe Formular über Core ein und die Nutzungsanzeige findet gespeicherte Einbettungen. Entwürfe werden weder öffentlich gerendert noch im Live-Tag-Picker angeboten.

Der optionale URL-Parameter `?quelle=` wird nur übernommen, wenn sein Wert in der Whitelist des Angebots steht und ein optional konfiguriertes globales Muster erfüllt. Freie Besucherwerte werden nicht als Ziel, Mapping oder interner Tag verwendet.

**Neue Folge aus diesem Angebot** übernimmt Liste, Einstellungen und Texte, fragt aber nur nach neuem Titel und neuer Datei beziehungsweise neuem Ziel. Die Folge erhält einen neuen Schlüssel und beginnt als Entwurf; Kontakte, Anfragen, Testläufe und Auslieferungen werden nie kopiert.

### Standardtexte und Testlauf

Unter **Standardtexte** werden deutsche und englische Vorgaben einmal zentral gepflegt: Angebotsseite, Bestätigung und E-Mails, Dankeseite sowie optional Absender, Logo, Logobreite, Akzent und Fußzeile. Leere Felder verwenden die neutralen Pakettexte. Ein Angebot überschreibt nur einzelne Texte; leere Angebotsfelder fallen weiterhin auf den aktuellen Standard zurück. Der Titel des Angebots bleibt immer die öffentliche Überschrift.

**Testlauf an mich senden** startet den echten Bestätigungs- und Auslieferungsweg an die E-Mail-Adresse des angemeldeten Backend-Kontos. Beide Mails tragen eine deutliche Testkennzeichnung. Der Testlauf besitzt eigene kurzlebige, nur gehasht gespeicherte Tokens und erzeugt keine Kontakte, Listenanmeldungen, Angebotsanfragen, Zugriffsfreigaben, Auslieferungsstatistik oder Exportzeilen. Private Dateien werden tatsächlich über den geschützten Testzugriff geladen; interne Ziele werden wie konfiguriert geöffnet und externe Parameter ausschließlich mit synthetischen Werten aufgebaut. Bei konfigurierter `audience.queue` braucht auch der Testlauf einen Worker.

### Externe Angebote

Beim Zieltyp „Externer HTTPS-Link“ ist der anonyme Modus der sichere Standard und verändert die Ziel-URL nicht. Der Modus mit Parametern bietet ausschließlich die dokumentierten Wertquellen an. Ziel und Mapping stammen aus dem Angebotseditor; Besucherparameter können sie nicht überschreiben.

E-Mail-Mapping wird nur bei freigeschaltetem Config-Flag und erlaubendem Gate angeboten. Das Formular zeigt dann dauerhaft eine Datenschutzwarnung und verlangt eine Bestätigung. Vorschau und Testmail verwenden synthetische Identitäten. Einzelheiten und die Betriebsgrenzen beschreibt [Externe Weiterleitungen](external-links.md).

Wird `audience.allow_personal_data_in_urls` später deaktiviert, bleibt ein gespeichertes E-Mail-Mapping gesperrt: Der öffentliche Zugriff liefert 404 und Liste sowie Bearbeitungsformular zeigen eine Warnung, bis das Mapping entfernt oder die Konfiguration bewusst reaktiviert wurde.

### Zustellung und Fehlersuche

Unter „Auslieferungen“ sind Status, Versuchszahl und knappe Fehlerzusammenfassung sichtbar. Erneute Queue-Versuche verwenden dieselbe Auslieferung und senden einen bereits erfolgreichen Datensatz nicht erneut. Testmails und Vorschauen verwenden ausschließlich synthetische Kontakt-, Anfrage- und Herkunftswerte.

- Keine Bestätigungs- oder Auslieferungsmail: Standard-Mailer, `audience.mailer`, Queue-Verbindung und laufenden Worker prüfen.
- Private Datei nicht erreichbar: `audience.private_disk`, private Sichtbarkeit, Dateipfad und Storage-Rechte prüfen.
- Automatische Seite 404: Angebot muss veröffentlicht und bei listenbezogenen Angeboten auch die Liste aktiv sein.
- Quelle fehlt: Angebots-Whitelist, `source_parameter` und optionales `source_pattern` prüfen.
- Externer Zugriff 404: HTTPS-Ziel, Mapping, Pflichtbestätigung und bei E-Mail-Mapping Config-Flag plus Gate prüfen.

Exportdateien und Ausdrucke enthalten personenbezogene Daten und sind vom Betreiber passend zu verwalten. Zugriff auf Ressourcen und Nachweise setzt den dokumentierten Core-Zugang voraus.
