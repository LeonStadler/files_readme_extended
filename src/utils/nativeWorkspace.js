import { loadState } from '@nextcloud/initial-state'
import { APP_ID } from './constants.js'

export const PLUGIN_HEADER_WORKSPACE_ATTR = 'data-files-readme-extended-plugin'
export const PLUGIN_HEADER_WORKSPACE_VALUE = 'header'
export const NATIVE_WORKSPACE_HIDDEN_CLASS = 'files-readme-extended-native-workspace--hidden'

/**
 *
 */
export function isDisableNativeWorkspace() {
	const config = loadState(APP_ID, 'config', {})
	return config.disable_workspace === 'true'
}

/**
 *
 * @param list
 */
function getNativeHeaderWorkspace(list = document.querySelector('.files-list')) {
	const before = list?.querySelector('.files-list__before')
	if (!before) {
		return null
	}

	return before.querySelector(
		`.files-list__header-workspace:not([${PLUGIN_HEADER_WORKSPACE_ATTR}])`,
	)
}

/**
 *
 * @param list
 */
export function getPluginHeaderWorkspace(list = document.querySelector('.files-list')) {
	const before = list?.querySelector('.files-list__before')
	if (!before) {
		return null
	}

	return before.querySelector(
		`.files-list__header-workspace[${PLUGIN_HEADER_WORKSPACE_ATTR}="${PLUGIN_HEADER_WORKSPACE_VALUE}"]`,
	)
}

/**
 *
 * @param hasHeaderContent
 * @param list
 */
export function syncNativeWorkspaceVisibility(hasHeaderContent, list = document.querySelector('.files-list')) {
	const native = getNativeHeaderWorkspace(list)
	if (!native) {
		return
	}

	if (isDisableNativeWorkspace() && hasHeaderContent) {
		native.classList.add(NATIVE_WORKSPACE_HIDDEN_CLASS)
		return
	}

	native.classList.remove(NATIVE_WORKSPACE_HIDDEN_CLASS)
}

/**
 *
 */
export function restoreNativeWorkspaceVisibility() {
	const native = getNativeHeaderWorkspace()
	native?.classList.remove(NATIVE_WORKSPACE_HIDDEN_CLASS)
}
