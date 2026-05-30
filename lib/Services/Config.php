<?php

declare(strict_types=1);

namespace OCA\FilesReadmeExtended\Services;

use OCP\IConfig;

class Config {
	public const DEFAULT_COLLAPSED_HEIGHT = '30vh';
	public const DEFAULT_FOCUSED_HEIGHT = '50vh';
	public const DEFAULT_HEADER_PRIORITY_MODE = 'custom_first';
	public const DEFAULT_SHOW_BOTH_ORDER = 'custom_above';
	public const DEFAULT_GLOBAL_FOOTER_MODE = 'disabled';
	public const DEFAULT_BASENAME_DISPLAY_MODE = 'highest_only';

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
	public function getAllAppValue(): array {
		$headerEntries = $this->decodeBasenameEntries($this->getAppValue('fileslist_header'));
		$footerEntries = $this->decodeBasenameEntries($this->getAppValue('fileslist_footer'));
		$globalFooterRootPaths = $this->decodeFolderPathEntries($this->getAppValue('global_footer_root_paths'));
		$globalFooterRootPath = $globalFooterRootPaths[0] ?? '';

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
			'global_footer_mode' => $this->getAppValue('global_footer_mode'),
			'global_footer_root_path' => $globalFooterRootPath,
			'global_footer_root_paths' => $globalFooterRootPaths,
			'global_footer_content' => $this->getAppValue('global_footer_content'),
		];
	}

	private function setDefaults(): void {
		if ($this->getAppValue('disable_workspace') === '') {
			$this->setAppValue('disable_workspace', 'true');
		}
		if ($this->getAppValue('header_editable') === '') {
			$this->setAppValue('header_editable', 'true');
		}
		if ($this->getAppValue('footer_editable') === '') {
			$this->setAppValue('footer_editable', 'true');
		}
		if ($this->getAppValue('header_collapsed_height') === '') {
			$this->setAppValue('header_collapsed_height', self::DEFAULT_COLLAPSED_HEIGHT);
		}
		if ($this->getAppValue('header_focused_height') === '') {
			$this->setAppValue('header_focused_height', self::DEFAULT_FOCUSED_HEIGHT);
		}
		if ($this->getAppValue('footer_collapsed_height') === '') {
			$this->setAppValue('footer_collapsed_height', self::DEFAULT_COLLAPSED_HEIGHT);
		}
		if ($this->getAppValue('footer_focused_height') === '') {
			$this->setAppValue('footer_focused_height', self::DEFAULT_FOCUSED_HEIGHT);
		}
		if ($this->getAppValue('show_fade_overlay') === '') {
			$this->setAppValue('show_fade_overlay', 'true');
		}
		if ($this->getAppValue('header_show_fade_overlay') === '') {
			$this->setAppValue('header_show_fade_overlay', $this->getAppValue('show_fade_overlay') === 'false' ? 'false' : 'true');
		}
		if ($this->getAppValue('footer_show_fade_overlay') === '') {
			$this->setAppValue('footer_show_fade_overlay', $this->getAppValue('show_fade_overlay') === 'false' ? 'false' : 'true');
		}
		if ($this->getAppValue('header_priority_mode') === '') {
			$this->setAppValue('header_priority_mode', self::DEFAULT_HEADER_PRIORITY_MODE);
		}
		if ($this->getAppValue('show_both_order') === '') {
			$this->setAppValue('show_both_order', self::DEFAULT_SHOW_BOTH_ORDER);
		}
		if ($this->getAppValue('header_basename_display_mode') === '') {
			$this->setAppValue('header_basename_display_mode', self::DEFAULT_BASENAME_DISPLAY_MODE);
		}
		if ($this->getAppValue('footer_basename_display_mode') === '') {
			$this->setAppValue('footer_basename_display_mode', self::DEFAULT_BASENAME_DISPLAY_MODE);
		}
		if ($this->getAppValue('global_footer_mode') === '') {
			$this->setAppValue('global_footer_mode', self::DEFAULT_GLOBAL_FOOTER_MODE);
		}
		if ($this->getAppValue('global_footer_root_paths') === '') {
			$legacyRootPath = $this->normalizeFolderPath($this->getAppValue('global_footer_root_path'));
			$paths = $legacyRootPath === '' ? [] : [$legacyRootPath];
			$this->setAppValue('global_footer_root_paths', json_encode($paths));
		} else {
			$paths = $this->decodeFolderPathEntries($this->getAppValue('global_footer_root_paths'));
			$this->setAppValue('global_footer_root_paths', json_encode($paths));
		}
		if ($this->getAppValue('global_footer_content') === '') {
			$this->setAppValue('global_footer_content', '');
		}

		$headerEntries = $this->decodeBasenameEntries($this->getAppValue('fileslist_header'));
		$footerEntries = $this->decodeBasenameEntries($this->getAppValue('fileslist_footer'));
		$this->setAppValue('fileslist_header', json_encode($headerEntries));
		$this->setAppValue('fileslist_footer', json_encode($footerEntries));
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
			$path = $this->normalizeFolderPath($entry);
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
				$name = $this->normalizeBasename($entry);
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

			$name = $this->normalizeBasename((string)($entry['name'] ?? ''));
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

	private function normalizeBasename(string $value): string {
		$basename = trim($value);
		$basename = preg_replace('/\.(md|markdown)$/i', '', $basename) ?? $basename;
		$basename = preg_replace('/^\.+/', '', $basename) ?? $basename;
		$basename = preg_replace('/[^a-zA-Z0-9._-]/', '', $basename) ?? '';
		return $basename;
	}

	private function normalizeFolderPath(string $value): string {
		$value = trim($value);
		if ($value === '') {
			return '';
		}
		if ($value[0] !== '/') {
			$value = '/' . $value;
		}
		$value = preg_replace('#/+#', '/', $value) ?? $value;
		$value = rtrim($value, '/');
		return $value === '' ? '/' : $value;
	}
}
