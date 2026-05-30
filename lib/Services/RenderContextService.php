<?php

declare(strict_types=1);

namespace OCA\FilesReadmeExtended\Services;

use OCP\Defaults;
use OCP\IConfig;
use OCP\IURLGenerator;
use OCP\IUserSession;

class RenderContextService {
	private IConfig $systemConfig;
	private Defaults $defaults;
	private IURLGenerator $urlGenerator;
	private IUserSession $userSession;

	public function __construct(
		IConfig $systemConfig,
		Defaults $defaults,
		IURLGenerator $urlGenerator,
		IUserSession $userSession,
	) {
		$this->systemConfig = $systemConfig;
		$this->defaults = $defaults;
		$this->urlGenerator = $urlGenerator;
		$this->userSession = $userSession;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function buildRenderContext(): array {
		$user = $this->userSession->getUser();
		$logoUrl = '';
		$instanceUrl = '';
		try {
			$logoUrl = $this->urlGenerator->imagePath('core', 'logo/logo.svg');
		} catch (\Throwable $exception) {
			$logoUrl = '';
		}
		try {
			$instanceUrl = rtrim($this->urlGenerator->getAbsoluteURL('/'), '/');
		} catch (\Throwable $exception) {
			$instanceUrl = '';
		}
		if ($instanceUrl === '') {
			$instanceUrl = $this->systemConfig->getSystemValueString('overwrite.cli.url', '');
		}

		return [
			'nc' => [
				'name' => $this->defaults->getName(),
				'url' => $instanceUrl,
				'slogan' => $this->defaults->getSlogan(),
				'imprintUrl' => $this->systemConfig->getSystemValueString('imprintUrl', ''),
				'privacyUrl' => $this->systemConfig->getSystemValueString('privacyUrl', ''),
				'logoUrl' => $logoUrl,
			],
			'user' => [
				'current' => [
					'username' => $user?->getUID() ?? '',
					'displayName' => $user?->getDisplayName() ?? '',
				],
			],
		];
	}
}
