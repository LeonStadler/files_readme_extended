# Rendering und Prioritaeten

## Basename-Auswahl

Die App evaluiert pro Zone (`header`/`footer`) die konfigurierte Basename-Liste von oben nach unten.

- Reihenfolge bestimmt Prioritaet
- Je Basename werden Kandidaten geprueft:
  - `basename.md`
  - `basename.markdown`
  - optional (wenn `allowHidden=true`):
    - `.basename.md`
    - `.basename.markdown`

## Case-Insensitive Verhalten (`ignoreCase`)

Wenn `ignoreCase=false`:
- exakter Dateiname muss passen

Wenn `ignoreCase=true`:
- Vergleich erfolgt case-insensitive
- Bei mehreren Treffern gewinnt:
  1. exakter Case-Treffer
  2. sonst lexikografisch kleinster Dateiname

## Basename Display Mode pro Zone

- `highest_only`
  - nur erster Treffer (nach Prioritaet)
- `show_all`
  - alle Treffer in Prioritaetsreihenfolge, zusammengefuehrt mit Trenner

## Header-Prioritaet gegen native Nextcloud-Beschreibung

- `custom_first`
  - Custom Header bevorzugt, native Beschreibung bei Konflikt nicht sichtbar
- `native_first`
  - Native Beschreibung bevorzugt, Custom Header bei Konflikt nicht sichtbar
- `show_both`
  - beide sichtbar, Reihenfolge ueber `show_both_order`

## Footer-Aufloesung

1. Lokale Footer-Datei(en) gemaess Basenames suchen
2. Scope pruefen (`global` / `subtree` / `folder`)
3. Apply-Regel anwenden:
   - `override_all`: global, sobald Scope passt
   - `if_missing`: global nur wenn Scope passt und kein lokaler Footer gefunden wurde
   - `disabled`: kein globaler Footer

## Save-/Refresh-Verhalten

- Beim Verlassen des Editors wird ein Refresh angefordert
- Dateifetch nutzt Cache-Buster
- Ergebnis: collapsed Preview ist sofort aktuell, kein Full-Reload noetig
