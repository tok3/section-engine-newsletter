# Audience – Editor UX Prototype (Revision 2.1 reference)

Approved by Tobias on 2026-11-19 as a click prototype (claude.ai design canvas,
not accessible to agents). This file is the binding textual reference of that
prototype: **structure, order, labels and behaviour** – not the visual style.
Backend screens use normal Filament components and styling; public pages follow
the site theme. German labels are the source of truth.

Copy rule for all default texts: neutral wording wherever possible
("E-Mail-Adresse eintragen", "Jetzt anfordern", "Download starten",
"Vielen Dank!"); only where an address form is unavoidable use "du".
(The prototype still shows "Sie" in previews – ignore that.)

## Navigation (group "Kontakte & Angebote")

Angebote · Listen · Kontakte · Standardtexte

## Screen 1 – Angebote, empty state

- H1 "Angebote".
- One centered card: H2 "Noch kein Angebot"; one sentence: an offer is its own
  page with a link (e.g. for a PDF under a YouTube video); visitors enter their
  email address and receive the file.
- Three small step tiles in a row: "1 Titel – Wie heißt das Angebot?",
  "2 Datei oder Link – Was bekommen Besucher?",
  "3 Testen & veröffentlichen – Link kopieren, fertig."
- Primary button "Erstes Angebot anlegen".

## Screen 2 – Angebote, list

- H1 "Angebote" + primary button "Neues Angebot" (right).
- Table: Angebot (title) · Liste · Status badge (Entwurf = amber,
  Veröffentlicht = green) · Anfragen ("–" in draft, else "N · M bestätigt") ·
  button "Öffnen".

## Screen 3 – Neues Angebot (one card, three fields only)

- Back link "← Angebote", H1 "Neues Angebot", subline: three entries suffice;
  texts and settings come from Standardtexte and can be changed later.
- **1 · Titel** – text input; help: shown as page heading and in emails.
- **2 · Was bekommen Besucher?** – two toggle buttons "PDF / Datei" and
  "Link (Seite oder Video)".
  - File: drop zone "PDF hierher ziehen oder auswählen"; after upload shows
    "✓ name.pdf (size) · ersetzen".
  - Link: URL input.
  - Help: file is stored privately; only confirmed visitors get a download link.
- **3 · Für welche Newsletter-Liste?** – select with the lists plus
  "Keine Liste – nur Datei verschicken". Help: requesting the PDF subscribes to
  this list; the form says so clearly.
- Buttons: primary "Als Entwurf speichern" → Screen 4; "Abbrechen".
- Derived automatically, never asked here: key, delivery type, consent mode
  (list chosen → list_required, none → no_list), access lifetime (7 days).

## Screen 4 – Angebot detail

Header: back link, H1 = title, status badge, subline "Liste: … · PDF: …".

Two columns (main wide, aside ~300px; stacks on mobile):

**Main – "Vorschau – so sehen es Ihre Besucher"** with tabs:
1. Angebotsseite – site header, centered narrow form: H1 title, intro, email
   field, consent checkbox naming the list, button.
2. Bestätigungsmail – subject, logo, text naming offer + list, button
   "Bestätigen und … erhalten", ignore-hint.
3. Auslieferungsmail – subject, logo, thanks, button "… herunterladen",
   validity note (link valid 7 days, then request again).
4. Dankeseite – site header, centered: "Vielen Dank!", "Download startet
   automatisch", button "… herunterladen", link "Zur Startseite".
Previews render the real templates with current texts; no mail is sent.

**Aside (top to bottom):**
1. "Link zum Teilen" – path shown; in draft struck through with hint "Im Entwurf
   ist der Link noch nicht erreichbar. Testen Sie zuerst, dann veröffentlichen.";
   when published: button "Link kopieren" (→ "✓ Link kopiert").
2. "Testen" – one sentence; button "Testlauf an mich senden" → status line
   "Testmail ist unterwegs. Testanfragen zählen nicht in der Statistik."
3. "Status" – draft: primary "Veröffentlichen"; published: text "Der Link ist
   öffentlich erreichbar." + button "Zurück in den Entwurf". Below always:
   text link "+ Neue Folge aus diesem Angebot".
4. Collapsed "Texte anpassen" (right hint "Standardtexte aktiv"): note "Leer
   lassen = Standardtext"; optional overrides (intro, button text, …) with
   placeholders showing the default; preview updates.
5. Collapsed "Erweitert" (hint "für Profis"): consent mode, link validity,
   allowed ?quelle= values, exclude from search engines, key + tag for
   embedding, redirect with parameters.

## Screen 5 – Standardtexte

- H1 "Standardtexte", subline: set up once, applies to all offers, each offer
  can override single texts.
- Left card: "Angebotsseite" (Einleitung, Button-Text), "E-Mails" (subjects and
  texts of confirmation and delivery mail; placeholder {Titel} explained),
  "Absender & Logo" (logo upload, used at the top of all mails), plus
  Dankeseite texts.
- Right card: live "Vorschau" of the offer page with the current defaults.
