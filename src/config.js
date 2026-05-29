import axios from '@nextcloud/axios'
import { generateUrl } from '@nextcloud/router'

document.addEventListener('DOMContentLoaded', () => {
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

	const buildListItem = (zone, basename) => {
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
		listItem.append(name, actions)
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
			postSetting(key, event.target.checked ? 'true' : 'false')
				.catch((error) => {
					handleApiError(error, 'Einstellung konnte nicht gespeichert werden')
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
			postSetting(key, value).catch((error) => {
				handleApiError(error, 'Höhe konnte nicht gespeichert werden')
			})
		}

		element.addEventListener('change', save)
		element.addEventListener('blur', save)
	}

	bindCheckbox('frx-disable-workspace', 'disable_workspace')
	bindCheckbox('frx-header-editable', 'header_editable')
	bindCheckbox('frx-footer-editable', 'footer_editable')
	bindHeightInput('frx-header-collapsed-height', 'header_collapsed_height')
	bindHeightInput('frx-header-focused-height', 'header_focused_height')
	bindHeightInput('frx-footer-collapsed-height', 'footer_collapsed_height')
	bindHeightInput('frx-footer-focused-height', 'footer_focused_height')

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
					handleApiError(error, 'Basename konnte nicht entfernt werden')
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
					handleApiError(error, 'Basename konnte nicht verschoben werden')
				})
		})
	}

	document.querySelectorAll('.frx-fileslist-move').forEach(bindMove)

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

			axios
				.put(
					generateUrl(
						`/apps/files_readme_extended/config/filenames/${zone}/${encodeURIComponent(rawValue)}`,
					),
				)
				.then((response) => {
					const basename = response.data?.basename || rawValue.replace(/\.(md|markdown)$/i, '')
					if (document.getElementById(`frx-fileslist-${zone}-${basename}`)) {
						input.value = ''
						return
					}

					const listItem = buildListItem(zone, basename)
					list.appendChild(listItem)
					bindDelete(listItem.querySelector('.frx-fileslist-delete'))
					bindMove(listItem.querySelectorAll('.frx-fileslist-move')[0])
					bindMove(listItem.querySelectorAll('.frx-fileslist-move')[1])
					updateMoveButtons(list)
					showNotification('Basename gespeichert')
					input.value = ''
				})
				.catch((error) => {
					handleApiError(error, 'Basename konnte nicht hinzugefügt werden')
				})
		})
	}

	addFilename('header', 'frx-fileslist-name-header', 'frx-fileslist-header')
	addFilename('footer', 'frx-fileslist-name-footer', 'frx-fileslist-footer')
	updateMoveButtons(document.getElementById('frx-fileslist-header'))
	updateMoveButtons(document.getElementById('frx-fileslist-footer'))
})
