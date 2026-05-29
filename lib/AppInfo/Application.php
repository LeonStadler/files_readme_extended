<?php

declare(strict_types=1);

namespace OCA\FilesReadmeExtended\AppInfo;

use OCA\Files\Event\LoadAdditionalScriptsEvent;
use OCA\FilesReadmeExtended\Listeners\LoadAdditionalPublicScriptsListener;
use OCA\FilesReadmeExtended\Listeners\LoadAdditionalScriptsListener;
use OCA\FilesReadmeExtended\Services\Config;
use OCA\Files_Sharing\Event\BeforeTemplateRenderedEvent;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\IConfig;

class Application extends App implements IBootstrap {
	public const APP_ID = 'files_readme_extended';

	public function __construct(array $params = []) {
		parent::__construct(self::APP_ID, $params);
	}

	public function boot(IBootContext $context): void {
	}

	public function register(IRegistrationContext $context): void {
		$context->registerService(Config::class, function ($container): Config {
			return new Config(
				$container->query(IConfig::class),
				$container->query('AppName'),
			);
		});

		$context->registerEventListener(
			LoadAdditionalScriptsEvent::class,
			LoadAdditionalScriptsListener::class,
		);
		$context->registerEventListener(
			BeforeTemplateRenderedEvent::class,
			LoadAdditionalPublicScriptsListener::class,
		);
	}
}
