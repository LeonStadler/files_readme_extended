import { normalizeFolderPath } from './normalization.js'

export const APP_ID = 'files_readme_extended'

export const ZONES = ['header', 'footer']

/**
 *
 */
export function isPublicShare() {
	return !!document.getElementById('isPublic')
}

/**
 *
 */
export function getCurrentPathFromUrl() {
	const dir = new URL(window.location.href).searchParams.get('dir')
	return dir || '/'
}

/**
 *
 * @param path
 */
export function normalizePath(path) {
	return normalizeFolderPath(path, { allowEmpty: false })
}
