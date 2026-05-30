# Template-Variablen

## Prinzip

Markdown-Inhalte werden vor dem Rendern durch einen Variablenresolver verarbeitet:

- Syntax: `{{variable.key}}`
- Unbekannte Variablen bleiben unveraendert

## Verfuegbare Variablen

- `{{folder.name}}`
- `{{folder.path}}`
- `{{date.iso}}`
- `{{date.local}}`
- `{{date.de}}`
- `{{date.year}}`
- `{{date.format:YYYY-MM-DD}}` (unterstuetzte Tokens: `YYYY`, `YY`, `MM`, `M`, `DD`, `D`, `HH`, `mm`, `ss`)
- `{{user.current.username}}`
- `{{user.current.displayName}}`
- `{{user.creator.username}}`
- `{{user.creator.displayName}}`
- `{{nc.name}}`
- `{{nc.url}}`
- `{{nc.slogan}}`
- `{{nc.imprintUrl}}`
- `{{nc.privacyUrl}}`
- `{{nc.logoUrl}}`

## Datenquellen

- **render_context (Backend)**:
  - Nextcloud-Metadaten (`nc.*`)
  - aktueller User (`user.current.*`)
- **Dateikontext (Frontend)**:
  - Ordnerpfad/-name
  - Datei-Owner fuer `user.creator.*`
- **Runtime-Fallbacks**:
  - `window.location.origin` fuer `nc.url`
  - Theming-Informationen fuer Name/Slogan

## Konsistenz

Die gleiche Utility wird verwendet in:

- Files-Rendering
- Admin-Preview
- Variablen-Beispieltabelle in den Settings

Dadurch bleibt die Aufloesung in allen UIs identisch.
