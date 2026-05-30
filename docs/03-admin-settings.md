# Admin Settings

## Header-Zone

- **Allow editing with Nextcloud Text app**
  - Aktiviert/deaktiviert Editor fuer Header
- **Collapsed height / Focused height**
  - CSS-Groessenwerte (`px`, `vh`, `%`, `rem`, `em`, `calc(...)`)
- **Show fade overlay when header is collapsed**
  - Verlauf bei collapsed Zustand
- **Basename display mode**
  - `highest_only`: nur hoechste Prioritaet
  - `show_all`: alle passenden Basenames in Reihenfolge
- **Header basenames**
  - Sortierbar per Up/Down
  - `Allow hidden (.basename.md)` pro Eintrag
  - `Ignore case (HEADER == header)` pro Eintrag

## Footer-Zone

Gleiche Einstellungen wie Header-Zone, separat konfigurierbar.

## Native Workspace Verhalten

- **Hide native folder description when header markdown file is rendered by this app**
  - Steuert, ob native Nextcloud-Beschreibung unterdrueckt wird
- **Header priority mode**
  - `custom_first`
  - `native_first`
  - `show_both`
- **Show-both order**
  - `custom_above` oder `native_above`

## Global Footer

- **When to apply global footer**
  - `disabled`
  - `override_all`
  - `if_missing`
- **Where to apply global footer**
  - `global` (ueberall)
  - `subtree` (mehrere Root-Pfade)
  - `folder` (genau ein Ordnerpfad)
- **Subtree root folders**
  - Mehrere Root-Pfade moeglich (nur bei Scope `subtree`)
- **Folder path**
  - Genau ein Zielordner (nur bei Scope `folder`)
- **Global footer markdown**
  - Direkter Markdown-Text in den Settings
- **Show preview**
  - Auf-/zuklappbare Preview mit gleicher Variablenersetzung wie in der Files-Ansicht

## Validierung und Benutzerfeedback

- Duplicate Basenames werden geblockt
- IgnoreCase-Konflikte werden serverseitig aufgeloest, indem case-Varianten zusammengefuehrt werden
- Feedback erfolgt per Toast-Notification
