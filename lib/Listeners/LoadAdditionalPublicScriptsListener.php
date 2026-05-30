<?php

declare(strict_types=1);

namespace OCA\FilesReadmeExtended\Listeners;

use OCA\FilesReadmeExtended\Services\Config;
use OCP\AppFramework\Services\IInitialState;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\Util;

class LoadAdditionalPublicScriptsListener implements IEventListener {
	private Config $config;
	private IInitialState $initialState;

	public function __construct(Config $config, IInitialState $initialState) {
		$this->config = $config;
		$this->initialState = $initialState;
	}

	public function handle(Event $event): void {
		Util::addScript('files_readme_extended', 'files_readme_extended-public');
		$config = $this->config->buildRuntimeConfigForView(true);
		$config['render_context'] = [
			'nc' => [
				'name' => '',
				'url' => '',
				'slogan' => '',
				'imprintUrl' => '',
				'privacyUrl' => '',
				'logoUrl' => '',
			],
			'user' => [
				'current' => [
					'username' => '',
					'displayName' => '',
				],
			],
		];
		$this->initialState->provideInitialState('config', $config);
		$this->initialState->provideInitialState('textEditorAvailable', false);
		$this->initialState->provideInitialState('textEditorSingleton', '');
	}
}
