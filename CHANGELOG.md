# Changelog

## 0.4.0 - 2026-05-29

### Features

- 2026-05-29: Added robust post-save refresh flow for header/footer zones so collapsed markdown preview updates immediately after leaving editor focus, including cache-busting fetch parameter and explicit refresh event wiring (`src/components/EditableMarkdownZone.vue`, `src/view/ZoneView.vue`).
- 2026-05-29: Added central template-variable utility shared between files rendering and admin settings so variable replacements and examples use one DRY resolver (`src/utils/templateVariables.js`, `src/view/ZoneView.vue`, `src/config.js`).
- 2026-05-29: Reintroduced collapsible global-footer preview in admin settings with live debounced updates and template-variable rendering parity (`templates/Filelist.php`, `src/config.js`, `css/admin.css`).

### Fixes

- 2026-05-29: Fixed stale collapsed rendering caused by cache/object-reference timing by avoiding unnecessary editor reset on unchanged file node identity and forcing refresh on focus-out (`src/components/EditableMarkdownZone.vue`, `src/view/ZoneView.vue`).
- 2026-05-29: Fixed static hardcoded variable examples in admin settings; examples now resolve from real runtime context (`templates/Filelist.php`, `src/config.js`, `lib/Settings/Admin/Filelist.php`, `lib/Services/RenderContextService.php`).
- 2026-05-30: Fixed basename validation UX by adding explicit duplicate and ignore-case conflict handling in API and persistent per-zone admin warnings (`lib/Controller/ConfigController.php`, `src/config.js`, `templates/Filelist.php`, `css/admin.css`).
- 2026-05-30: Fixed false autolinking of plain text like `HEADER.md`/`test.md` by disabling markdown-it fuzzy linkification in files rendering and admin preview (`src/components/MarkdownEngine.vue`, `src/config.js`).

### Docs

- 2026-05-29: Updated README with immediate save-sync behavior, restored global-footer preview behavior, and dynamic variable examples (`README.md`).

### Chore

- 2026-05-29: Extracted shared backend render-context builder service and reused it in listener + admin settings to keep context schema consistent (`lib/Services/RenderContextService.php`, `lib/Listeners/LoadAdditionalScriptsListener.php`, `lib/Settings/Admin/Filelist.php`).

## 0.3.0 - 2026-05-29

### Features

- 2026-05-29: Added per-zone basename rendering mode (`highest_only` or `show_all`) so header and footer can render only the top-priority match by default or all matching basenames in priority order (`templates/Filelist.php`, `src/config.js`, `src/view/ZoneView.vue`, `src/utils/fileSelection.js`, `lib/Services/Config.php`, `lib/Controller/ConfigController.php`).
- 2026-05-29: Added per-basename case-insensitive matching option (`ignoreCase`) with deterministic fallback (exact-case candidate preferred, then lexical tie-breaker), including admin toggle and backend endpoint (`templates/Filelist.php`, `src/config.js`, `src/utils/fileSelection.js`, `appinfo/routes.php`, `lib/Services/Config.php`, `lib/Controller/ConfigController.php`).
- 2026-05-29: Expanded template variable docs in settings into collapsible, explained entries with example outputs (`templates/Filelist.php`, `css/admin.css`).

### Fixes

- 2026-05-29: Removed dedicated global-footer live-preview panel from settings to keep editing focused on inline rendering behavior in file list zones (`templates/Filelist.php`, `src/config.js`).
- 2026-05-29: Improved template context fallback for user and Nextcloud metadata (`current`/`creator` fields and runtime URL/name resolution) to reduce misleading `localhost`/generic values (`src/view/ZoneView.vue`, `lib/Listeners/LoadAdditionalScriptsListener.php`, `src/main.js`, `src/public.js`).

### Docs

- 2026-05-29: Updated README with basename display mode, case-insensitive basename matching, and collapsible template variable documentation behavior (`README.md`).

## 0.2.0 - 2026-05-29

### Features

- 2026-05-29: Added explicit `show_both_order` behavior for header priority mode so `show_both` can render either custom-above-native or native-above-custom (`templates/Filelist.php`, `src/config.js`, `src/mount/domMount.js`, `lib/Services/Config.php`, `lib/Controller/ConfigController.php`).
- 2026-05-29: Added multi-folder subtree targeting for global footer via `global_footer_root_paths` with migration from legacy single-path config (`templates/Filelist.php`, `src/config.js`, `src/view/ZoneView.vue`, `lib/Services/Config.php`, `lib/Controller/ConfigController.php`).
- 2026-05-29: Added global footer markdown live preview in admin settings for faster authoring (`templates/Filelist.php`, `src/config.js`, `css/admin.css`).

### Fixes

- 2026-05-29: Fixed header priority runtime matrix so `custom_first` shows only custom (when both exist), `native_first` suppresses custom when native exists, and `show_both` keeps both visible in selected order (`src/mount/domMount.js`, `src/utils/nativeWorkspace.js`).
- 2026-05-29: Fixed settings visibility logic to hide irrelevant controls when native description is hidden and when global footer mode does not need subtree/content inputs (`templates/Filelist.php`, `src/config.js`, `css/admin.css`).
- 2026-05-29: Fixed zone height handling in preview/loading/editor states so collapsed/focused heights are applied consistently for header and footer (`src/components/EditableMarkdownZone.vue`, `src/styles/richWorkspace.scss`, `src/main.js`, `src/public.js`).
- 2026-05-29: Fixed fade overlay control by splitting it per zone (`header_show_fade_overlay`, `footer_show_fade_overlay`) including backward-compatible migration from legacy global fade config (`templates/Filelist.php`, `src/config.js`, `src/view/ZoneView.vue`, `lib/Services/Config.php`, `lib/Controller/ConfigController.php`).
- 2026-05-29: Fixed template variable context resolution so `nc.url` prefers request/runtime host and creator/current user values use richer node and initial-state fallbacks (`lib/Listeners/LoadAdditionalScriptsListener.php`, `src/view/ZoneView.vue`).

### Docs

- 2026-05-29: Updated README with header priority matrix, show-both ordering, per-zone fade settings, and global footer multi-subtree configuration (`README.md`).

## 0.1.2 - 2026-05-29

### Features

- 2026-05-29: Added per-basename hidden file support (`allowHidden`) with admin toggle and backend endpoint, so dot-prefixed markdown matching can be controlled per entry (`templates/Filelist.php`, `src/config.js`, `src/utils/fileSelection.js`, `lib/Controller/ConfigController.php`, `lib/Services/Config.php`, `appinfo/routes.php`).
- 2026-05-29: Added global footer system with three modes (`override_all`, `subtree`, `if_missing`) and markdown content managed directly in settings (`templates/Filelist.php`, `src/config.js`, `lib/Controller/ConfigController.php`, `lib/Services/Config.php`, `src/view/ZoneView.vue`).
- 2026-05-29: Added `{{...}}` template variables for folder, users, date formats, and Nextcloud branding metadata (`src/view/ZoneView.vue`, `lib/Listeners/LoadAdditionalScriptsListener.php`, `lib/Listeners/LoadAdditionalPublicScriptsListener.php`).

### Fixes

- 2026-05-29: Fixed editor interaction to avoid immediate editing on page load; editing now starts on explicit click and toolbar visibility follows focus state (`src/components/EditableMarkdownZone.vue`).
- 2026-05-29: Fixed readonly/editable height consistency and made fade overlay configurable via settings (`src/components/EditableMarkdownZone.vue`, `src/styles/richWorkspace.scss`, `templates/Filelist.php`, `src/config.js`, `lib/Services/Config.php`, `lib/Controller/ConfigController.php`).
- 2026-05-29: Fixed header rendering priority behavior by introducing configurable header priority mode with default `custom_first` (`templates/Filelist.php`, `src/config.js`, `src/mount/domMount.js`, `src/utils/nativeWorkspace.js`, `lib/Services/Config.php`, `lib/Controller/ConfigController.php`).

### Docs

- 2026-05-29: Updated README feature list to document hidden basenames, global footer modes, and `{{...}}` variables (`README.md`).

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
