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
		'header_collapsed_height',
		'header_focused_height',
		'footer_collapsed_height',
		'footer_focused_height',
	];

	private const BOOLEAN_KEYS = [
		'disable_workspace',
		'header_editable',
		'footer_editable',
	];

	private const HEIGHT_KEYS = [
		'header_collapsed_height',
		'header_focused_height',
		'footer_collapsed_height',
		'footer_focused_height',
	];

	private Config $config;

	public function __construct(string $appName, IRequest $request, Config $config) {
		parent::__construct($appName, $request);
		$this->config = $config;
	}

	/**
	 * @NoAdminRequired
	 * @PublicPage
	 *
	 * @return array<string, mixed>
	 */
	public function getConfig(): array {
		return $this->config->getAllAppValue();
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

		return new DataResponse(['error' => 'invalid_key'], Http::STATUS_BAD_REQUEST);
	}

	public function removeFileName(string $file, string $zone): DataResponse {
		$basename = $this->sanitizeBasename($file);
		if ($basename === '' || !$this->isValidZone($zone)) {
			return new DataResponse(['error' => 'invalid'], Http::STATUS_BAD_REQUEST);
		}

		$list = $this->getZoneBasenames($zone);
		$index = array_search($basename, $list, true);

		if ($index !== false) {
			array_splice($list, $index, 1);
			$this->setZoneBasenames($zone, $list);
		}

		return new DataResponse(['success' => true]);
	}

	public function addFileName(string $file, string $zone): DataResponse {
		$basename = $this->sanitizeBasename($file);
		if ($basename === '' || !$this->isValidZone($zone)) {
			return new DataResponse(['error' => 'invalid'], Http::STATUS_BAD_REQUEST);
		}

		$list = $this->getZoneBasenames($zone);

		if (!in_array($basename, $list, true)) {
			$list[] = $basename;
			$this->setZoneBasenames($zone, $list);
		}

		return new DataResponse(['success' => true, 'basename' => $basename]);
	}

	public function moveFileName(string $zone, string $file, string $direction): DataResponse {
		$basename = $this->sanitizeBasename($file);
		$direction = strtolower(trim($direction));
		if ($basename === '' || !$this->isValidZone($zone) || !in_array($direction, ['up', 'down'], true)) {
			return new DataResponse(['error' => 'invalid'], Http::STATUS_BAD_REQUEST);
		}

		$list = $this->getZoneBasenames($zone);
		$index = array_search($basename, $list, true);
		if ($index === false) {
			return new DataResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		$targetIndex = $direction === 'up' ? $index - 1 : $index + 1;
		if ($targetIndex < 0 || $targetIndex >= count($list)) {
			return new DataResponse([
				'success' => true,
				'basename' => $basename,
				'items' => array_values($list),
			]);
		}

		$swap = $list[$targetIndex];
		$list[$targetIndex] = $list[$index];
		$list[$index] = $swap;

		$this->setZoneBasenames($zone, $list);

		return new DataResponse([
			'success' => true,
			'basename' => $basename,
			'items' => array_values($list),
		]);
	}

	private function isValidZone(string $zone): bool {
		return $zone === 'header' || $zone === 'footer';
	}

	private function sanitizeBasename(string $file): string {
		$basename = trim($file);
		$basename = preg_replace('/\.(md|markdown|adoc|asciidoc|html?)$/i', '', $basename) ?? $basename;
		$basename = preg_replace('/^\.+/', '', $basename) ?? $basename;
		$basename = preg_replace('/[^a-zA-Z0-9._-]/', '', $basename) ?? '';
		return $basename;
	}

	/**
	 * @return array<int, string>
	 */
	private function getZoneBasenames(string $zone): array {
		$configKey = $zone === 'header' ? 'fileslist_header' : 'fileslist_footer';
		$list = json_decode($this->config->getAppValue($configKey), true);
		if (!is_array($list)) {
			return [];
		}

		return array_values(array_filter(array_map(static function ($entry) {
			return is_string($entry) ? $entry : '';
		}, $list)));
	}

	/**
	 * @param array<int, string> $list
	 */
	private function setZoneBasenames(string $zone, array $list): void {
		$configKey = $zone === 'header' ? 'fileslist_header' : 'fileslist_footer';
		$this->config->setAppValue($configKey, json_encode(array_values($list)));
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
}
