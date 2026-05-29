# Changelog

## 0.1.1 - 2026-05-29

### Fixes

- 2026-05-29: Fixed empty header/footer boxes by replacing always-on mounts with conditional DOM mounts and `destroyZone` fallback when no elected markdown file exists (`src/mount/domMount.js`, `src/view/ZoneView.vue`, `src/main.js`, `src/public.js`).
- 2026-05-29: Fixed native workspace parity for NC31 by porting Rich Workspace behavior and Text toolbar visibility on focus (`src/components/EditableMarkdownZone.vue`, `src/styles/richWorkspace.scss`, `src/utils/textEditor.js`).
- 2026-05-29: Fixed default install behavior so no basename is preconfigured and zones stay hidden until explicitly configured (`lib/Services/Config.php`).

### Features

- 2026-05-29: Added basename ordering controls (up/down) with server-side reorder endpoint so top entries have higher priority and conflict resolution is deterministic (`lib/Controller/ConfigController.php`, `appinfo/routes.php`, `templates/Filelist.php`, `src/config.js`).
- 2026-05-29: Added admin-side validation feedback for add/delete/move actions and live list state updates, including button disable states at list boundaries (`src/config.js`, `css/admin.css`).

### Docs

- 2026-05-29: Updated project feature description to document ordered basename priority and empty-by-default configuration behavior (`README.md`).

### Chore

- 2026-05-29: Removed obsolete mount implementation files replaced by native DOM mount flow (`src/services/mountService.js`, `src/view/WorkspaceZone.vue`).

## 0.1.0 - 2026-05-28

### Features

- Created new standalone Nextcloud app skeleton in `files_readme_extended` with app bootstrap, routes, listeners, config service/controller, and admin settings integration.
- Implemented native files-list header/footer rendering with modular mount architecture (`locateTargets`, `mountOrUpdateZone`, `cleanupOrphans`, native workspace visibility sync).
- Added private/public frontend entries with Text app integration, focus-aware editor behavior, and markdown preview fallback.

### Chore

- Added build and lint toolchain (`webpack.js`, Babel, ESLint, Stylelint, package scripts).
- Added initial documentation and app stylesheet structure for admin and workspace UI.
