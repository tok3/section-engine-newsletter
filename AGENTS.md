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
1. Nur in diesem Ordner arbeiten, nie in alten Checkouts (z. B. *-ALT-NICHT-BENUTZEN, ~/Documents/ChatGPT/…). Vorher `git fetch`: Liegt der Stand hinter GitHub, anhalten und fragen. Alles andere (fremde oder unversionierte Dateien) nur kurz melden, nicht anfassen und weiterarbeiten. Keine Worktrees.
2. Push, Merge, Release und Deploy nur nach ausdrücklichem OK. Deploy nur per Git auf einen gepushten Commit, nie Dateien direkt auf den Server kopieren (kein rsync/scp).
3. Abschluss jedes Auftrags mit „Wo ist es jetzt?“: lokal / gepusht / in main / online – jeweils mit Commit.
