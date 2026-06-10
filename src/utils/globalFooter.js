import { normalizePath } from './constants.js'

/**
 * @param {object} options
 * @param {string} options.zone
 * @param {string} options.path
 * @param {string} [options.globalFooterContent]
 * @param {string} [options.globalFooterApplyMode]
 * @param {string} [options.globalFooterScopeMode]
 * @param {string[]} [options.globalFooterScopePaths]
 * @param {string[]} [options.globalFooterRootPaths]
 * @param {object|null} [options.localSelection]
 */
export function resolveGlobalFooter({
	zone,
	path,
	globalFooterContent = '',
	globalFooterApplyMode = 'disabled',
	globalFooterScopeMode = 'global',
	globalFooterScopePaths = [],
	globalFooterRootPaths = [],
	localSelection = null,
} = {}) {
	if (!globalFooterContent || zone !== 'footer') {
		return null
	}

	if (globalFooterApplyMode === 'disabled') {
		return null
	}

	const currentPath = normalizePath(path)
	let scopeMatches = true
	if (globalFooterScopeMode === 'subtree') {
		scopeMatches = globalFooterRootPaths.some((rootPath) => (
			rootPath === '/'
			|| currentPath === rootPath
			|| currentPath.startsWith(`${rootPath}/`)
		))
	}
	if (globalFooterScopeMode === 'folder') {
		scopeMatches = globalFooterScopePaths.some((scopePath) => currentPath === scopePath)
	}
	if (!scopeMatches) {
		return null
	}
	if (globalFooterApplyMode === 'if_missing' && localSelection) {
		return null
	}
	if (globalFooterApplyMode === 'override_all' || globalFooterApplyMode === 'if_missing') {
		return {
			fileName: '__global_footer__',
			content: globalFooterContent,
		}
	}

	return null
}
