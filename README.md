# Nextcloud App Readme Extended

Nextcloud app that renders configurable markdown header and footer zones in the files list.

## Documentation

Complete project documentation is available in [`docs/`](./docs/README.md).

## Features

- Separate configurable basenames for header and footer files
- Ordered basename priority (top entry wins), including optional hidden and case-insensitive matching per basename
- Per-zone basename display mode: render only highest-priority match (default) or all matching basenames
- Install defaults include `Header` and `Footer` basenames (hidden + ignore-case enabled), and can be restored via admin reset
- Native admin settings for workspace visibility, editability, zone heights, per-zone fade overlay, and header priority mode
- Header priority matrix with deterministic behavior: `custom_first`, `native_first`, and `show_both` plus explicit `show_both` order
- Global footer behavior is split into two independent settings:
  - **When**: disabled, always override, only if missing
  - **Where**:
    - `global`: everywhere (default)
    - `subtree`: multiple root paths including subfolders via `global_footer_root_paths`
    - `folder`: **Specific folders** with multiple exact paths via `global_footer_scope_paths` (no subfolder inheritance)
- Admin danger zone includes a reset action (`POST /config/reset`) to restore installation defaults
- Multi-folder subtree targeting for global footer (`global_footer_root_paths`) with optional folder picker in settings
- Collapsible global-footer preview in settings with live (debounced) rendering
- Collapsible template variable reference in settings with dynamic runtime examples
- Template variables using `{{...}}` (folder, users, date formats, Nextcloud branding URLs) with shared resolver across files view and admin settings
- Template interpolation is markdown-safe by default (escaped meta-characters + stripped control chars)
- Markdown links are hardened by protocol allowlist (`http`, `https`, `mailto`) with unsafe schemes blocked
- Mermaid rendering follows a strict policy: enabled only in private mode, disabled in public-share rendering
- Unified JS path normalization resolves duplicate separators and `.`/`..` segments before matching/rendering logic
- Immediate save-sync for header/footer: leaving editor focus refreshes collapsed preview without page reload
- Duplicate basename and ignore-case conflict handling is API-validated with toast feedback
- Enabling `ignoreCase` now auto-merges existing case-variants (`TEST`, `test`, `TeSt`) into one canonical entry
- Plain text like `HEADER.md` / `test.md` no longer autolinks; only explicit markdown links are rendered as links
- Private mode with Nextcloud Text integration (focus toolbar parity), public mode with markdown preview fallback
- NC31+ DOM mount strategy with conditional rendering and cleanup on folder/list changes
- Native-first header mode now hides custom zone without destroy/remount to reduce flicker and state churn

## Development

```bash
npm install
npm run lint
npm run stylelint
npm run test:unit
npm run build
```

For release validation, use the checklist in [`docs/08-release-checkliste.md`](./docs/08-release-checkliste.md).
