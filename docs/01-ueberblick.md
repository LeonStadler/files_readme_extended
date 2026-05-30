# Ueberblick

## Zweck der App

`files_readme_extended` erweitert die Nextcloud-Dateiansicht um konfigurierbare Markdown-Zonen:

- **Header-Zone** oberhalb der Dateiliste
- **Footer-Zone** unterhalb der Dateiliste

Beide Zonen koennen aus lokalen Dateien (Basenames) oder aus globaler Konfiguration (Global Footer) befuellt werden.

## Kernfaehigkeiten

- Basename-gesteuerte Dateiauswahl fuer Header/Footer
- Priorisierte Reihenfolge von Basenames
- Optional versteckte Dateinamen (`.basename.md`) pro Basename
- Optional case-insensitive Matching pro Basename (`ignoreCase`)
- Pro Zone: entweder nur hoechste Prioritaet oder alle Treffer rendern
- Header-Prioritaet zwischen nativer Workspace-Beschreibung und Custom-Header
- Globale Footer-Strategien (`override_all`, `subtree`, `if_missing`)
- Template-Variablen (`{{folder.name}}`, `{{user.current.displayName}}`, `{{nc.url}}`, ...)
- Editieren per Nextcloud Text App (wenn aktiviert/verfuegbar)
- Stabiler Save-Sync: collapsed Preview aktualisiert sofort ohne Reload
- Keine falschen externen Links fuer Plain-Text wie `HEADER.md` oder `test.md`

## Laufzeitkontexte

- **Private Dateien-Ansicht**: volle Integration inkl. Text-Editor
- **Public Shares**: Markdown-Preview-Fallback ohne private Editor-Funktionen

## Kompatibilitaet

- Nextcloud `31` bis `33` (laut `appinfo/info.xml`)
- Node/NPM fuer Build-Prozess gem. `package.json`
