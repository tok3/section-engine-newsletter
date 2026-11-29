# Section Engine Audience – Arbeitsregeln

- Dieses Repository enthält ausschließlich `tok3/section-engine-audience` (Namespace `Tok3\SectionEngineAudience`). Section Engine Core und Section Engine Editorial werden hier nicht geändert.
- Das Paket dockt ausschließlich über die dokumentierten Core-Schnittstellen an (Live Tag Provider, `LiveTokenRenderContext`, `LiveTagUsageFinder`, `SectionEngineAccess`). Fehlt eine Schnittstelle: stoppen und `BLOCKED_BY_CORE_SEAM: <beschreibung>` melden, nichts im Core oder per Workaround nachbauen.
- Audience verwaltet Kontakte, Listen und editorgeführte Angebote mit transaktionaler Zustellung. Kampagnen, Massenversand und Marketing-Automation bleiben außerhalb des Pakets.
- Einwilligungsnachweis ist Pflicht: Jeder Schritt (Anmeldung, Mail, Bestätigung, Abmeldung, Admin-Aktion) wird mit Zeitpunkt, voller IP und User-Agent unveränderlich protokolliert.
- Normale Installation ist Composer-first. Verbraucher brauchen keinen npm- oder Build-Schritt.
- Texte, Branding, URLs und Locales bleiben generisch und konfigurierbar. Keine Leibnizer-spezifischen Inhalte im Paket.
- Frontend-Formulare sind barrierefrei (Labels, Fehler per `aria-describedby`, Status per `aria-live`, Fokusführung) und funktionieren ohne JavaScript.
- Jede Produktionsänderung erhält zuerst einen fehlschlagenden Test. Vor jedem Commit laufen die relevanten Tests, vor Abschluss die vollständige Prüfmatrix.
- Ein Commit pro Plan-Task, Conventional Commits. Kein Push, kein Tag ohne ausdrückliche Anweisung.
- Ausschließlich im Haupt-Repository `/Users/tobias/Sites/section-engine-newsletter` arbeiten. Für dieses Projekt keine Git-Worktrees anlegen oder verwenden; der Repository-Ordnername `section-engine-newsletter` bleibt bewusst bestehen.
- Nach jedem abgeschlossenen Auftrag den Plan `docs/superpowers/plans/2026-11-18-section-engine-audience.md` aktualisieren: erledigte Punkte abhaken, neue Punkte ergänzen und eine kurze Notiz mit Datum und den zugehörigen Commits festhalten.
- Audience-Tabellen zeigen nur die wichtigsten Funktionen: höchstens eine direkte Icon-Aktion mit Tooltip, alles Weitere im `…`-Menü, auf der Detailseite oder als Bulk-Aktion. Aktionen heißen mit kurzen Verben oder werden als Icons mit Tooltip dargestellt; Erklärungen gehören in Hilfetexte, nicht in Tabellen. Bei 1280 px Breite darf keine Audience-Tabelle horizontal scrollen.
- Widerspricht der Plan dem Code oder einer Core-Schnittstelle: stoppen und melden, nicht improvisieren.
- Interne Planungsdokumente unter `docs/superpowers/**` werden nie in öffentliche Dokumentation übernommen.

## Arbeitsregeln für Agenten (verbindlich)

1. Maßgeblich ist GitHub (main/develop), kein lokaler Ordner. Alte Checkouts (z. B. *-ALT-NICHT-BENUTZEN, ~/Documents/ChatGPT/…) nie verwenden.
2. Vorab-Check vor jedem Auftrag: git fetch; Ordner, Branch, Commit, ahead/behind gegenüber origin und uncommittete Dateien melden. Liegt der Stand hinter origin oder gibt es fremde Änderungen: anhalten und fragen, nichts bauen.
3. Keine Worktrees. Kein stash/reset/clean/checkout über fremde Änderungen.
4. Auf Server nie direkt kopieren (kein rsync/scp von Projektdateien). Deploy nur per Git auf einen gepushten Commit.
5. Deploy nur, wenn git status auf dem Server vorher leer ist (außer .env, storage); nachher erneut prüfen. Sonst abbrechen und melden.
6. Abschluss jedes Auftrags mit „Wo ist es jetzt?“: committet / gepusht / in main / ausgerollt – jeweils mit Commit. Was nicht online ist, ausdrücklich als „noch nicht online“ nennen.
7. Release, Merge, Push und Deploy nur nach ausdrücklichem OK; vor Deploy fragen, ob gerade live geschrieben wird.
