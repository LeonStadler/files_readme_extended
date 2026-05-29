# files_readme_extended

Nextcloud app that renders configurable markdown header and footer zones in the files list.

## Features

- Separate configurable basenames for header and footer files
- Ordered basename priority (top entry wins), including hidden variants like `.HEADER.md`
- Empty-by-default basename configuration on fresh install
- Native admin settings for workspace visibility, editability, and zone heights
- Private mode with Nextcloud Text integration (focus toolbar parity), public mode with markdown preview fallback
- NC31+ DOM mount strategy with conditional rendering and cleanup on folder/list changes

## Development

```bash
npm install
npm run lint
npm run build
```
