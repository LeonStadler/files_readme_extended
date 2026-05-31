<?php

declare(strict_types=1);

namespace OCA\FilesReadmeExtended\Controller;

use OCA\FilesReadmeExtended\Services\Config;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;

class ConfigController extends Controller {
	private const ALLOWED_KEYS = [
		'disable_workspace',
		'header_editable',
		'footer_editable',
		'show_fade_overlay',
		'header_show_fade_overlay',
		'footer_show_fade_overlay',
		'header_collapsed_height',
		'header_focused_height',
		'footer_collapsed_height',
		'footer_focused_height',
		'header_priority_mode',
		'show_both_order',
		'header_basename_display_mode',
		'footer_basename_display_mode',
		'global_footer_mode',
		'global_footer_apply_mode',
		'global_footer_scope_mode',
		'global_footer_scope_path',
		'global_footer_scope_paths',
		'global_footer_root_path',
		'global_footer_root_paths',
		'global_footer_content',
	];

	private const BOOLEAN_KEYS = [
		'disable_workspace',
		'header_editable',
		'footer_editable',
		'show_fade_overlay',
		'header_show_fade_overlay',
		'footer_show_fade_overlay',
	];

	private const HEIGHT_KEYS = [
		'header_collapsed_height',
		'header_focused_height',
		'footer_collapsed_height',
		'footer_focused_height',
	];

	private const ENUM_KEYS = [
		'header_priority_mode' => ['custom_first', 'native_first', 'show_both'],
		'show_both_order' => ['custom_above', 'native_above'],
		'header_basename_display_mode' => ['highest_only', 'show_all'],
		'footer_basename_display_mode' => ['highest_only', 'show_all'],
		'global_footer_mode' => ['disabled', 'override_all', 'subtree', 'if_missing'],
		'global_footer_apply_mode' => ['disabled', 'override_all', 'if_missing'],
		'global_footer_scope_mode' => ['global', 'subtree', 'folder'],
	];

	private Config $config;

	public function __construct(string $appName, IRequest $request, Config $config) {
		parent::__construct($appName, $request);
		$this->config = $config;
	}

	public function getConfig(): DataResponse {
		return new DataResponse($this->config->getAllAppValue());
	}

	public function resetConfig(): DataResponse {
		return new DataResponse($this->config->resetToInstallDefaults());
	}

	/**
	 * @param mixed $value
	 */
	public function setConfig(string $key, $value): DataResponse {
		if (!in_array($key, self::ALLOWED_KEYS, true)) {
			return new DataResponse(['error' => 'invalid_key'], Http::STATUS_BAD_REQUEST);
		}

		if (in_array($key, self::BOOLEAN_KEYS, true)) {
			$normalized = $this->normalizeBoolean($value);
			if ($normalized === null) {
				return new DataResponse(['error' => 'invalid_boolean'], Http::STATUS_BAD_REQUEST);
			}

			$this->config->setAppValue($key, $normalized);
			if ($key === 'show_fade_overlay') {
				$this->config->setAppValue('header_show_fade_overlay', $normalized);
				$this->config->setAppValue('footer_show_fade_overlay', $normalized);
			}
			return new DataResponse(['key' => $key, 'value' => $normalized]);
		}

		if (in_array($key, self::HEIGHT_KEYS, true)) {
			$validated = $this->validateHeight((string)$value);
			if ($validated === null) {
				return new DataResponse(['error' => 'invalid_height'], Http::STATUS_BAD_REQUEST);
			}

			$this->config->setAppValue($key, $validated);
			return new DataResponse(['key' => $key, 'value' => $validated]);
		}

		if (array_key_exists($key, self::ENUM_KEYS)) {
			$normalized = strtolower(trim((string)$value));
			if (!in_array($normalized, self::ENUM_KEYS[$key], true)) {
				return new DataResponse(['error' => 'invalid_enum'], Http::STATUS_BAD_REQUEST);
			}
			if ($key === 'global_footer_mode') {
				$this->applyLegacyGlobalFooterMode($normalized);
				return new DataResponse(['key' => $key, 'value' => $normalized]);
			}
			$this->config->setAppValue($key, $normalized);
			return new DataResponse(['key' => $key, 'value' => $normalized]);
		}

		if ($key === 'global_footer_scope_path') {
			$normalizedPath = $this->normalizeFolderPath((string)$value);
			if ($normalizedPath === null) {
				return new DataResponse(['error' => 'invalid_path'], Http::STATUS_BAD_REQUEST);
			}
			$this->config->setAppValue($key, $normalizedPath);
			$paths = $normalizedPath === '' ? [] : [$normalizedPath];
			$this->config->setAppValue('global_footer_scope_paths', json_encode($paths));
			return new DataResponse(['key' => $key, 'value' => $normalizedPath, 'paths' => $paths]);
		}

		if ($key === 'global_footer_scope_paths') {
			$normalizedPaths = $this->normalizeFolderPathList($value);
			if ($normalizedPaths === null) {
				return new DataResponse(['error' => 'invalid_path'], Http::STATUS_BAD_REQUEST);
			}
			$this->config->setAppValue($key, json_encode($normalizedPaths));
			$this->config->setAppValue('global_footer_scope_path', $normalizedPaths[0] ?? '');
			return new DataResponse(['key' => $key, 'value' => $normalizedPaths]);
		}

		if ($key === 'global_footer_root_path') {
			$normalizedPath = $this->normalizeFolderPath((string)$value);
			if ($normalizedPath === null) {
				return new DataResponse(['error' => 'invalid_path'], Http::STATUS_BAD_REQUEST);
			}
			$this->config->setAppValue($key, $normalizedPath);
			$paths = $normalizedPath === '' ? [] : [$normalizedPath];
			$this->config->setAppValue('global_footer_root_paths', json_encode($paths));
			return new DataResponse(['key' => $key, 'value' => $normalizedPath, 'paths' => $paths]);
		}

		if ($key === 'global_footer_root_paths') {
			$normalizedPaths = $this->normalizeFolderPathList($value);
			if ($normalizedPaths === null) {
				return new DataResponse(['error' => 'invalid_path'], Http::STATUS_BAD_REQUEST);
			}
			$this->config->setAppValue($key, json_encode($normalizedPaths));
			$this->config->setAppValue('global_footer_root_path', $normalizedPaths[0] ?? '');
			return new DataResponse(['key' => $key, 'value' => $normalizedPaths]);
		}

		if ($key === 'global_footer_content') {
			$content = (string)$value;
			if (mb_strlen($content) > 100000) {
				return new DataResponse(['error' => 'content_too_large'], Http::STATUS_BAD_REQUEST);
			}
			$this->config->setAppValue($key, $content);
			return new DataResponse(['key' => $key, 'value' => $content]);
		}

		return new DataResponse(['error' => 'invalid_key'], Http::STATUS_BAD_REQUEST);
	}

	public function removeFileName(string $file, string $zone): DataResponse {
		$basename = $this->sanitizeBasename($file);
		if ($basename === '' || !$this->isValidZone($zone)) {
			return new DataResponse(['error' => 'invalid'], Http::STATUS_BAD_REQUEST);
		}

		$entries = $this->getZoneBasenameEntries($zone);
		$index = $this->findEntryIndexByName($entries, $basename);
		if ($index >= 0) {
			array_splice($entries, $index, 1);
			$this->setZoneBasenameEntries($zone, $entries);
		}

		return new DataResponse(['success' => true]);
	}

	public function addFileName(string $file, string $zone): DataResponse {
		$basename = $this->sanitizeBasename($file);
		if ($basename === '' || !$this->isValidZone($zone)) {
			return new DataResponse(['error' => 'invalid'], Http::STATUS_BAD_REQUEST);
		}

		$entries = $this->getZoneBasenameEntries($zone);
		if ($this->findEntryIndexByName($entries, $basename) >= 0) {
			return $this->buildConflictResponse('duplicate_basename', [$basename]);
		}

		$ignoreCaseConflicts = $this->collectCaseConflictsForNewEntry($entries, $basename);
		if (count($ignoreCaseConflicts) > 0) {
			$entries = $this->collapseCaseVariantEntries($entries, $basename);
			$this->setZoneBasenameEntries($zone, $entries);
			$canonicalIndex = $this->findEntryIndexByCaseFold($entries, $basename);
			$canonical = $canonicalIndex >= 0 ? $entries[$canonicalIndex] : null;
			return new DataResponse([
				'success' => true,
				'merged' => true,
				'basename' => $canonical['name'] ?? $basename,
				'entry' => $canonical,
				'items' => array_values($entries),
			]);
		}

		$entries[] = [
			'name' => $basename,
			'allowHidden' => false,
			'ignoreCase' => false,
		];
		$this->setZoneBasenameEntries($zone, $entries);

		return new DataResponse([
			'success' => true,
			'basename' => $basename,
			'entry' => $this->getZoneBasenameEntry($zone, $basename),
			'items' => array_values($entries),
		]);
	}

	public function moveFileName(string $zone, string $file, string $direction): DataResponse {
		$basename = $this->sanitizeBasename($file);
		$direction = strtolower(trim($direction));
		if ($basename === '' || !$this->isValidZone($zone) || !in_array($direction, ['up', 'down'], true)) {
			return new DataResponse(['error' => 'invalid'], Http::STATUS_BAD_REQUEST);
		}

		$entries = $this->getZoneBasenameEntries($zone);
		$index = $this->findEntryIndexByName($entries, $basename);
		if ($index < 0) {
			return new DataResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		$targetIndex = $direction === 'up' ? $index - 1 : $index + 1;
		if ($targetIndex < 0 || $targetIndex >= count($entries)) {
			return new DataResponse([
				'success' => true,
				'basename' => $basename,
				'items' => array_values($entries),
			]);
		}

		$swap = $entries[$targetIndex];
		$entries[$targetIndex] = $entries[$index];
		$entries[$index] = $swap;

		$this->setZoneBasenameEntries($zone, $entries);

		return new DataResponse([
			'success' => true,
			'basename' => $basename,
			'items' => array_values($entries),
		]);
	}

	/**
	 * @param mixed $allowHidden
	 */
	public function setFileNameHidden(string $zone, string $file, $allowHidden): DataResponse {
		$basename = $this->sanitizeBasename($file);
		if ($basename === '' || !$this->isValidZone($zone)) {
			return new DataResponse(['error' => 'invalid'], Http::STATUS_BAD_REQUEST);
		}

		$hidden = $this->normalizeBoolean($allowHidden);
		if ($hidden === null) {
			return new DataResponse(['error' => 'invalid_boolean'], Http::STATUS_BAD_REQUEST);
		}

		$entries = $this->getZoneBasenameEntries($zone);
		$index = $this->findEntryIndexByName($entries, $basename);
		if ($index < 0) {
			return new DataResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		$entries[$index]['allowHidden'] = $hidden === 'true';
		$this->setZoneBasenameEntries($zone, $entries);

		return new DataResponse([
			'success' => true,
			'basename' => $basename,
			'entry' => $entries[$index],
		]);
	}

	/**
	 * @param mixed $ignoreCase
	 */
	public function setFileNameIgnoreCase(string $zone, string $file, $ignoreCase): DataResponse {
		$basename = $this->sanitizeBasename($file);
		if ($basename === '' || !$this->isValidZone($zone)) {
			return new DataResponse(['error' => 'invalid'], Http::STATUS_BAD_REQUEST);
		}

		$normalized = $this->normalizeBoolean($ignoreCase);
		if ($normalized === null) {
			return new DataResponse(['error' => 'invalid_boolean'], Http::STATUS_BAD_REQUEST);
		}

		$entries = $this->getZoneBasenameEntries($zone);
		$index = $this->findEntryIndexByName($entries, $basename);
		if ($index < 0) {
			return new DataResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		if ($normalized === 'true') {
			$entries = $this->collapseCaseVariantEntries($entries, $basename);
			$index = $this->findEntryIndexByCaseFold($entries, $basename);
			if ($index < 0) {
				return new DataResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
			}
		}

		$entries[$index]['ignoreCase'] = $normalized === 'true';
		$this->setZoneBasenameEntries($zone, $entries);

		return new DataResponse([
			'success' => true,
			'basename' => $basename,
			'entry' => $entries[$index],
			'items' => array_values($entries),
		]);
	}

	private function isValidZone(string $zone): bool {
		return $zone === 'header' || $zone === 'footer';
	}

	private function sanitizeBasename(string $file): string {
		return $this->config->normalizeBasenameForConfig($file);
	}

	/**
	 * @return array<int, array{name: string, allowHidden: bool, ignoreCase: bool}>
	 */
	private function getZoneBasenameEntries(string $zone): array {
		$configKey = $zone === 'header' ? 'fileslist_header' : 'fileslist_footer';
		$list = json_decode($this->config->getAppValue($configKey), true);
		if (!is_array($list)) {
			return [];
		}
		$entries = [];
		foreach ($list as $entry) {
			if (is_string($entry)) {
				$name = $this->sanitizeBasename($entry);
				if ($name === '') {
					continue;
				}
				$entries[] = [
					'name' => $name,
					'allowHidden' => false,
					'ignoreCase' => false,
				];
				continue;
			}

			if (!is_array($entry)) {
				continue;
			}
			$name = $this->sanitizeBasename((string)($entry['name'] ?? ''));
			if ($name === '') {
				continue;
			}
			$entries[] = [
				'name' => $name,
				'allowHidden' => (bool)($entry['allowHidden'] ?? false),
				'ignoreCase' => (bool)($entry['ignoreCase'] ?? false),
			];
		}

		return array_values($entries);
	}

	/**
	 * @param array<int, array{name: string, allowHidden: bool, ignoreCase: bool}> $list
	 */
	private function setZoneBasenameEntries(string $zone, array $list): void {
		$configKey = $zone === 'header' ? 'fileslist_header' : 'fileslist_footer';
		$this->config->setAppValue($configKey, json_encode(array_values($list)));
	}

	/**
	 * @param array<int, array{name: string, allowHidden: bool, ignoreCase: bool}> $entries
	 */
	private function findEntryIndexByName(array $entries, string $basename): int {
		foreach ($entries as $index => $entry) {
			if (($entry['name'] ?? '') === $basename) {
				return $index;
			}
		}
		return -1;
	}

	/**
	 * @param array<int, array{name: string, allowHidden: bool, ignoreCase: bool}> $entries
	 */
	private function findEntryIndexByCaseFold(array $entries, string $basename): int {
		$needle = strtolower($basename);
		foreach ($entries as $index => $entry) {
			if (strtolower((string)($entry['name'] ?? '')) === $needle) {
				return $index;
			}
		}
		return -1;
	}

	/**
	 * @return array{name: string, allowHidden: bool, ignoreCase: bool}|null
	 */
	private function getZoneBasenameEntry(string $zone, string $basename): ?array {
		$entries = $this->getZoneBasenameEntries($zone);
		foreach ($entries as $entry) {
			if ($entry['name'] === $basename) {
				return $entry;
			}
		}
		return null;
	}

	/**
	 * @param mixed $value
	 */
	private function normalizeBoolean($value): ?string {
		if (is_bool($value)) {
			return $value ? 'true' : 'false';
		}

		$normalized = strtolower(trim((string)$value));
		if (in_array($normalized, ['1', 'true', 'yes', 'on'], true)) {
			return 'true';
		}
		if (in_array($normalized, ['0', 'false', 'no', 'off', ''], true)) {
			return 'false';
		}

		return null;
	}

	private function validateHeight(string $value): ?string {
		$value = trim($value);
		if ($value === '') {
			return null;
		}

		if (preg_match('/^\d+(\.\d+)?(px|vh|vw|rem|em|%)$/', $value) === 1) {
			return $value;
		}
		if (preg_match('/^calc\([^;{}]+\)$/i', $value) === 1) {
			return $value;
		}

		return null;
	}

	private function normalizeFolderPath(string $value): ?string {
		$trimmed = trim($value);
		if ($trimmed === '') {
			return '';
		}
		$normalized = $this->config->normalizeFolderPathForConfig($trimmed);
		if ($normalized === '') {
			return null;
		}
		return $normalized;
	}

	private function applyLegacyGlobalFooterMode(string $mode): void {
		if ($mode === 'disabled') {
			$this->config->setAppValue('global_footer_apply_mode', 'disabled');
			$this->config->setAppValue('global_footer_scope_mode', 'global');
			return;
		}
		if ($mode === 'override_all') {
			$this->config->setAppValue('global_footer_apply_mode', 'override_all');
			$this->config->setAppValue('global_footer_scope_mode', 'global');
			return;
		}
		if ($mode === 'if_missing') {
			$this->config->setAppValue('global_footer_apply_mode', 'if_missing');
			$this->config->setAppValue('global_footer_scope_mode', 'global');
			return;
		}
		if ($mode === 'subtree') {
			$this->config->setAppValue('global_footer_apply_mode', 'override_all');
			$this->config->setAppValue('global_footer_scope_mode', 'subtree');
		}
	}

	/**
	 * @param mixed $value
	 * @return array<int, string>|null
	 */
	private function normalizeFolderPathList($value): ?array {
		$list = $value;
		if (is_string($list)) {
			$decoded = json_decode($list, true);
			if (!is_array($decoded)) {
				return null;
			}
			$list = $decoded;
		}
		if (!is_array($list)) {
			return null;
		}

		$normalized = [];
		foreach ($list as $entry) {
			if (!is_string($entry)) {
				return null;
			}
			$path = $this->normalizeFolderPath($entry);
			if ($path === null) {
				return null;
			}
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
	 * @param array<int, array{name: string, allowHidden: bool, ignoreCase: bool}> $entries
	 * @return array<int, string>
	 */
	private function collectCaseConflictsForNewEntry(array $entries, string $basename): array {
		$needle = strtolower($basename);
		$conflicts = [];

		foreach ($entries as $entry) {
			$name = (string)($entry['name'] ?? '');
			if ($name === '' || strtolower($name) !== $needle || $name === $basename) {
				continue;
			}
			if (($entry['ignoreCase'] ?? false) !== true) {
				continue;
			}
			$conflicts[] = $name;
		}

		sort($conflicts, SORT_NATURAL | SORT_FLAG_CASE);
		return array_values(array_unique($conflicts));
	}

	/**
	 * @param array<int, array{name: string, allowHidden: bool, ignoreCase: bool}> $entries
	 * @return array<int, string>
	 */
	private function collectCaseConflictsForIgnoreCaseToggle(array $entries, string $basename): array {
		$needle = strtolower($basename);
		$conflicts = [];

		foreach ($entries as $entry) {
			$name = (string)($entry['name'] ?? '');
			if ($name === '' || strtolower($name) !== $needle || $name === $basename) {
				continue;
			}
			$conflicts[] = $name;
		}

		sort($conflicts, SORT_NATURAL | SORT_FLAG_CASE);
		return array_values(array_unique($conflicts));
	}

	/**
	 * @param array<int, string> $conflicts
	 */
	private function buildConflictResponse(string $error, array $conflicts): DataResponse {
		return new DataResponse([
			'error' => $error,
			'conflicts' => array_values($conflicts),
		], Http::STATUS_CONFLICT);
	}

	/**
	 * @param array<int, array{name: string, allowHidden: bool, ignoreCase: bool}> $entries
	 * @return array<int, array{name: string, allowHidden: bool, ignoreCase: bool}>
	 */
	private function collapseCaseVariantEntries(array $entries, string $basename): array {
		$needle = strtolower($basename);
		$matchedIndices = [];
		foreach ($entries as $idx => $entry) {
			if (strtolower((string)($entry['name'] ?? '')) === $needle) {
				$matchedIndices[] = $idx;
			}
		}
		if (count($matchedIndices) <= 1) {
			return $entries;
		}

		$canonicalIndex = $matchedIndices[0];
		foreach ($matchedIndices as $idx) {
			if (($entries[$idx]['name'] ?? '') === $basename) {
				$canonicalIndex = $idx;
				break;
			}
		}

		$merged = $entries[$canonicalIndex];
		foreach ($matchedIndices as $idx) {
			$merged['allowHidden'] = ($merged['allowHidden'] ?? false) || (($entries[$idx]['allowHidden'] ?? false) === true);
			$merged['ignoreCase'] = ($merged['ignoreCase'] ?? false) || (($entries[$idx]['ignoreCase'] ?? false) === true);
		}

		$newEntries = [];
		foreach ($entries as $idx => $entry) {
			if (in_array($idx, $matchedIndices, true)) {
				if ($idx === $canonicalIndex) {
					$newEntries[] = $merged;
				}
				continue;
			}
			$newEntries[] = $entry;
		}

		return array_values($newEntries);
	}
}
