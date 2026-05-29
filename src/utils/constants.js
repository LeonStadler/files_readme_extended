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
	if (!path) {
		return '/'
	}

	let normalized = String(path)
	if (!normalized.startsWith('/')) {
		normalized = `/${normalized}`
	}

	normalized = normalized.replace(/\/+$/, '')
	return normalized || '/'
}
