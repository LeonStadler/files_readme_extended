import logger from '../logger.js'
import {
	PLUGIN_HEADER_WORKSPACE_ATTR,
	PLUGIN_HEADER_WORKSPACE_VALUE,
	hasNativeHeaderWorkspace,
	syncNativeWorkspaceVisibility,
} from '../utils/nativeWorkspace.js'
import {
	FOOTER_WRAP_CLASS,
	HOST_CLASS,
	ZONES,
	ZONE_MOUNT_SELECTOR,
	getCurrentPathFromUrl,
	isFilesAppContext,
	isViewEnabled,
	removeMisplacedNativeFooter,
	removeMisplacedNativeHeader,
} from './constants.js'

/** @type {typeof import('vue').default | null} */
let ZoneViewClass = null

async function getZoneView() {
	if (!ZoneViewClass) {
		const [vueModule, viewModule] = await Promise.all([
			import('vue'),
			import('../view/ZoneView.vue'),
		])
		ZoneViewClass = vueModule.default.extend(viewModule.default)
	}
	return ZoneViewClass
}

export class DomMountController {

	constructor(config, mode) {
		this.config = config
		this.mode = mode
		this.instances = {
			header: null,
			footer: null,
		}
		this.refreshTimer = null
		this.pendingFolderPath = null
		this.lastFolderPath = null
		this.needsDetach = false
		this.lastFilesList = null
		this.footerPositionObserver = null
		this.footerPositionObserverList = null
	}

	updateConfig(config) {
		this.config = config
		for (const zone of ZONES) {
			const vm = this.instances[zone]
			if (!vm) {
				continue
			}
			vm.config = config
		}
		this.queueRefresh(this.lastFolderPath ?? getCurrentPathFromUrl())
	}

	async getActiveView() {
		try {
			const { getNavigation } = await import('@nextcloud/files')
			return getNavigation()?.active ?? null
		} catch (error) {
			logger.debug('getNavigation failed', { error })
			return null
		}
	}

	getFilesListElement() {
		return document.querySelector('.files-list')
	}

	isZoneNodeAttached(node, zone, list) {
		if (!node?.isConnected || !list) {
			return false
		}

		if (zone === 'header') {
			const before = list.querySelector('.files-list__before')
			const selector = `.files-list__header-workspace[${PLUGIN_HEADER_WORKSPACE_ATTR}="${PLUGIN_HEADER_WORKSPACE_VALUE}"]`
			return !!before?.contains(node) && !!node.closest(selector)
		}

		const wrap = node.closest('.' + FOOTER_WRAP_CLASS)
		if (!wrap || wrap.parentElement !== list) {
			return false
		}

		const zoneElement = wrap.querySelector(ZONE_MOUNT_SELECTOR.footer)
		return node === zoneElement || !!zoneElement?.contains(node)
	}

	getFooterAnchorElement(list) {
		const table = list.querySelector(':scope > .files-list__table')
		if (table) {
			return table
		}

		let anchor = null
		for (const child of list.children) {
			if (child.classList.contains(FOOTER_WRAP_CLASS)) {
				continue
			}
			if (child.classList.contains('files-list__before')) {
				continue
			}
			if (child.classList.contains('files-list__header')) {
				continue
			}
			anchor = child
		}

		return anchor
	}

	positionFooterWrap(list = this.getFilesListElement()) {
		if (!list) {
			return
		}

		const wrap = list.querySelector(':scope > .' + FOOTER_WRAP_CLASS)
		if (!wrap) {
			return
		}

		if (wrap.parentElement !== list) {
			list.appendChild(wrap)
		}

		const anchor = this.getFooterAnchorElement(list)
		if (anchor && wrap.previousElementSibling !== anchor) {
			anchor.after(wrap)
			return
		}

		if (!anchor && list.lastElementChild !== wrap) {
			list.appendChild(wrap)
		}
	}

	ensureFooterPositionObserver(list) {
		if (!list) {
			return
		}

		if (this.footerPositionObserverList !== list) {
			this.unbindFooterPositionObserver()
		}

		if (this.footerPositionObserver) {
			return
		}

		this.footerPositionObserverList = list
		this.footerPositionObserver = new MutationObserver(() => {
			this.positionFooterWrap(this.footerPositionObserverList)
		})
		this.footerPositionObserver.observe(list, { childList: true })
	}

	unbindFooterPositionObserver() {
		if (this.footerPositionObserver) {
			this.footerPositionObserver.disconnect()
			this.footerPositionObserver = null
		}
		this.footerPositionObserverList = null
	}

	removeOrphanZoneNodes(zone) {
		const list = this.getFilesListElement()
		const selector = ZONE_MOUNT_SELECTOR[zone]

		document.querySelectorAll(selector).forEach((node) => {
			if (!this.isZoneNodeAttached(node, zone, list)) {
				if (this.instances[zone]?.$el === node) {
					this.instances[zone].$destroy()
					this.instances[zone] = null
				}
				node.remove()
			}
		})

		if (zone === 'footer') {
			list?.querySelectorAll(':scope > .' + FOOTER_WRAP_CLASS).forEach((wrap) => {
				if (!wrap.querySelector(selector)) {
					wrap.remove()
				} else if (wrap.parentElement !== list) {
					wrap.remove()
				}
			})
		}
	}

	removeDuplicateZoneNodes(zone) {
		const list = this.getFilesListElement()
		if (!list) {
			return
		}

		const selector = ZONE_MOUNT_SELECTOR[zone]
		const attached = [...document.querySelectorAll(selector)].filter(
			(node) => this.isZoneNodeAttached(node, zone, list),
		)

		const instanceElement = this.instances[zone]?.$el
		const keep = instanceElement && attached.includes(instanceElement)
			? instanceElement
			: attached[0] ?? null

		for (const node of attached) {
			if (node === keep) {
				continue
			}
			if (this.instances[zone]?.$el === node) {
				this.instances[zone].$destroy()
				this.instances[zone] = null
			}
			node.remove()
		}

		if (zone === 'footer') {
			const wraps = [...list.querySelectorAll(':scope > .' + FOOTER_WRAP_CLASS)]
			for (const wrap of wraps.slice(1)) {
				wrap.remove()
			}
		}
	}

	ensureFooterWrap(list) {
		if (!list) {
			return null
		}

		let wrap = list.querySelector(':scope > .' + FOOTER_WRAP_CLASS)
		document.querySelectorAll('.' + FOOTER_WRAP_CLASS).forEach((node) => {
			if (node !== wrap && node.parentElement !== list) {
				node.remove()
			}
		})

		if (!wrap) {
			wrap = document.createElement('div')
			wrap.className = FOOTER_WRAP_CLASS
			list.appendChild(wrap)
		} else if (wrap.parentElement !== list) {
			list.appendChild(wrap)
		}

		this.positionFooterWrap(list)
		return wrap
	}

	ensureHeaderWorkspaceAnchor(list) {
		const before = list.querySelector('.files-list__before')
		if (!before) {
			return null
		}

		const existing = before.querySelector(
			`.files-list__header-workspace[${PLUGIN_HEADER_WORKSPACE_ATTR}="${PLUGIN_HEADER_WORKSPACE_VALUE}"]`,
		)
		if (existing) {
			return existing
		}

		const anchor = document.createElement('div')
		anchor.className = 'files-list__header-workspace ' + HOST_CLASS.header
		anchor.setAttribute(PLUGIN_HEADER_WORKSPACE_ATTR, PLUGIN_HEADER_WORKSPACE_VALUE)

		const native = before.querySelector(
			`.files-list__header-workspace:not([${PLUGIN_HEADER_WORKSPACE_ATTR}])`,
		)
		if (native) {
			const showBothOrder = this.config?.show_both_order || 'custom_above'
			const placeCustomAfter = this.config?.header_priority_mode === 'native_first'
				|| (this.config?.header_priority_mode === 'show_both' && showBothOrder === 'native_above')
			if (placeCustomAfter) {
				native.after(anchor)
			} else {
				before.insertBefore(anchor, native)
			}
		} else {
			before.appendChild(anchor)
		}

		return anchor
	}

	ensureHostElement(zone) {
		const list = this.getFilesListElement()
		if (!list) {
			return null
		}

		this.removeOrphanZoneNodes(zone)
		this.removeDuplicateZoneNodes(zone)

		const selector = ZONE_MOUNT_SELECTOR[zone]
		let host = [...document.querySelectorAll(selector)].find((node) =>
			this.isZoneNodeAttached(node, zone, list),
		)
		if (host) {
			return host
		}

		if (zone === 'header') {
			return this.ensureHeaderWorkspaceAnchor(list)
		}

		host = document.createElement('div')
		host.className = 'files-list__header-workspace ' + HOST_CLASS.footer
		const wrap = this.ensureFooterWrap(list)
		if (!wrap) {
			return null
		}
		wrap.appendChild(host)
		return host
	}

	destroyZone(zone) {
		const vm = this.instances[zone]
		if (vm) {
			vm.$destroy()
			this.instances[zone] = null
		}

		document.querySelectorAll(ZONE_MOUNT_SELECTOR[zone]).forEach((node) => node.remove())
		if (zone === 'footer') {
			document.querySelectorAll('.' + FOOTER_WRAP_CLASS).forEach((wrap) => wrap.remove())
		}
		if (zone === 'header') {
			this.syncNativeWorkspace(this.getFilesListElement())
		}
	}

	setZoneVisibility(zone, visible) {
		const vm = this.instances[zone]
		if (!vm?.$el) {
			return
		}
		vm.$el.style.display = visible ? '' : 'none'
		vm.$el.setAttribute('aria-hidden', visible ? 'false' : 'true')
	}

	syncNativeWorkspace(list = this.getFilesListElement()) {
		const headerVm = this.instances.header
		const visible = !!headerVm?.fileName
		syncNativeWorkspaceVisibility(visible, list, this.config)
	}

	detachStaleMounts() {
		const list = this.getFilesListElement()

		for (const zone of ZONES) {
			this.removeOrphanZoneNodes(zone)
			this.removeDuplicateZoneNodes(zone)

			const vm = this.instances[zone]
			const selector = ZONE_MOUNT_SELECTOR[zone]
			const validHost = [...document.querySelectorAll(selector)].find(
				(node) => this.isZoneNodeAttached(node, zone, list),
			)

			if (vm && (!validHost || vm.$el !== validHost)) {
				vm.$destroy()
				this.instances[zone] = null
			}
		}
	}

	onFolderChanged(folderPath, listReplaced = false) {
		const path = folderPath ?? getCurrentPathFromUrl()
		const list = this.getFilesListElement()

		if (listReplaced || list !== this.lastFilesList) {
			this.needsDetach = true
			this.lastFilesList = list
		}

		if (path !== this.lastFolderPath) {
			this.lastFolderPath = path
			this.needsDetach = true
		}

		this.queueRefresh(path)
	}

	async mountZone(zone, folderPath = null) {
		try {
			const view = await this.getActiveView()
			if (view && !isViewEnabled(view)) {
				this.destroyZone(zone)
				return
			}

			const host = this.ensureHostElement(zone)
			if (!host) {
				return
			}

			const ViewClass = await getZoneView()
			const path = folderPath ?? this.lastFolderPath ?? getCurrentPathFromUrl()
			let vm = this.instances[zone]

			if (vm && vm.$el !== host) {
				vm.$destroy()
				vm = null
				this.instances[zone] = null
			}

			if (!vm) {
				vm = new ViewClass({
					propsData: { zone, mode: this.mode },
					data: {
						config: this.config,
						fileTableView: view,
						path,
					},
				}).$mount(host)
				this.instances[zone] = vm
			}

			vm.config = this.config
			vm.fileTableView = view
			vm.cachedContents = null
			if (vm.path !== path) {
				vm.path = path
			}
			if (typeof vm.refresh === 'function') {
				await vm.refresh()
			}

			if (!vm.fileName) {
				this.destroyZone(zone)
				if (zone === 'header') {
					this.syncNativeWorkspace(this.getFilesListElement())
				}
				return
			}

			if (zone === 'header') {
				const list = this.getFilesListElement()
				const hideNative = this.config?.disable_workspace === 'true'
				const priorityMode = this.config?.header_priority_mode || 'custom_first'
				if (
					priorityMode === 'native_first'
					&& !hideNative
					&& hasNativeHeaderWorkspace(list)
				) {
					this.setZoneVisibility(zone, false)
					this.syncNativeWorkspace(list)
					return
				}

				this.setZoneVisibility(zone, true)
				this.syncNativeWorkspace(this.getFilesListElement())
			}
		} catch (error) {
			logger.error('DOM mount failed for zone ' + zone, { error })
		}
	}

	async refresh(folderPath = null) {
		if (!isFilesAppContext()) {
			return
		}

		removeMisplacedNativeFooter()
		removeMisplacedNativeHeader()

		const path = folderPath ?? this.lastFolderPath ?? getCurrentPathFromUrl()
		this.lastFolderPath = path

		const list = this.getFilesListElement()
		if (!list) {
			return
		}

		if (list !== this.lastFilesList) {
			this.lastFilesList = list
			this.needsDetach = true
		}

		if (this.needsDetach) {
			this.detachStaleMounts()
			this.needsDetach = false
		}

		await this.mountZone('header', path)
		await this.mountZone('footer', path)

		this.syncNativeWorkspace(list)
		this.positionFooterWrap(list)
		this.ensureFooterPositionObserver(list)
		requestAnimationFrame(() => this.positionFooterWrap(list))
		setTimeout(() => this.positionFooterWrap(list), 400)
	}

	queueRefresh(folderPath = null) {
		if (folderPath !== null) {
			this.pendingFolderPath = folderPath
		}

		if (this.refreshTimer) {
			clearTimeout(this.refreshTimer)
		}

		this.refreshTimer = setTimeout(() => {
			this.refreshTimer = null
			const path = this.pendingFolderPath
			this.pendingFolderPath = null
			this.refresh(path).catch((error) => {
				logger.debug('refresh failed', { error })
			})
		}, 180)
	}

	waitForFilesList(maxAttempts = 80, intervalMs = 250) {
		return new Promise((resolve, reject) => {
			let attempts = 0
			const tick = () => {
				if (this.getFilesListElement()) {
					resolve()
					return
				}
				attempts += 1
				if (attempts >= maxAttempts) {
					reject(new Error('Files list not available'))
					return
				}
				setTimeout(tick, intervalMs)
			}
			tick()
		})
	}

	destroyAll() {
		this.unbindFooterPositionObserver()
		for (const zone of ZONES) {
			this.destroyZone(zone)
		}
	}

}
