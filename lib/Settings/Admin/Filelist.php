<?php

declare(strict_types=1);

namespace OCA\FilesReadmeExtended\Settings\Admin;

use OCA\FilesReadmeExtended\Services\Config;
use OCA\FilesReadmeExtended\Services\RenderContextService;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IL10N;
use OCP\Settings\ISettings;

class Filelist implements ISettings {
	private Config $config;
	private RenderContextService $renderContextService;
	private IL10N $l;

	public function __construct(Config $config, RenderContextService $renderContextService, IL10N $l) {
		$this->config = $config;
		$this->renderContextService = $renderContextService;
		$this->l = $l;
	}

	public function getSection(): string {
		return 'files_readme_extended';
	}

	public function getPriority(): int {
		return 50;
	}

	public function getForm(): TemplateResponse {
		$parameters = $this->config->getAllAppValue();
		$parameters['render_context'] = $this->renderContextService->buildRenderContext();

		return new TemplateResponse('files_readme_extended', 'Filelist', $parameters);
	}
}
