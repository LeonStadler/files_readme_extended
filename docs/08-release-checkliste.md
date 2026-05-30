# Release-Checkliste

## 1) Qualitaetssicherung

- `npm run lint` erfolgreich
- `npm run stylelint` erfolgreich (oder nur bekannte Warnings)
- `npm run build` erfolgreich
- PHP-Syntaxcheck fuer geaenderte Backend-Dateien

## 2) Funktions-Smoke-Test

- Header:
  - Basename-Treffer korrekt
  - Editierbar nur wenn aktiviert
  - Save -> collapse zeigt neuen Inhalt sofort
- Footer:
  - analog zu Header
- Global Footer:
  - Modi `override_all`, `subtree`, `if_missing` pruefen
- Variablen:
  - dynamische Werte in Preview und Files-Ansicht konsistent
- Validierungen:
  - Duplicate Basename Warnung
  - IgnoreCase-Konfliktwarnung
- Markdown Rendering:
  - Plain-Text `HEADER.md` nicht autolinken
  - echte Markdown-Links korrekt anklickbar

## 3) Dokumentation

- `CHANGELOG.md` aktualisiert (mit Datum, Dateien, Wirkung)
- `README.md` aktualisiert
- `docs/*` auf aktuellem Stand

## 4) Versionierung

- `package.json` Version korrekt
- `appinfo/info.xml` Version korrekt
- ggf. App-Upgrade (`occ upgrade`) nach Deployment

## 5) Deployment

- Vollstaendigen App-Ordner deployen (inkl. `js/*`)
- Nextcloud/PHP-Container neu starten falls noetig
- Finalen Smoke-Test in Produktiv-Setup
