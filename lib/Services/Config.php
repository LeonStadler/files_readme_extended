<?php

declare(strict_types=1);

namespace OCA\FilesReadmeExtended\Services;

use OCP\IConfig;

class Config {
	public const DEFAULT_HEADER_COLLAPSED_HEIGHT = '30vh';
	public const DEFAULT_HEADER_FOCUSED_HEIGHT = '50vh';
	public const DEFAULT_FOOTER_COLLAPSED_HEIGHT = '10vh';
	public const DEFAULT_FOOTER_FOCUSED_HEIGHT = '30vh';
	public const DEFAULT_HEADER_PRIORITY_MODE = 'custom_first';
	public const DEFAULT_SHOW_BOTH_ORDER = 'custom_above';
	public const DEFAULT_GLOBAL_FOOTER_APPLY_MODE = 'disabled';
	public const DEFAULT_GLOBAL_FOOTER_SCOPE_MODE = 'global';
	public const DEFAULT_BASENAME_DISPLAY_MODE = 'highest_only';
	public const DEFAULT_GLOBAL_FOOTER_CONTENT = 'Copyright {{date.year}} | [{{nc.name}}]({{nc.url}})';

	/** @var array<int, array{name: string, allowHidden: bool, ignoreCase: bool}> */
	private const DEFAULT_HEADER_BASENAME_ENTRIES = [
		[
			'name' => 'Header',
			'allowHidden' => true,
			'ignoreCase' => true,
		],
	];

	/** @var array<int, array{name: string, allowHidden: bool, ignoreCase: bool}> */
	private const DEFAULT_FOOTER_BASENAME_ENTRIES = [
		[
			'name' => 'Footer',
			'allowHidden' => true,
			'ignoreCase' => true,
		],
	];

	private IConfig $config;
	private string $appName;

	public function __construct(IConfig $config, string $appName) {
		$this->config = $config;
		$this->appName = $appName;
		$this->setDefaults();
	}

	public function getAppValue(string $key): string {
		return $this->config->getAppValue($this->appName, $key);
	}

	public function setAppValue(string $key, string $value): void {
		$this->config->setAppValue($this->appName, $key, $value);
	}

	/**
	 * @return array<string, mixed>
	 */
	public function resetToInstallDefaults(): array {
		foreach ($this->buildInstallDefaultMap() as $key => $value) {
			$this->setAppValue($key, $value);
		}

		return $this->getAllAppValue();
	}

	/**
	 * @return array<string, string>
	 */
	private function buildInstallDefaultMap(): array {
		return [
			'disable_workspace' => 'false',
			'header_editable' => 'true',
			'footer_editable' => 'false',
			'header_collapsed_height' => self::DEFAULT_HEADER_COLLAPSED_HEIGHT,
			'header_focused_height' => self::DEFAULT_HEADER_FOCUSED_HEIGHT,
			'footer_collapsed_height' => self::DEFAULT_FOOTER_COLLAPSED_HEIGHT,
			'footer_focused_height' => self::DEFAULT_FOOTER_FOCUSED_HEIGHT,
			'show_fade_overlay' => 'true',
			'header_show_fade_overlay' => 'true',
			'footer_show_fade_overlay' => 'false',
			'header_priority_mode' => self::DEFAULT_HEADER_PRIORITY_MODE,
			'show_both_order' => self::DEFAULT_SHOW_BOTH_ORDER,
			'header_basename_display_mode' => self::DEFAULT_BASENAME_DISPLAY_MODE,
			'footer_basename_display_mode' => self::DEFAULT_BASENAME_DISPLAY_MODE,
			'global_footer_mode' => 'disabled',
			'global_footer_apply_mode' => self::DEFAULT_GLOBAL_FOOTER_APPLY_MODE,
			'global_footer_scope_mode' => self::DEFAULT_GLOBAL_FOOTER_SCOPE_MODE,
			'global_footer_scope_path' => '',
			'global_footer_scope_paths' => '[]',
			'global_footer_root_path' => '',
			'global_footer_root_paths' => '[]',
			'global_footer_content' => self::DEFAULT_GLOBAL_FOOTER_CONTENT,
			'fileslist_header' => json_encode(self::DEFAULT_HEADER_BASENAME_ENTRIES) ?: '[]',
			'fileslist_footer' => json_encode(self::DEFAULT_FOOTER_BASENAME_ENTRIES) ?: '[]',
		];
	}

	public function normalizeBasenameForConfig(string $value): string {
		$basename = trim($value);
		$basename = preg_replace('/\.(md|markdown|adoc|asciidoc|html?)$/i', '', $basename) ?? $basename;
		$basename = preg_replace('/^\.+/', '', $basename) ?? $basename;
		$basename = preg_replace('/[^a-zA-Z0-9._-]/', '', $basename) ?? '';
		return $basename;
	}

	public function normalizeFolderPathForConfig(string $value): string {
		$value = trim($value);
		if ($value === '') {
			return '';
		}
		if ($value[0] !== '/') {
			$value = '/' . $value;
		}
		$value = preg_replace('#/+#', '/', $value) ?? $value;
		$value = rtrim($value, '/');
		$value = $value === '' ? '/' : $value;

		$segments = explode('/', $value);
		$normalizedSegments = [];
		foreach ($segments as $segment) {
			if ($segment === '' || $segment === '.') {
				continue;
			}
			if ($segment === '..') {
				return '';
			}
			$normalizedSegments[] = $segment;
		}

		if (count($normalizedSegments) === 0) {
			return '/';
		}

		return '/' . implode('/', $normalizedSegments);
	}

	/**
	 * @return array<string, mixed>
	 */
	public function buildRuntimeConfigForView(bool $isPublic = false): array {
		$all = $this->getAllAppValue();
		$runtime = [
			'fileslist_header' => $all['fileslist_header'],
			'fileslist_footer' => $all['fileslist_footer'],
			'disable_workspace' => $all['disable_workspace'],
			'header_editable' => $all['header_editable'],
			'footer_editable' => $all['footer_editable'],
			'header_collapsed_height' => $all['header_collapsed_height'],
			'header_focused_height' => $all['header_focused_height'],
			'footer_collapsed_height' => $all['footer_collapsed_height'],
			'footer_focused_height' => $all['footer_focused_height'],
			'show_fade_overlay' => $all['show_fade_overlay'],
			'header_show_fade_overlay' => $all['header_show_fade_overlay'],
			'footer_show_fade_overlay' => $all['footer_show_fade_overlay'],
			'header_priority_mode' => $all['header_priority_mode'],
			'show_both_order' => $all['show_both_order'],
			'header_basename_display_mode' => $all['header_basename_display_mode'],
			'footer_basename_display_mode' => $all['footer_basename_display_mode'],
			'global_footer_mode' => $all['global_footer_mode'],
			'global_footer_apply_mode' => $all['global_footer_apply_mode'],
			'global_footer_scope_mode' => $all['global_footer_scope_mode'],
			'global_footer_scope_path' => $all['global_footer_scope_path'],
			'global_footer_scope_paths' => $all['global_footer_scope_paths'],
			'global_footer_root_path' => $all['global_footer_root_path'],
			'global_footer_root_paths' => $all['global_footer_root_paths'],
			'global_footer_content' => '',
		];

		if (!$isPublic && $all['global_footer_apply_mode'] !== 'disabled') {
			$runtime['global_footer_content'] = $all['global_footer_content'];
		}

		if ($isPublic) {
			$runtime['global_footer_mode'] = 'disabled';
			$runtime['global_footer_apply_mode'] = 'disabled';
			$runtime['global_footer_scope_mode'] = 'global';
			$runtime['global_footer_scope_path'] = '';
			$runtime['global_footer_scope_paths'] = [];
			$runtime['global_footer_root_path'] = '';
			$runtime['global_footer_root_paths'] = [];
			$runtime['global_footer_content'] = '';
		}

		return $runtime;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function getAllAppValue(): array {
		$headerEntries = $this->decodeBasenameEntries($this->getAppValue('fileslist_header'));
		$footerEntries = $this->decodeBasenameEntries($this->getAppValue('fileslist_footer'));
		$globalFooterRootPaths = $this->decodeFolderPathEntries($this->getAppValue('global_footer_root_paths'));
		$globalFooterRootPath = $globalFooterRootPaths[0] ?? '';
		$globalFooterScopePaths = $this->decodeFolderPathEntries($this->getAppValue('global_footer_scope_paths'));
		$legacyScopePath = $this->normalizeFolderPathForConfig($this->getAppValue('global_footer_scope_path'));
		if (count($globalFooterScopePaths) === 0 && $legacyScopePath !== '') {
			$globalFooterScopePaths = [$legacyScopePath];
		}
		$globalFooterScopePath = $globalFooterScopePaths[0] ?? '';

		return [
			'fileslist_header' => $headerEntries,
			'fileslist_footer' => $footerEntries,
			'disable_workspace' => $this->getAppValue('disable_workspace'),
			'header_editable' => $this->getAppValue('header_editable'),
			'footer_editable' => $this->getAppValue('footer_editable'),
			'header_collapsed_height' => $this->getAppValue('header_collapsed_height'),
			'header_focused_height' => $this->getAppValue('header_focused_height'),
			'footer_collapsed_height' => $this->getAppValue('footer_collapsed_height'),
			'footer_focused_height' => $this->getAppValue('footer_focused_height'),
			'show_fade_overlay' => $this->getAppValue('show_fade_overlay'),
			'header_show_fade_overlay' => $this->getAppValue('header_show_fade_overlay'),
			'footer_show_fade_overlay' => $this->getAppValue('footer_show_fade_overlay'),
			'header_priority_mode' => $this->getAppValue('header_priority_mode'),
			'show_both_order' => $this->getAppValue('show_both_order'),
			'header_basename_display_mode' => $this->getAppValue('header_basename_display_mode'),
			'footer_basename_display_mode' => $this->getAppValue('footer_basename_display_mode'),
			'global_footer_mode' => $this->deriveLegacyGlobalFooterMode(
				$this->getAppValue('global_footer_apply_mode'),
				$this->getAppValue('global_footer_scope_mode'),
			),
			'global_footer_apply_mode' => $this->getAppValue('global_footer_apply_mode'),
			'global_footer_scope_mode' => $this->getAppValue('global_footer_scope_mode'),
			'global_footer_scope_path' => $globalFooterScopePath,
			'global_footer_scope_paths' => $globalFooterScopePaths,
			'global_footer_root_path' => $globalFooterRootPath,
			'global_footer_root_paths' => $globalFooterRootPaths,
			'global_footer_content' => $this->getAppValue('global_footer_content'),
		];
	}

	private function setDefaults(): void {
		$current = [
			'disable_workspace' => $this->getAppValue('disable_workspace'),
			'header_editable' => $this->getAppValue('header_editable'),
			'footer_editable' => $this->getAppValue('footer_editable'),
			'header_collapsed_height' => $this->getAppValue('header_collapsed_height'),
			'header_focused_height' => $this->getAppValue('header_focused_height'),
			'footer_collapsed_height' => $this->getAppValue('footer_collapsed_height'),
			'footer_focused_height' => $this->getAppValue('footer_focused_height'),
			'show_fade_overlay' => $this->getAppValue('show_fade_overlay'),
			'header_show_fade_overlay' => $this->getAppValue('header_show_fade_overlay'),
			'footer_show_fade_overlay' => $this->getAppValue('footer_show_fade_overlay'),
			'header_priority_mode' => $this->getAppValue('header_priority_mode'),
			'show_both_order' => $this->getAppValue('show_both_order'),
			'header_basename_display_mode' => $this->getAppValue('header_basename_display_mode'),
			'footer_basename_display_mode' => $this->getAppValue('footer_basename_display_mode'),
			'global_footer_mode' => $this->getAppValue('global_footer_mode'),
			'global_footer_apply_mode' => $this->getAppValue('global_footer_apply_mode'),
			'global_footer_scope_mode' => $this->getAppValue('global_footer_scope_mode'),
			'global_footer_scope_path' => $this->getAppValue('global_footer_scope_path'),
			'global_footer_scope_paths' => $this->getAppValue('global_footer_scope_paths'),
			'global_footer_root_path' => $this->getAppValue('global_footer_root_path'),
			'global_footer_root_paths' => $this->getAppValue('global_footer_root_paths'),
			'global_footer_content' => $this->getAppValue('global_footer_content'),
			'fileslist_header' => $this->getAppValue('fileslist_header'),
			'fileslist_footer' => $this->getAppValue('fileslist_footer'),
		];

		$writes = [];

		$this->applyDefaultIfMissing($writes, $current, 'disable_workspace', 'false');
		$this->applyDefaultIfMissing($writes, $current, 'header_editable', 'true');
		$this->applyDefaultIfMissing($writes, $current, 'footer_editable', 'false');
		$this->applyDefaultIfMissing($writes, $current, 'header_collapsed_height', self::DEFAULT_HEADER_COLLAPSED_HEIGHT);
		$this->applyDefaultIfMissing($writes, $current, 'header_focused_height', self::DEFAULT_HEADER_FOCUSED_HEIGHT);
		$this->applyDefaultIfMissing($writes, $current, 'footer_collapsed_height', self::DEFAULT_FOOTER_COLLAPSED_HEIGHT);
		$this->applyDefaultIfMissing($writes, $current, 'footer_focused_height', self::DEFAULT_FOOTER_FOCUSED_HEIGHT);
		$this->applyDefaultIfMissing($writes, $current, 'show_fade_overlay', 'true');
		$this->applyDefaultIfMissing($writes, $current, 'header_show_fade_overlay', 'true');
		$this->applyDefaultIfMissing($writes, $current, 'footer_show_fade_overlay', 'false');
		$this->applyDefaultIfMissing($writes, $current, 'header_priority_mode', self::DEFAULT_HEADER_PRIORITY_MODE);
		$this->applyDefaultIfMissing($writes, $current, 'show_both_order', self::DEFAULT_SHOW_BOTH_ORDER);
		$this->applyDefaultIfMissing($writes, $current, 'header_basename_display_mode', self::DEFAULT_BASENAME_DISPLAY_MODE);
		$this->applyDefaultIfMissing($writes, $current, 'footer_basename_display_mode', self::DEFAULT_BASENAME_DISPLAY_MODE);
		$this->applyDefaultIfMissing($writes, $current, 'global_footer_apply_mode', self::DEFAULT_GLOBAL_FOOTER_APPLY_MODE);
		$this->applyDefaultIfMissing($writes, $current, 'global_footer_scope_mode', self::DEFAULT_GLOBAL_FOOTER_SCOPE_MODE);
		$this->applyDefaultIfMissing($writes, $current, 'global_footer_scope_path', '');
		$this->applyDefaultIfMissing($writes, $current, 'global_footer_scope_paths', '[]');
		$this->applyDefaultIfMissing($writes, $current, 'global_footer_content', self::DEFAULT_GLOBAL_FOOTER_CONTENT);

		if ($current['global_footer_mode'] !== '') {
			$legacy = strtolower(trim($current['global_footer_mode']));
			if ($legacy === 'disabled') {
				if ($current['global_footer_apply_mode'] !== 'disabled') {
					$writes['global_footer_apply_mode'] = 'disabled';
					$current['global_footer_apply_mode'] = 'disabled';
				}
				if ($current['global_footer_scope_mode'] !== 'global') {
					$writes['global_footer_scope_mode'] = 'global';
					$current['global_footer_scope_mode'] = 'global';
				}
			}
			if ($legacy === 'override_all') {
				if ($current['global_footer_apply_mode'] !== 'override_all') {
					$writes['global_footer_apply_mode'] = 'override_all';
					$current['global_footer_apply_mode'] = 'override_all';
				}
				if ($current['global_footer_scope_mode'] !== 'global') {
					$writes['global_footer_scope_mode'] = 'global';
					$current['global_footer_scope_mode'] = 'global';
				}
			}
			if ($legacy === 'if_missing') {
				if ($current['global_footer_apply_mode'] !== 'if_missing') {
					$writes['global_footer_apply_mode'] = 'if_missing';
					$current['global_footer_apply_mode'] = 'if_missing';
				}
				if ($current['global_footer_scope_mode'] !== 'global') {
					$writes['global_footer_scope_mode'] = 'global';
					$current['global_footer_scope_mode'] = 'global';
				}
			}
			if ($legacy === 'subtree') {
				if ($current['global_footer_apply_mode'] !== 'override_all') {
					$writes['global_footer_apply_mode'] = 'override_all';
					$current['global_footer_apply_mode'] = 'override_all';
				}
				if ($current['global_footer_scope_mode'] !== 'subtree') {
					$writes['global_footer_scope_mode'] = 'subtree';
					$current['global_footer_scope_mode'] = 'subtree';
				}
			}
		}

		$this->normalizeFolderPathListConfigKey($writes, $current, 'global_footer_root_paths', 'global_footer_root_path');
		$this->normalizeFolderPathListConfigKey($writes, $current, 'global_footer_scope_paths', 'global_footer_scope_path');

		if ($current['fileslist_header'] === '') {
			$encodedHeaderDefaults = json_encode(self::DEFAULT_HEADER_BASENAME_ENTRIES);
			$writes['fileslist_header'] = $encodedHeaderDefaults;
			$current['fileslist_header'] = $encodedHeaderDefaults;
		}
		if ($current['fileslist_footer'] === '') {
			$encodedFooterDefaults = json_encode(self::DEFAULT_FOOTER_BASENAME_ENTRIES);
			$writes['fileslist_footer'] = $encodedFooterDefaults;
			$current['fileslist_footer'] = $encodedFooterDefaults;
		}

		$headerEntries = $this->decodeBasenameEntries($current['fileslist_header']);
		$footerEntries = $this->decodeBasenameEntries($current['fileslist_footer']);
		$encodedHeaderEntries = json_encode($headerEntries);
		$encodedFooterEntries = json_encode($footerEntries);
		if ($encodedHeaderEntries !== $current['fileslist_header']) {
			$writes['fileslist_header'] = $encodedHeaderEntries;
		}
		if ($encodedFooterEntries !== $current['fileslist_footer']) {
			$writes['fileslist_footer'] = $encodedFooterEntries;
		}

		foreach ($writes as $key => $value) {
			$this->setAppValue($key, $value);
		}
	}

	/**
	 * @param array<string, string> $writes
	 * @param array<string, string> $current
	 */
	private function applyDefaultIfMissing(array &$writes, array &$current, string $key, string $default): void {
		if ($current[$key] !== '') {
			return;
		}
		$writes[$key] = $default;
		$current[$key] = $default;
	}

	/**
	 * @param array<string, string> $writes
	 * @param array<string, string> $current
	 */
	private function normalizeFolderPathListConfigKey(array &$writes, array &$current, string $pathsKey, string $legacyPathKey): void {
		if ($current[$pathsKey] === '') {
			$legacyPath = $this->normalizeFolderPathForConfig($current[$legacyPathKey]);
			$paths = $legacyPath === '' ? [] : [$legacyPath];
			$encodedPaths = json_encode($paths);
			if ($encodedPaths !== $current[$pathsKey]) {
				$writes[$pathsKey] = $encodedPaths;
				$current[$pathsKey] = $encodedPaths;
			}
			return;
		}

		$paths = $this->decodeFolderPathEntries($current[$pathsKey]);
		$encodedPaths = json_encode($paths);
		if ($encodedPaths !== $current[$pathsKey]) {
			$writes[$pathsKey] = $encodedPaths;
			$current[$pathsKey] = $encodedPaths;
		}
	}

	private function deriveLegacyGlobalFooterMode(string $applyMode, string $scopeMode): string {
		if ($applyMode === 'disabled') {
			return 'disabled';
		}
		if ($scopeMode === 'subtree') {
			return 'subtree';
		}
		if ($applyMode === 'if_missing') {
			return 'if_missing';
		}
		return 'override_all';
	}

	/**
	 * @param string $raw
	 * @return array<int, string>
	 */
	private function decodeFolderPathEntries(string $raw): array {
		$decoded = json_decode($raw, true);
		if (!is_array($decoded)) {
			return [];
		}

		$normalized = [];
		foreach ($decoded as $entry) {
			if (!is_string($entry)) {
				continue;
			}
			$path = $this->normalizeFolderPathForConfig($entry);
			if ($path === '') {
				continue;
			}
			if (!in_array($path, $normalized, true)) {
				$normalized[] = $path;
			}
		}

		return $normalized;
	}

	/**
	 * @param string $raw
	 * @return array<int, array{name: string, allowHidden: bool, ignoreCase: bool}>
	 */
	private function decodeBasenameEntries(string $raw): array {
		$decoded = json_decode($raw, true);
		if (!is_array($decoded)) {
			return [];
		}

		$normalized = [];
		foreach ($decoded as $entry) {
			if (is_string($entry)) {
				$name = $this->normalizeBasenameForConfig($entry);
				if ($name === '') {
					continue;
				}
				$normalized[] = [
					'name' => $name,
					'allowHidden' => false,
					'ignoreCase' => false,
				];
				continue;
			}

			if (!is_array($entry)) {
				continue;
			}

			$name = $this->normalizeBasenameForConfig((string)($entry['name'] ?? ''));
			if ($name === '') {
				continue;
			}
			$normalized[] = [
				'name' => $name,
				'allowHidden' => (bool)($entry['allowHidden'] ?? false),
				'ignoreCase' => (bool)($entry['ignoreCase'] ?? false),
			];
		}

		return $normalized;
	}

}
