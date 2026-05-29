<?php

declare(strict_types=1);

namespace OCA\FilesReadmeExtended\Services;

use OCP\IConfig;

class Config {
	public const DEFAULT_COLLAPSED_HEIGHT = '30vh';
	public const DEFAULT_FOCUSED_HEIGHT = '50vh';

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
		return [
			'fileslist_header' => json_decode($this->getAppValue('fileslist_header')) ?: [],
			'fileslist_footer' => json_decode($this->getAppValue('fileslist_footer')) ?: [],
			'disable_workspace' => $this->getAppValue('disable_workspace'),
			'header_editable' => $this->getAppValue('header_editable'),
			'footer_editable' => $this->getAppValue('footer_editable'),
			'header_collapsed_height' => $this->getAppValue('header_collapsed_height'),
			'header_focused_height' => $this->getAppValue('header_focused_height'),
			'footer_collapsed_height' => $this->getAppValue('footer_collapsed_height'),
			'footer_focused_height' => $this->getAppValue('footer_focused_height'),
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
		if (json_decode($this->getAppValue('fileslist_header')) === null) {
			$this->setAppValue('fileslist_header', json_encode([]));
		}
		if (json_decode($this->getAppValue('fileslist_footer')) === null) {
			$this->setAppValue('fileslist_footer', json_encode([]));
		}
	}
}
