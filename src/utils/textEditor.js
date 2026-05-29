import { loadState } from '@nextcloud/initial-state'
import { APP_ID } from './constants.js'

/**
 *
 */
export function isTextEditorAvailable() {
	return loadState(APP_ID, 'textEditorAvailable', false) === true
}

/**
 *
 */
export async function loadTextEditorComponent() {
	if (window._nc_text_editor_instance) {
		return window._nc_text_editor_instance
	}

	const chunk = loadState(APP_ID, 'textEditorSingleton', '')
	if (!chunk || typeof OC === 'undefined') {
		throw new Error('Text editor chunk unavailable')
	}

	// eslint-disable-next-line @nextcloud/no-deprecations
	const url = OC.filePath('text', '', `js/${chunk}`)
	const module = await import(/* webpackIgnore: true */ url)
	const getEditor = module.g ?? module.default

	if (typeof getEditor !== 'function') {
		throw new Error('Text editor singleton export missing')
	}

	const editor = await getEditor()
	if (!editor) {
		throw new Error('Text editor singleton returned empty')
	}

	return editor
}
