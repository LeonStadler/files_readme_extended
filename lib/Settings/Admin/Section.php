<?php

declare(strict_types=1);

namespace OCA\FilesReadmeExtended\Settings\Admin;

use OCP\IL10N;
use OCP\IURLGenerator;
use OCP\Settings\IIconSection;

class Section implements IIconSection {
	private IURLGenerator $url;
	private IL10N $l;

	public function __construct(IURLGenerator $url, IL10N $l) {
		$this->url = $url;
		$this->l = $l;
	}

	public function getID(): string {
		return 'files_readme_extended';
	}

	public function getName(): string {
		return $this->l->t('README Extended');
	}

	public function getPriority(): int {
		return 80;
	}

	public function getIcon(): string {
		return $this->url->imagePath('core', 'places/files.svg');
	}
}
