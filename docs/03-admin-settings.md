# Admin Settings

## Defaults nach frischer Installation

- Native Workspace verstecken: **aus**
- Header priority mode: **custom_first** (Header first)
- Header: Editing **an**, Hoehen `30vh` / `50vh`, Fade **an**
- Header basenames: `Header` (hidden + ignore case)
- Footer: Editing **aus**, Hoehen `10vh` / `30vh`, Fade **aus**
- Footer basenames: `Footer` (hidden + ignore case)
- Global footer apply: **disabled**
- Global footer markdown (Vorlage): `Copyright {{date.year}} | [{{nc.name}}]({{nc.url}})`
- **Where to apply global footer** wird in der UI ausgeblendet, solange apply = `disabled`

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
  - `global` (ueberall, Standard)
  - `subtree` (mehrere Root-Pfade inkl. Unterordner)
  - `folder` (mehrere exakte Ordnerpfade, **ohne** Unterordner)
  - Wird nur angezeigt, wenn apply != `disabled`
- **Subtree root folders**
  - Mehrere Root-Pfade moeglich (nur bei Scope `subtree`; gilt auch in Unterordnern)
- **Specific folders**
  - Mehrere Zielordner (nur bei Scope `folder`; nur exakter Pfad-Match, keine Subfolder)
- **Global footer markdown**
  - Direkter Markdown-Text in den Settings
- **Show preview**
  - Auf-/zuklappbare Preview mit gleicher Variablenersetzung wie in der Files-Ansicht

## Einstellungen zuruecksetzen

- Button **Reset all settings to defaults** (Danger zone am Ende der Settings)
- Bestaetigungsdialog vor dem Zuruecksetzen
- Setzt alle Plugin-Keys auf Install-Defaults (inkl. Header/Footer-Basenames und Global-Footer-Markdown)

## Validierung und Benutzerfeedback

- Duplicate Basenames werden geblockt
- IgnoreCase-Konflikte werden serverseitig aufgeloest, indem case-Varianten zusammengefuehrt werden
- Feedback erfolgt per Toast-Notification
