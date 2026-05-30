# Installation und Build

## Voraussetzungen

- Nextcloud-Instanz mit aktiviertem Custom-App-Verzeichnis
- Node.js und npm passend zu `package.json` Engines
- Schreibrechte auf App-Verzeichnis

## Lokaler Entwicklungsablauf

```bash
npm install
npm run lint
npm run stylelint
npm run build
```

## Deployment in Nextcloud

1. App-Code nach `custom_apps/files_readme_extended` kopieren.
2. Build-Assets (`js/*`) muessen aktuell sein.
3. App in Nextcloud aktivieren/aktualisieren.
4. Bei Backend-Aenderungen ggf. Container/Php-FPM neu starten, damit alter Opcode-Cache verworfen wird.

## Upgrade ausfuehren (wenn Nextcloud blockiert)

Falls Nextcloud nach App-Update "Aktualisierung erforderlich" zeigt:

```bash
docker exec -u www-data <nextcloud-container> php /var/www/html/occ upgrade
```

Danach normal im Browser weiterarbeiten.

## Minimaler Smoke-Check nach Deployment

- Admin-Seite laedt ohne 500er
- Header/Footer erscheinen nur, wenn Basenames konfiguriert sind
- Editieren startet nicht automatisch, sondern erst bei Interaktion
- Save -> collapse zeigt sofort neue Version ohne Reload
- Plain-Text wie `HEADER.md` wird nicht als externer Link behandelt
