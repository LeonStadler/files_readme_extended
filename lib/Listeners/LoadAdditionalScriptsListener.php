<?php

declare(strict_types=1);

namespace OCA\FilesReadmeExtended\Listeners;

use OCA\FilesReadmeExtended\Services\Config;
use OCA\FilesReadmeExtended\Services\RenderContextService;
use OCP\App\IAppManager;
use OCP\AppFramework\Services\IInitialState;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\Server;
use OCP\Util;

class LoadAdditionalScriptsListener implements IEventListener {
	private Config $config;
	private RenderContextService $renderContextService;
	private IInitialState $initialState;

	public function __construct(
		Config $config,
		RenderContextService $renderContextService,
		IInitialState $initialState,
	) {
		$this->config = $config;
		$this->renderContextService = $renderContextService;
		$this->initialState = $initialState;
	}

	public function handle(Event $event): void {
		Util::addScript('files_readme_extended', 'files_readme_extended-main');
		$config = $this->config->buildRuntimeConfigForView(false);
		$config['render_context'] = $this->renderContextService->buildRenderContext();
		$this->initialState->provideInitialState('config', $config);
		$this->provideTextEditorInitialState();
	}

	private function provideTextEditorInitialState(): void {
		$appManager = Server::get(IAppManager::class);
		$available = $appManager->isEnabledForUser('text');
		$chunk = '';

		if ($available) {
			$matches = glob(\OC::$SERVERROOT . '/apps/text/js/Editor.singleton-*.chunk.mjs');
			if (!empty($matches)) {
				$chunk = basename($matches[0]);
			} else {
				$available = false;
			}
		}

		$this->initialState->provideInitialState('textEditorAvailable', $available && $chunk !== '');
		$this->initialState->provideInitialState('textEditorSingleton', $chunk);
	}
}
