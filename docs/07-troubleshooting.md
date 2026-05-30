# Troubleshooting

## 500er auf Admin-Seite / Basename-Endpoints

Moegliche Ursachen:
- alte PHP-Datei im Opcode-Cache
- App-Code nicht vollstaendig in Container synchronisiert

Loesung:
1. App-Dateien neu deployen
2. Nextcloud-/PHP-Container neu starten
3. Optional `occ upgrade` ausfuehren

## "Aktualisierung erforderlich" in Nextcloud

Loesung:

```bash
docker exec -u www-data <nextcloud-container> php /var/www/html/occ upgrade
```

## Save sichtbar, aber collapsed Preview zeigt alten Inhalt

Sollte mit aktuellem Stand behoben sein. Falls erneut sichtbar:
- pruefen, ob aktuelle JS-Bundles deployed sind (`js/*`)
- Browser-Hard-Reload
- sicherstellen, dass `request-refresh` Fluss nicht durch Fremdcode gebrochen ist

## `nc.url` zeigt `localhost` statt echter URL

- Pruefen, ob Backend `render_context` korrekt gesetzt ist
- Runtime-Fallback pruefen (`window.location.origin`)
- Reverse-Proxy/Host-Konfiguration von Nextcloud validieren

## Plain-Text wird als externer Link gerendert (`HEADER.md`)

Sollte behoben sein (`linkify: false`).

Falls weiterhin sichtbar:
- veraltetes JS im Browser-Cache
- alte Bundles im App-Verzeichnis
- Hard-Reload + Asset-Versionsstand pruefen

## Duplicate-/IgnoreCase-Warnungen nicht sichtbar

- Pruefen, ob `templates/Filelist.php` die Message-Container enthaelt:
  - `frx-fileslist-message-header`
  - `frx-fileslist-message-footer`
- Pruefen, ob `src/config.js` Bundle aktuell deployed ist
- In Admin-Seite testen (nicht nur Files-Ansicht)
