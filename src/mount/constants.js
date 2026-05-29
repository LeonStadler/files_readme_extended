import { getCurrentPathFromUrl as getCurrentPath } from '../utils/constants.js'

export const ZONES = ['header', 'footer']

export const HOST_CLASS = {
	header: 'files-readme-extended-host files-readme-extended-host--header',
	footer: 'files-readme-extended-host files-readme-extended-host--footer',
}

export const FOOTER_WRAP_CLASS = 'files-readme-extended-footer-wrap'

export const ZONE_MOUNT_SELECTOR = {
	header: '[data-files-readme-extended-zone="header"]',
	footer: '[data-files-readme-extended-zone="footer"]',
}

export const NATIVE_HEADER_SELECTOR = {
	header: '.files-list__header-readme-extended-header',
	footer: '.files-list__header-readme-extended-footer',
}

export function isFilesAppContext() {
	if (document.getElementById('isPublic')) {
		return true
	}
	if (window.location.pathname.includes('/apps/files')) {
		return true
	}
	return !!document.querySelector('.files-list')
}

/**
 *
 * @param view
 */
export function isViewEnabled(view) {
	return view?.id === 'files' || view?.id === 'files.public' || view?.id === 'favorites'
}

export function getCurrentPathFromUrl() {
	return getCurrentPath()
}

export function removeMisplacedNativeFooter() {
	document.querySelectorAll(NATIVE_HEADER_SELECTOR.footer).forEach((element) => element.remove())
}

export function removeMisplacedNativeHeader() {
	document.querySelectorAll(NATIVE_HEADER_SELECTOR.header).forEach((element) => element.remove())
}
