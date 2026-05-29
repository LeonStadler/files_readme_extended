import { getCurrentPathFromUrl } from '../utils/constants.js'

/**
 *
 * @param onPathChange
 */
export function bindFolderNavigation(onPathChange) {
	let lastPath = getCurrentPathFromUrl()
	let lastFilesList = document.querySelector('.files-list')

	const notify = () => {
		const path = getCurrentPathFromUrl()
		const list = document.querySelector('.files-list')
		const listReplaced = list !== lastFilesList

		if (listReplaced) {
			lastFilesList = list
		}

		if (listReplaced || path !== lastPath) {
			lastPath = path
			onPathChange(path, listReplaced)
		}
	}

	const debouncedNotify = (() => {
		let timer = null
		return () => {
			if (timer) {
				clearTimeout(timer)
			}
			timer = setTimeout(notify, 120)
		}
	})()

	window.addEventListener('popstate', debouncedNotify)

	for (const method of ['pushState', 'replaceState']) {
		const original = history[method]
		history[method] = function patchedHistoryMethod(...args) {
			const result = original.apply(this, args)
			queueMicrotask(debouncedNotify)
			return result
		}
	}

	const root = document.querySelector('#app-content-vue') || document.querySelector('#app-content')
	if (root) {
		const observer = new MutationObserver((mutations) => {
			const changed = mutations.some((mutation) => {
				for (const node of mutation.addedNodes) {
					if (node.nodeType !== Node.ELEMENT_NODE) {
						continue
					}
					const element = /** @type {Element} */ (node)
					if (element.matches?.('.files-list') || element.querySelector?.('.files-list')) {
						return true
					}
				}
				return false
			})

			if (changed) {
				debouncedNotify()
			}
		})

		observer.observe(root, { childList: true, subtree: true })
	}
}
