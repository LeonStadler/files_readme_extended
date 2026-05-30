import { loadState } from '@nextcloud/initial-state'
import logger from './logger.js'
import { DomMountController } from './mount/domMount.js'
import { bindFolderNavigation } from './services/navigation.js'
import './styles/richWorkspace.scss'
import { APP_ID, getCurrentPathFromUrl, isPublicShare } from './utils/constants.js'

const domMount = new DomMountController(loadState(APP_ID, 'config', {}), 'private')

let onListUpdated = null
let eventBus = null
let onConfigUpdated = null

/**
 *
 * @param path
 * @param listReplaced
 */
function handleLocationChange(path, listReplaced = false) {
	domMount.onFolderChanged(path ?? getCurrentPathFromUrl(), listReplaced)
}

/**
 *
 */
async function bindListUpdatedEvent() {
	try {
		if (!eventBus) {
			eventBus = await import('@nextcloud/event-bus')
		}
		onListUpdated = ({ folder }) => {
			const path = folder?.path ?? getCurrentPathFromUrl()
			handleLocationChange(path, true)
		}
		eventBus.subscribe('files:list:updated', onListUpdated)
	} catch (error) {
		logger.debug('files:list:updated subscription failed', { error })
	}
}

/**
 *
 */
function init() {
	if (window.__filesReadmeExtendedInit || isPublicShare()) {
		return
	}
	window.__filesReadmeExtendedInit = true

	if (typeof OC !== 'undefined') {
		__webpack_nonce__ = btoa(OC.requestToken || '') // eslint-disable-line
		__webpack_public_path__ = OC.linkTo(APP_ID, 'js/') // eslint-disable-line
	}

	bindListUpdatedEvent().catch(() => {})

	bindFolderNavigation((path, listReplaced) => {
		handleLocationChange(path, listReplaced)
	})

	domMount.waitForFilesList(80, 250)
		.then(() => {
			handleLocationChange()
		})
		.catch((error) => {
			logger.debug('Files list not ready for DOM mount', { error })
			setTimeout(() => handleLocationChange(), 400)
		})

	onConfigUpdated = (event) => {
		const nextConfig = event?.detail?.config
		if (!nextConfig || typeof nextConfig !== 'object') {
			return
		}
		domMount.updateConfig({
			...(domMount.config || {}),
			...nextConfig,
		})
	}
	window.addEventListener('files-readme-extended:config-updated', onConfigUpdated)
}

try {
	init()
} catch (error) {
	logger.error('files_readme_extended main init failed', { error })
}

window.addEventListener('beforeunload', () => {
	if (onListUpdated && eventBus) {
		eventBus.unsubscribe('files:list:updated', onListUpdated)
	}
	if (onConfigUpdated) {
		window.removeEventListener('files-readme-extended:config-updated', onConfigUpdated)
	}
	domMount.destroyAll()
})
