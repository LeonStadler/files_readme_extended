# API und Konfiguration

## REST-Endpunkte

Basis: `/apps/files_readme_extended`

- `GET /config`
  - komplette aktuelle Konfiguration (nur Admin-Session, nicht oeffentlich)
- `POST /config`
  - generischer Config-Write (`key`, `value`)
- `POST /config/reset`
  - setzt alle Plugin-Einstellungen auf Install-Defaults zurueck (nur Admin)
- `PUT /config/filenames/{zone}/{file}`
  - Basename hinzufuegen
- `DELETE /config/filenames/{zone}/{file}`
  - Basename entfernen
- `PATCH /config/filenames/{zone}/{file}/move/{direction}`
  - Basename verschieben (`up`/`down`)
- `PATCH /config/filenames/{zone}/{file}/hidden/{allowHidden}`
  - `allowHidden` toggeln
- `PATCH /config/filenames/{zone}/{file}/ignorecase/{ignoreCase}`
  - `ignoreCase` toggeln

## Wichtige API-Fehlercodes

- `duplicate_basename` (409)
- `invalid`, `invalid_boolean`, `invalid_enum`, `invalid_height`, `invalid_path`

Hinweis: Case-Varianten werden beim Hinzufuegen und beim Aktivieren von `ignoreCase` serverseitig automatisch zusammengefuehrt (`merged: true`), statt mit `409` abgelehnt zu werden.

## Serverseitige Normalisierung

- Basenames werden serverseitig einheitlich normalisiert:
  - `trim`
  - fuehrende Punkte entfernen
  - Markdown-Dateiendungen entfernen (`md`, `markdown`)
  - nur `[a-zA-Z0-9._-]` erlauben
- Aufgeloest werden ausschliesslich `.md`- und `.markdown`-Dateien im Ordner.
- `global_footer_root_path` und `global_footer_root_paths` werden serverseitig normalisiert:
  - redundante Slashes werden reduziert
  - `.`-Segmente werden entfernt
  - `..`-Segmente sind ungueltig und werden mit `invalid_path` abgelehnt

## Persistente Config-Keys

- `fileslist_header`, `fileslist_footer`
- `disable_workspace`
- `header_editable`, `footer_editable`
- `header_collapsed_height`, `header_focused_height`
- `footer_collapsed_height`, `footer_focused_height`
- `show_fade_overlay` (Legacy)
- `header_show_fade_overlay`, `footer_show_fade_overlay`
- `header_priority_mode`
- `show_both_order`
- `header_basename_display_mode`, `footer_basename_display_mode`
- `global_footer_mode` (Legacy-Kompatibilitaet)
- `global_footer_apply_mode`
- `global_footer_scope_mode`
- `global_footer_scope_path` (Legacy, erster Eintrag)
- `global_footer_scope_paths` (Array als JSON, exakte Ordner bei Scope `folder`)
- `global_footer_root_paths` (Array als JSON)
- `global_footer_content`

## Defaults (relevant)

- `header_priority_mode = custom_first`
- `show_both_order = custom_above`
- `global_footer_apply_mode = disabled`
- `global_footer_scope_mode = global`
- `header/footer_basename_display_mode = highest_only`
- Heights: `30vh` / `50vh`
- keine vorbefuellten Basenames

## IgnoreCase-Merge-Semantik

- Aktivierst du `ignoreCase` bei einem Basename, werden bestehende Varianten (`test`, `TEST`, `TeSt`) serverseitig zu einem Eintrag zusammengefuehrt.
- Fuegst du einen neuen Basename hinzu, der nur in Gross-/Kleinschreibung zu einem bestehenden `ignoreCase=true` Eintrag abweicht, wird zusammengefuehrt statt dupliziert.
