import axios from '@nextcloud/axios'
import { generateUrl } from '@nextcloud/router'
import MarkdownIt from 'markdown-it'
import { hardenMarkdownLinks, sanitizeMarkdownHref } from './utils/markdownSecurity.js'
import { normalizeBasename, normalizeFolderPath } from './utils/normalization.js'
import { applyTemplateVariables, getTemplateVariableExamples } from './utils/templateVariables.js'

document.addEventListener('DOMContentLoaded', () => {
	const markdown = new MarkdownIt({
		html: false,
		linkify: false,
		breaks: true,
		validateLink: (href) => !!sanitizeMarkdownHref(href, { allowRelative: true }),
	})
	hardenMarkdownLinks(markdown, { openExternalInNewTab: true })
	const showNotification = (message, type = 'success') => {
		if (typeof OC?.Notification?.showTemporary === 'function') {
			OC.Notification.showTemporary(message)
			return
		}
		if (type === 'error') {
			// eslint-disable-next-line no-alert
			alert(message)
		}
	}

	const handleApiError = (error, fallbackMessage) => {
		const responseData = error?.response?.data
		const responseStatus = error?.response?.status
		const reason = responseData?.error ? ` (${responseData.error})` : ''
		showNotification(`${fallbackMessage}${responseStatus ? ` [${responseStatus}]` : ''}${reason}`, 'error')
	}

	const state = {
		config: {},
		globalFooterRootPaths: [],
		globalFooterScopePaths: [],
		renderContext: {},
	}

	const refreshRuntimeConfig = () => {
		window.dispatchEvent(new CustomEvent('files-readme-extended:config-updated', {
			detail: {
				config: { ...state.config },
			},
		}))
	}

	const setConfigValue = (key, value) => {
		state.config[key] = value
	}

	const getBasenameList = (zone) => [...document.querySelectorAll(`#frx-fileslist-${zone} .files-readme-extended-settings__list-item[data-filename]`)]
		.map((item) => String(item.dataset.filename || '').trim())
		.filter(Boolean)

	const deriveLegacyGlobalFooterMode = () => {
		if (state.config.global_footer_apply_mode === 'if_missing') {
			return 'if_missing'
		}
		if (state.config.global_footer_apply_mode === 'disabled') {
			return 'disabled'
		}
		return state.config.global_footer_scope_mode === 'subtree' ? 'subtree' : 'override_all'
	}

	const debounce = (fn, delayMs) => {
		let timer = null
		return (...args) => {
			if (timer) {
				clearTimeout(timer)
			}
			timer = setTimeout(() => {
				timer = null
				fn(...args)
			}, delayMs)
		}
	}

	const buildTemplateContext = () => ({
		path: state.globalFooterRootPaths[0] || '/',
		node: null,
		renderContext: state.renderContext,
		currentUser: state.renderContext?.user?.current || {},
		runtimeNc: {
			name: OCA?.Theming?.name || OC?.theme?.name || '',
			slogan: OCA?.Theming?.slogan || OC?.theme?.slogan || '',
			url: window?.location?.origin || '',
		},
	})

	const applyConditionalVisibility = () => {
		const disableWorkspace = state.config.disable_workspace === 'true'
		const priorityMode = state.config.header_priority_mode || 'custom_first'
		const globalFooterApplyMode = state.config.global_footer_apply_mode || 'disabled'
		const globalFooterScopeMode = state.config.global_footer_scope_mode || 'global'

		const priorityRow = document.getElementById('frx-header-priority-mode')?.closest('.files-readme-extended-settings__row')
		const showBothOrderRow = document.getElementById('frx-show-both-order-row')
		const globalFooterScopeRow = document.getElementById('frx-global-footer-scope-row')
		const globalFooterSubtree = document.getElementById('frx-global-footer-subtree-settings')
		const globalFooterFolder = document.getElementById('frx-global-footer-folder-settings')
		const globalFooterPreview = document.getElementById('frx-global-footer-preview-wrap')
		const globalFooterEnabled = globalFooterApplyMode !== 'disabled'

		if (priorityRow) {
			priorityRow.classList.toggle('files-readme-extended-settings__hidden', disableWorkspace)
		}
		if (showBothOrderRow) {
			const showRow = !disableWorkspace && priorityMode === 'show_both'
			showBothOrderRow.classList.toggle('files-readme-extended-settings__hidden', !showRow)
		}
		if (globalFooterScopeRow) {
			globalFooterScopeRow.classList.toggle('files-readme-extended-settings__hidden', !globalFooterEnabled)
		}
		if (globalFooterSubtree) {
			globalFooterSubtree.classList.toggle('files-readme-extended-settings__hidden', !globalFooterEnabled || globalFooterScopeMode !== 'subtree')
		}
		if (globalFooterFolder) {
			globalFooterFolder.classList.toggle('files-readme-extended-settings__hidden', !globalFooterEnabled || globalFooterScopeMode !== 'folder')
		}
		if (globalFooterPreview) {
			globalFooterPreview.classList.toggle('files-readme-extended-settings__hidden', !globalFooterEnabled)
		}
	}

	const updateGlobalFooterPreview = () => {
		const preview = document.getElementById('frx-global-footer-preview')
		const content = document.getElementById('frx-global-footer-content')
		if (!preview || !content) {
			return
		}
		const rendered = applyTemplateVariables(content.value || '', buildTemplateContext())
		preview.innerHTML = rendered.trim()
			? markdown.render(rendered)
			: '<p><em>Keine Vorschau verfügbar.</em></p>'
	}

	const renderTemplateVariableExamples = () => {
		const rows = [...document.querySelectorAll('#frx-template-variables-body [data-variable]')]
		if (rows.length === 0) {
			return
		}
		const examples = getTemplateVariableExamples(buildTemplateContext())
		const map = new Map(examples.map((entry) => [entry.key, entry.example || '']))
		for (const row of rows) {
			const variable = row.dataset.variable
			const cell = row.querySelector('.frx-variable-example')
			if (!cell) {
				continue
			}
			cell.textContent = map.get(variable) || '-'
		}
	}

	const debouncedPreviewUpdate = debounce(updateGlobalFooterPreview, 180)

	const renderGlobalFooterPaths = () => {
		const list = document.getElementById('frx-global-footer-root-paths')
		if (!list) {
			return
		}
		list.innerHTML = ''
		for (const path of state.globalFooterRootPaths) {
			const item = document.createElement('li')
			item.className = 'files-readme-extended-settings__list-item files-readme-extended-settings__list-item--path'
			item.dataset.path = path

			const label = document.createElement('span')
			label.className = 'files-readme-extended-settings__basename'
			label.textContent = path

			const actions = document.createElement('div')
			actions.className = 'files-readme-extended-settings__actions'
			const removeButton = document.createElement('button')
			removeButton.type = 'button'
			removeButton.className = 'frx-global-footer-path-delete icon-delete'
			removeButton.dataset.path = path
			removeButton.setAttribute('aria-label', 'Remove')
			removeButton.addEventListener('click', () => {
				removeGlobalFooterPath(path)
			})
			actions.append(removeButton)
			item.append(label, actions)
			list.appendChild(item)
		}
	}

	const saveGlobalFooterRootPaths = () => postSetting('global_footer_root_paths', JSON.stringify(state.globalFooterRootPaths))
		.then(() => {
			setConfigValue('global_footer_root_paths', [...state.globalFooterRootPaths])
			setConfigValue('global_footer_root_path', state.globalFooterRootPaths[0] || '')
			refreshRuntimeConfig()
			renderGlobalFooterPaths()
			renderTemplateVariableExamples()
			updateGlobalFooterPreview()
		})

	const addGlobalFooterPath = (rawPath) => {
		const normalizedPath = normalizeFolderPath(rawPath, { allowEmpty: true })
		if (!normalizedPath) {
			return
		}
		if (state.globalFooterRootPaths.includes(normalizedPath)) {
			showNotification('Folder is already in the list')
			return
		}
		state.globalFooterRootPaths.push(normalizedPath)
		saveGlobalFooterRootPaths().catch((error) => {
			state.globalFooterRootPaths = state.globalFooterRootPaths.filter((path) => path !== normalizedPath)
			handleApiError(error, 'Folder could not be saved')
		})
	}

	const removeGlobalFooterPath = (pathToRemove) => {
		const previous = [...state.globalFooterRootPaths]
		state.globalFooterRootPaths = state.globalFooterRootPaths.filter((path) => path !== pathToRemove)
		saveGlobalFooterRootPaths().catch((error) => {
			state.globalFooterRootPaths = previous
			renderGlobalFooterPaths()
			handleApiError(error, 'Folder could not be removed')
		})
	}

	const renderGlobalFooterScopePaths = () => {
		const list = document.getElementById('frx-global-footer-scope-paths')
		if (!list) {
			return
		}
		list.innerHTML = ''
		for (const path of state.globalFooterScopePaths) {
			const item = document.createElement('li')
			item.className = 'files-readme-extended-settings__list-item files-readme-extended-settings__list-item--path'
			item.dataset.path = path

			const label = document.createElement('span')
			label.className = 'files-readme-extended-settings__basename'
			label.textContent = path

			const actions = document.createElement('div')
			actions.className = 'files-readme-extended-settings__actions'
			const removeButton = document.createElement('button')
			removeButton.type = 'button'
			removeButton.className = 'frx-global-footer-scope-path-delete icon-delete'
			removeButton.dataset.path = path
			removeButton.setAttribute('aria-label', 'Remove')
			removeButton.addEventListener('click', () => {
				removeGlobalFooterScopePath(path)
			})
			actions.append(removeButton)
			item.append(label, actions)
			list.appendChild(item)
		}
	}

	const saveGlobalFooterScopePaths = () => postSetting('global_footer_scope_paths', JSON.stringify(state.globalFooterScopePaths))
		.then(() => {
			setConfigValue('global_footer_scope_paths', [...state.globalFooterScopePaths])
			setConfigValue('global_footer_scope_path', state.globalFooterScopePaths[0] || '')
			refreshRuntimeConfig()
			renderGlobalFooterScopePaths()
			renderTemplateVariableExamples()
			updateGlobalFooterPreview()
		})

	const addGlobalFooterScopePath = (rawPath) => {
		const normalizedPath = normalizeFolderPath(rawPath, { allowEmpty: true })
		if (!normalizedPath) {
			return
		}
		if (state.globalFooterScopePaths.includes(normalizedPath)) {
			showNotification('Folder is already in the list')
			return
		}
		state.globalFooterScopePaths.push(normalizedPath)
		saveGlobalFooterScopePaths().catch((error) => {
			state.globalFooterScopePaths = state.globalFooterScopePaths.filter((path) => path !== normalizedPath)
			handleApiError(error, 'Folder could not be saved')
		})
	}

	const removeGlobalFooterScopePath = (pathToRemove) => {
		const previous = [...state.globalFooterScopePaths]
		state.globalFooterScopePaths = state.globalFooterScopePaths.filter((path) => path !== pathToRemove)
		saveGlobalFooterScopePaths().catch((error) => {
			state.globalFooterScopePaths = previous
			renderGlobalFooterScopePaths()
			handleApiError(error, 'Folder could not be removed')
		})
	}

	const pickFolderPath = (onSelected) => {
		const fallback = () => {
			const selected = window.prompt('Enter folder path (e.g. /Documents/Projects):', '/')
			if (selected) {
				onSelected(selected)
			}
		}
		if (typeof OC?.dialogs?.filepicker !== 'function') {
			fallback()
			return
		}
		try {
			OC.dialogs.filepicker(
				'Choose folder',
				(path) => {
					if (path) {
						onSelected(path)
					}
				},
				false,
				'httpd/unix-directory',
			)
		} catch (error) {
			handleApiError(error, 'Folder picker could not be opened')
			fallback()
		}
	}

	const updateMoveButtons = (list) => {
		if (!list) {
			return
		}
		const items = [...list.querySelectorAll('.files-readme-extended-settings__list-item')]
		items.forEach((item, index) => {
			const up = item.querySelector('[data-direction="up"]')
			const down = item.querySelector('[data-direction="down"]')
			if (up) {
				up.disabled = index === 0
			}
			if (down) {
				down.disabled = index === items.length - 1
			}
		})
	}

	const replaceZoneListItems = (zone, items = []) => {
		const list = document.getElementById(`frx-fileslist-${zone}`)
		if (!list) {
			return
		}
		list.innerHTML = ''
		for (const itemEntry of items) {
			const listItem = buildListItem(zone, itemEntry)
			list.appendChild(listItem)
			bindDelete(listItem.querySelector('.frx-fileslist-delete'))
			bindMove(listItem.querySelectorAll('.frx-fileslist-move')[0])
			bindMove(listItem.querySelectorAll('.frx-fileslist-move')[1])
			bindHiddenToggle(listItem.querySelector('.frx-fileslist-hidden'))
			bindIgnoreCaseToggle(listItem.querySelector('.frx-fileslist-ignorecase'))
		}
		updateMoveButtons(list)
	}

	const buildListItem = (zone, entryInput) => {
		const entry = typeof entryInput === 'string'
			? { name: entryInput, allowHidden: false, ignoreCase: false }
			: {
				name: entryInput?.name || '',
				allowHidden: entryInput?.allowHidden === true,
				ignoreCase: entryInput?.ignoreCase === true,
			}
		const basename = entry.name

		const listItem = document.createElement('li')
		listItem.id = `frx-fileslist-${zone}-${basename}`
		listItem.className = 'files-readme-extended-settings__list-item'
		listItem.dataset.zone = zone
		listItem.dataset.filename = basename

		const name = document.createElement('span')
		name.className = 'files-readme-extended-settings__basename'
		name.textContent = basename

		const actions = document.createElement('div')
		actions.className = 'files-readme-extended-settings__actions'

		const hiddenToggle = document.createElement('label')
		hiddenToggle.className = 'files-readme-extended-settings__hidden-toggle'

		const hiddenCheckbox = document.createElement('input')
		hiddenCheckbox.type = 'checkbox'
		hiddenCheckbox.className = 'frx-fileslist-hidden'
		hiddenCheckbox.dataset.zone = zone
		hiddenCheckbox.dataset.filename = basename
		hiddenCheckbox.checked = entry.allowHidden

		const hiddenText = document.createElement('span')
		hiddenText.textContent = 'Allow hidden (.basename.md)'
		hiddenToggle.append(hiddenCheckbox, hiddenText)

		const ignoreCaseToggle = document.createElement('label')
		ignoreCaseToggle.className = 'files-readme-extended-settings__hidden-toggle'

		const ignoreCaseCheckbox = document.createElement('input')
		ignoreCaseCheckbox.type = 'checkbox'
		ignoreCaseCheckbox.className = 'frx-fileslist-ignorecase'
		ignoreCaseCheckbox.dataset.zone = zone
		ignoreCaseCheckbox.dataset.filename = basename
		ignoreCaseCheckbox.checked = entry.ignoreCase

		const ignoreCaseText = document.createElement('span')
		ignoreCaseText.textContent = 'Ignore case (HEADER == header)'
		ignoreCaseToggle.append(ignoreCaseCheckbox, ignoreCaseText)

		const moveUp = document.createElement('button')
		moveUp.type = 'button'
		moveUp.className = 'frx-fileslist-move icon-triangle-n'
		moveUp.dataset.zone = zone
		moveUp.dataset.filename = basename
		moveUp.dataset.direction = 'up'
		moveUp.setAttribute('aria-label', 'Move up')

		const moveDown = document.createElement('button')
		moveDown.type = 'button'
		moveDown.className = 'frx-fileslist-move icon-triangle-s'
		moveDown.dataset.zone = zone
		moveDown.dataset.filename = basename
		moveDown.dataset.direction = 'down'
		moveDown.setAttribute('aria-label', 'Move down')

		const remove = document.createElement('button')
		remove.type = 'button'
		remove.className = 'frx-fileslist-delete icon-delete'
		remove.dataset.zone = zone
		remove.dataset.filename = basename
		remove.setAttribute('aria-label', 'Remove')

		actions.append(moveUp, moveDown, remove)
		listItem.append(name, hiddenToggle, ignoreCaseToggle, actions)
		return listItem
	}

	const postSetting = (key, value) => {
		const params = new URLSearchParams()
		params.append('key', key)
		params.append('value', value)

		return axios.post(generateUrl('/apps/files_readme_extended/config'), params, {
			headers: {
				'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
			},
		})
	}

	const bindCheckbox = (id, key) => {
		const element = document.getElementById(id)
		if (!element) {
			return
		}

		element.addEventListener('change', (event) => {
			const value = event.target.checked ? 'true' : 'false'
			postSetting(key, value)
				.then(() => {
					setConfigValue(key, value)
					if (key === 'disable_workspace') {
						applyConditionalVisibility()
					}
					refreshRuntimeConfig()
				})
				.catch((error) => {
					handleApiError(error, 'Setting could not be saved')
					event.target.checked = !event.target.checked
				})
		})
	}

	const bindHeightInput = (id, key) => {
		const element = document.getElementById(id)
		if (!element) {
			return
		}

		const save = () => {
			const value = element.value.trim()
			if (!value) {
				return
			}
			postSetting(key, value)
				.then(() => {
					setConfigValue(key, value)
					refreshRuntimeConfig()
				})
				.catch((error) => {
					handleApiError(error, 'Height could not be saved')
				})
		}

		element.addEventListener('change', save)
		element.addEventListener('blur', save)
	}

	const bindSelect = (id, key) => {
		const element = document.getElementById(id)
		if (!element) {
			return
		}

		element.addEventListener('change', () => {
			const value = element.value
			postSetting(key, value)
				.then(() => {
					setConfigValue(key, value)
					if (key === 'global_footer_apply_mode' || key === 'global_footer_scope_mode') {
						setConfigValue('global_footer_mode', deriveLegacyGlobalFooterMode())
					}
					applyConditionalVisibility()
					renderTemplateVariableExamples()
					updateGlobalFooterPreview()
					refreshRuntimeConfig()
				})
				.catch((error) => {
					handleApiError(error, 'Setting could not be saved')
				})
		})
	}

	const bindTextarea = (id, key) => {
		const element = document.getElementById(id)
		if (!element) {
			return
		}

		const save = () => {
			const value = element.value
			postSetting(key, value)
				.then(() => {
					setConfigValue(key, value)
					renderTemplateVariableExamples()
					updateGlobalFooterPreview()
					refreshRuntimeConfig()
				})
				.catch((error) => {
					handleApiError(error, 'Text could not be saved')
				})
		}

		element.addEventListener('change', save)
		element.addEventListener('blur', save)
		element.addEventListener('input', debouncedPreviewUpdate)
	}

	bindCheckbox('frx-disable-workspace', 'disable_workspace')
	bindCheckbox('frx-header-editable', 'header_editable')
	bindCheckbox('frx-footer-editable', 'footer_editable')
	bindCheckbox('frx-header-show-fade-overlay', 'header_show_fade_overlay')
	bindCheckbox('frx-footer-show-fade-overlay', 'footer_show_fade_overlay')
	bindHeightInput('frx-header-collapsed-height', 'header_collapsed_height')
	bindHeightInput('frx-header-focused-height', 'header_focused_height')
	bindHeightInput('frx-footer-collapsed-height', 'footer_collapsed_height')
	bindHeightInput('frx-footer-focused-height', 'footer_focused_height')
	bindSelect('frx-header-priority-mode', 'header_priority_mode')
	bindSelect('frx-show-both-order', 'show_both_order')
	bindSelect('frx-header-basename-display-mode', 'header_basename_display_mode')
	bindSelect('frx-footer-basename-display-mode', 'footer_basename_display_mode')
	bindSelect('frx-global-footer-apply-mode', 'global_footer_apply_mode')
	bindSelect('frx-global-footer-scope-mode', 'global_footer_scope_mode')
	bindTextarea('frx-global-footer-content', 'global_footer_content')

	const bindDelete = (element) => {
		element?.addEventListener('click', (event) => {
			const button = event.currentTarget
			const zone = button.dataset.zone
			const fileName = button.dataset.filename
			const listItem = button.closest('.files-readme-extended-settings__list-item')
			const list = listItem?.closest('.files-readme-extended-settings__list')

			axios
				.delete(
					generateUrl(
						`/apps/files_readme_extended/config/filenames/${encodeURIComponent(zone)}/${encodeURIComponent(fileName)}`,
					),
				)
				.then(() => {
					listItem?.remove()
					updateMoveButtons(list)
				})
				.catch((error) => {
					handleApiError(error, 'Basename could not be removed')
				})
		})
	}

	document.querySelectorAll('.frx-fileslist-delete').forEach(bindDelete)

	const bindMove = (element) => {
		element?.addEventListener('click', (event) => {
			const button = event.currentTarget
			const zone = button.dataset.zone
			const fileName = button.dataset.filename
			const direction = button.dataset.direction
			const listItem = button.closest('.files-readme-extended-settings__list-item')
			const list = listItem?.closest('.files-readme-extended-settings__list')
			if (!listItem || !list || !zone || !fileName || !direction) {
				return
			}

			axios
				.patch(
					generateUrl(
						`/apps/files_readme_extended/config/filenames/${encodeURIComponent(zone)}/${encodeURIComponent(fileName)}/move/${encodeURIComponent(direction)}`,
					),
				)
				.then(() => {
					const sibling = direction === 'up' ? listItem.previousElementSibling : listItem.nextElementSibling
					if (!sibling) {
						return
					}
					if (direction === 'up') {
						list.insertBefore(listItem, sibling)
					} else {
						list.insertBefore(sibling, listItem)
					}
					updateMoveButtons(list)
				})
				.catch((error) => {
					handleApiError(error, 'Basename could not be moved')
				})
		})
	}

	document.querySelectorAll('.frx-fileslist-move').forEach(bindMove)

	const bindHiddenToggle = (element) => {
		element?.addEventListener('change', (event) => {
			const checkbox = event.currentTarget
			const zone = checkbox.dataset.zone
			const fileName = checkbox.dataset.filename
			const allowHidden = checkbox.checked ? 'true' : 'false'
			axios.patch(
				generateUrl(
					`/apps/files_readme_extended/config/filenames/${encodeURIComponent(zone)}/${encodeURIComponent(fileName)}/hidden/${encodeURIComponent(allowHidden)}`,
				),
			).catch((error) => {
				checkbox.checked = !checkbox.checked
				handleApiError(error, 'Hidden option could not be saved')
			})
		})
	}

	document.querySelectorAll('.frx-fileslist-hidden').forEach(bindHiddenToggle)

	const bindIgnoreCaseToggle = (element) => {
		element?.addEventListener('change', (event) => {
			const checkbox = event.currentTarget
			const zone = checkbox.dataset.zone
			const fileName = checkbox.dataset.filename
			const ignoreCase = checkbox.checked ? 'true' : 'false'
			if (!zone || !fileName) {
				return
			}
			if (ignoreCase === 'true') {
				const duplicates = getBasenameList(zone)
					.filter((name) => name !== fileName && name.toLowerCase() === fileName.toLowerCase())
				if (duplicates.length > 0) {
					checkbox.checked = false
					showNotification(`Ignore case will merge with ${duplicates.join(', ')}`, 'success')
				}
			}
			axios.patch(
				generateUrl(
					`/apps/files_readme_extended/config/filenames/${encodeURIComponent(zone)}/${encodeURIComponent(fileName)}/ignorecase/${encodeURIComponent(ignoreCase)}`,
				),
			).then(() => {
				axios.get(generateUrl('/apps/files_readme_extended/config')).then((response) => {
					const key = zone === 'header' ? 'fileslist_header' : 'fileslist_footer'
					replaceZoneListItems(zone, response.data?.[key] || [])
				}).catch(() => {})
			}).catch((error) => {
				checkbox.checked = !checkbox.checked
				const apiError = error?.response?.data?.error
				const conflicts = error?.response?.data?.conflicts
				if (apiError === 'ignore_case_conflict' && Array.isArray(conflicts) && conflicts.length > 0) {
					showNotification(`Ignore case not possible: conflict with ${conflicts.join(', ')}`, 'error')
					return
				}
				handleApiError(error, 'Case option could not be saved')
			})
		})
	}

	document.querySelectorAll('.frx-fileslist-ignorecase').forEach(bindIgnoreCaseToggle)

	const addFilename = (zone, inputId, listId) => {
		const submit = document.getElementById(`frx-fileslist-submit-${zone}`)
		const input = document.getElementById(inputId)
		const list = document.getElementById(listId)
		if (!submit || !input || !list) {
			return
		}

		submit.addEventListener('click', () => {
			const rawValue = input.value.trim()
			if (!rawValue) {
				return
			}
			const normalizedBasename = normalizeBasename(rawValue)
			if (!normalizedBasename) {
				showNotification('Invalid basename', 'error')
				return
			}
			const existing = getBasenameList(zone)
			if (existing.includes(normalizedBasename)) {
				showNotification(`Basename ${normalizedBasename} already exists`, 'error')
				return
			}

			axios
				.put(
					generateUrl(
						`/apps/files_readme_extended/config/filenames/${zone}/${encodeURIComponent(rawValue)}`,
					),
				)
				.then((response) => {
					const items = response.data?.items
					if (Array.isArray(items)) {
						replaceZoneListItems(zone, items)
					} else {
						const basename = response.data?.basename || rawValue.replace(/\.(md|markdown)$/i, '')
						const listItem = buildListItem(zone, response.data?.entry || basename)
						list.appendChild(listItem)
						bindDelete(listItem.querySelector('.frx-fileslist-delete'))
						bindMove(listItem.querySelectorAll('.frx-fileslist-move')[0])
						bindMove(listItem.querySelectorAll('.frx-fileslist-move')[1])
						bindHiddenToggle(listItem.querySelector('.frx-fileslist-hidden'))
						bindIgnoreCaseToggle(listItem.querySelector('.frx-fileslist-ignorecase'))
						updateMoveButtons(list)
					}
					showNotification(response.data?.merged ? 'Basenames merged' : 'Basename saved')
					input.value = ''
				})
				.catch((error) => {
					const apiError = error?.response?.data?.error
					if (apiError === 'duplicate_basename') {
						showNotification(`Basename ${normalizedBasename} already exists`, 'error')
						return
					}
					if (apiError === 'ignore_case_conflict') {
						const conflicts = error?.response?.data?.conflicts
						if (Array.isArray(conflicts) && conflicts.length > 0) {
							showNotification(`Basename conflicts with ignore-case entry: ${conflicts.join(', ')}`, 'error')
							return
						}
						showNotification('Ignore case conflict with existing basename', 'error')
						return
					}
					handleApiError(error, 'Basename could not be added')
				})
		})
	}

	addFilename('header', 'frx-fileslist-name-header', 'frx-fileslist-header')
	addFilename('footer', 'frx-fileslist-name-footer', 'frx-fileslist-footer')
	updateMoveButtons(document.getElementById('frx-fileslist-header'))
	updateMoveButtons(document.getElementById('frx-fileslist-footer'))

	const globalFooterApplyMode = document.getElementById('frx-global-footer-apply-mode')
	const globalFooterScopeMode = document.getElementById('frx-global-footer-scope-mode')
	const disableWorkspace = document.getElementById('frx-disable-workspace')
	const settingsRoot = document.getElementById('files-readme-extended-settings')
	const headerPriorityMode = document.getElementById('frx-header-priority-mode')
	const showBothOrder = document.getElementById('frx-show-both-order')
	const addRootPathButton = document.getElementById('frx-global-footer-root-path-add')
	const rootPathInput = document.getElementById('frx-global-footer-root-path-input')
	const pickRootPathButton = document.getElementById('frx-global-footer-root-path-pick')
	const addScopePathButton = document.getElementById('frx-global-footer-scope-path-add')
	const scopePathInput = document.getElementById('frx-global-footer-scope-path-input')
	const pickScopePathButton = document.getElementById('frx-global-footer-scope-path-pick')
	const globalFooterContent = document.getElementById('frx-global-footer-content')
	const headerFadeOverlay = document.getElementById('frx-header-show-fade-overlay')
	const footerFadeOverlay = document.getElementById('frx-footer-show-fade-overlay')
	const headerBasenameDisplayMode = document.getElementById('frx-header-basename-display-mode')
	const footerBasenameDisplayMode = document.getElementById('frx-footer-basename-display-mode')

	if (settingsRoot?.dataset?.renderContext) {
		try {
			const parsed = JSON.parse(settingsRoot.dataset.renderContext)
			if (parsed && typeof parsed === 'object') {
				state.renderContext = parsed
			}
		} catch {
			state.renderContext = {}
		}
	}

	setConfigValue('disable_workspace', disableWorkspace?.checked ? 'true' : 'false')
	setConfigValue('header_priority_mode', headerPriorityMode?.value || 'custom_first')
	setConfigValue('show_both_order', showBothOrder?.value || 'custom_above')
	setConfigValue('global_footer_apply_mode', globalFooterApplyMode?.value || 'disabled')
	setConfigValue('global_footer_scope_mode', globalFooterScopeMode?.value || 'global')
	setConfigValue('global_footer_mode', deriveLegacyGlobalFooterMode())
	setConfigValue('global_footer_content', globalFooterContent?.value || '')
	setConfigValue('header_show_fade_overlay', headerFadeOverlay?.checked ? 'true' : 'false')
	setConfigValue('footer_show_fade_overlay', footerFadeOverlay?.checked ? 'true' : 'false')
	setConfigValue('header_basename_display_mode', headerBasenameDisplayMode?.value || 'highest_only')
	setConfigValue('footer_basename_display_mode', footerBasenameDisplayMode?.value || 'highest_only')

	const initialRootPaths = [...document.querySelectorAll('#frx-global-footer-root-paths [data-path]')]
		.map((element) => normalizeFolderPath(element.dataset.path, { allowEmpty: true }))
		.filter(Boolean)
	state.globalFooterRootPaths = [...new Set(initialRootPaths)]
	setConfigValue('global_footer_root_paths', [...state.globalFooterRootPaths])
	setConfigValue('global_footer_root_path', state.globalFooterRootPaths[0] || '')

	const initialScopePaths = [...document.querySelectorAll('#frx-global-footer-scope-paths [data-path]')]
		.map((element) => normalizeFolderPath(element.dataset.path, { allowEmpty: true }))
		.filter(Boolean)
	state.globalFooterScopePaths = [...new Set(initialScopePaths)]
	setConfigValue('global_footer_scope_paths', [...state.globalFooterScopePaths])
	setConfigValue('global_footer_scope_path', state.globalFooterScopePaths[0] || '')

	renderGlobalFooterPaths()
	renderGlobalFooterScopePaths()
	applyConditionalVisibility()
	renderTemplateVariableExamples()
	updateGlobalFooterPreview()

	addRootPathButton?.addEventListener('click', () => {
		const value = rootPathInput?.value || ''
		addGlobalFooterPath(value)
		if (rootPathInput) {
			rootPathInput.value = ''
		}
	})

	rootPathInput?.addEventListener('keydown', (event) => {
		if (event.key !== 'Enter') {
			return
		}
		event.preventDefault()
		addRootPathButton?.click()
	})

	pickRootPathButton?.addEventListener('click', () => {
		pickFolderPath((path) => addGlobalFooterPath(path))
	})

	addScopePathButton?.addEventListener('click', () => {
		const value = scopePathInput?.value || ''
		addGlobalFooterScopePath(value)
		if (scopePathInput) {
			scopePathInput.value = ''
		}
	})

	scopePathInput?.addEventListener('keydown', (event) => {
		if (event.key !== 'Enter') {
			return
		}
		event.preventDefault()
		addScopePathButton?.click()
	})

	pickScopePathButton?.addEventListener('click', () => {
		pickFolderPath((path) => addGlobalFooterScopePath(path))
	})

	const resetConfirmDialog = document.getElementById('frx-reset-confirm-dialog')
	const resetConfirmAccept = document.getElementById('frx-reset-confirm-accept')
	const resetConfirmCancel = document.getElementById('frx-reset-confirm-cancel')
	const resetConfirmBackdrop = resetConfirmDialog?.querySelector('[data-frx-reset-cancel]')

	const confirmResetSettings = () => new Promise((resolve) => {
		if (!resetConfirmDialog || !resetConfirmAccept || !resetConfirmCancel) {
			resolve(window.confirm('Reset all README Extended settings to installation defaults? This cannot be undone.'))
			return
		}

		const cleanup = () => {
			resetConfirmDialog.classList.add('files-readme-extended-settings__hidden')
			resetConfirmDialog.setAttribute('aria-hidden', 'true')
			resetConfirmAccept.removeEventListener('click', onAccept)
			resetConfirmCancel.removeEventListener('click', onCancel)
			resetConfirmBackdrop?.removeEventListener('click', onCancel)
			document.removeEventListener('keydown', onKeyDown)
		}

		const onAccept = () => {
			cleanup()
			resolve(true)
		}
		const onCancel = () => {
			cleanup()
			resolve(false)
		}
		const onKeyDown = (event) => {
			if (event.key === 'Escape') {
				onCancel()
			}
		}

		resetConfirmDialog.classList.remove('files-readme-extended-settings__hidden')
		resetConfirmDialog.setAttribute('aria-hidden', 'false')
		resetConfirmAccept.addEventListener('click', onAccept)
		resetConfirmCancel.addEventListener('click', onCancel)
		resetConfirmBackdrop?.addEventListener('click', onCancel)
		document.addEventListener('keydown', onKeyDown)
		resetConfirmCancel.focus()
	})

	const resetSettingsButton = document.getElementById('frx-reset-settings')
	resetSettingsButton?.addEventListener('click', async () => {
		const confirmed = await confirmResetSettings()
		if (!confirmed) {
			return
		}

		resetSettingsButton.disabled = true
		try {
			const response = await axios.post(generateUrl('/apps/files_readme_extended/config/reset'))
			if (response?.data && typeof response.data === 'object') {
				Object.assign(state.config, response.data)
				refreshRuntimeConfig()
			}
			showNotification('Settings were reset to installation defaults')
			window.location.reload()
		} catch (error) {
			resetSettingsButton.disabled = false
			handleApiError(error, 'Settings could not be reset')
		}
	})

})
