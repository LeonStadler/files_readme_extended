<?php

declare(strict_types=1);

namespace OCA\FilesReadmeExtended\Settings\Admin;

use OCA\FilesReadmeExtended\Services\Config;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IL10N;
use OCP\Settings\ISettings;

class Filelist implements ISettings {
	private Config $config;
	private IL10N $l;

	public function __construct(Config $config, IL10N $l) {
		$this->config = $config;
		$this->l = $l;
	}

	public function getSection(): string {
		return 'files_readme_extended';
	}

	public function getPriority(): int {
		return 50;
	}

	public function getForm(): TemplateResponse {
		$parameters = [
			'fileslist_header' => json_decode($this->config->getAppValue('fileslist_header')) ?: [],
			'fileslist_footer' => json_decode($this->config->getAppValue('fileslist_footer')) ?: [],
			'disable_workspace' => $this->config->getAppValue('disable_workspace'),
			'header_editable' => $this->config->getAppValue('header_editable'),
			'footer_editable' => $this->config->getAppValue('footer_editable'),
			'header_collapsed_height' => $this->config->getAppValue('header_collapsed_height'),
			'header_focused_height' => $this->config->getAppValue('header_focused_height'),
			'footer_collapsed_height' => $this->config->getAppValue('footer_collapsed_height'),
			'footer_focused_height' => $this->config->getAppValue('footer_focused_height'),
		];

		return new TemplateResponse('files_readme_extended', 'Filelist', $parameters);
	}
}
