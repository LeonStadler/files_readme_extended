# files_readme_extended

Nextcloud app that renders configurable markdown header and footer zones in the files list.

## Documentation

Complete project documentation is available in [`docs/`](./docs/README.md).

## Features

- Separate configurable basenames for header and footer files
- Ordered basename priority (top entry wins), including optional hidden and case-insensitive matching per basename
- Per-zone basename display mode: render only highest-priority match (default) or all matching basenames
- Empty-by-default basename configuration on fresh install
- Native admin settings for workspace visibility, editability, zone heights, per-zone fade overlay, and header priority mode
- Header priority matrix with deterministic behavior: `custom_first`, `native_first`, and `show_both` plus explicit `show_both` order
- Global footer modes: override all, subtree-only, or fallback-if-missing with markdown content from settings
- Multi-folder subtree targeting for global footer (`global_footer_root_paths`) with optional folder picker in settings
- Collapsible global-footer preview in settings with live (debounced) rendering
- Collapsible template variable reference in settings with dynamic runtime examples
- Template variables using `{{...}}` (folder, users, date formats, Nextcloud branding URLs) with shared resolver across files view and admin settings
- Immediate save-sync for header/footer: leaving editor focus refreshes collapsed preview without page reload
- Duplicate basename and ignore-case conflict warnings directly in admin settings (API-validated + inline feedback)
- Plain text like `HEADER.md` / `test.md` no longer autolinks; only explicit markdown links are rendered as links
- Private mode with Nextcloud Text integration (focus toolbar parity), public mode with markdown preview fallback
- NC31+ DOM mount strategy with conditional rendering and cleanup on folder/list changes

## Development

```bash
npm install
npm run lint
npm run build
```
