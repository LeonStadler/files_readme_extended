<template>
	<EditableMarkdownZone v-if="fileName !== null && fileName !== undefined && fileNode"
		:zone="zone"
		:file-node="fileNode"
		:folder-path="normalizedPath"
		:preview-content="content || ''"
		:mode="mode"
		:editable="zoneEditable"
		:collapsed-height="zoneCollapsedHeight"
		:focused-height="zoneFocusedHeight"
		@editor-unavailable="onTextEditorUnavailable"
		@file-removed="onZoneFileRemoved" />
</template>

<script>
import axios from '@nextcloud/axios'
import { subscribe, unsubscribe } from '@nextcloud/event-bus'
import { generateUrl } from '@nextcloud/router'
import EditableMarkdownZone from '../components/EditableMarkdownZone.vue'
import logger from '../logger.js'
import { normalizePath } from '../utils/constants.js'
import { electNodeByName, getCandidateFileNames } from '../utils/fileSelection.js'
import { createTimeoutSignal, listDirectoryDav } from '../utils/listDirectoryDav.js'
import { isTextEditorAvailable } from '../utils/textEditor.js'

export default {
	name: 'ZoneView',
	components: {
		EditableMarkdownZone,
	},
	props: {
		zone: {
			type: String,
			required: true,
			validator: (value) => value === 'header' || value === 'footer',
		},
		mode: {
			type: String,
			default: 'private',
		},
	},
	data() {
		return {
			config: {},
			fileName: null,
			fileNode: null,
			fileTableView: null,
			path: '/',
			content: null,
			cachedContents: null,
			textEditorForcedOff: false,
		}
	},
	computed: {
		candidateFileNames() {
			return getCandidateFileNames(this.config, this.zone)
		},
		normalizedPath() {
			return normalizePath(this.path)
		},
		zoneEditable() {
			if (this.textEditorForcedOff || this.mode !== 'private' || !isTextEditorAvailable()) {
				return false
			}
			const key = this.zone === 'header' ? 'header_editable' : 'footer_editable'
			return this.config?.[key] !== 'false'
		},
		zoneCollapsedHeight() {
			const key = this.zone === 'header' ? 'header_collapsed_height' : 'footer_collapsed_height'
			return this.config?.[key] || '30vh'
		},
		zoneFocusedHeight() {
			const key = this.zone === 'header' ? 'header_focused_height' : 'footer_focused_height'
			return this.config?.[key] || '50vh'
		},
	},
	watch: {
		path() {
			this.cachedContents = null
			this.fileNode = null
			this.textEditorForcedOff = false
			this.refresh().catch(() => {})
		},
		config: {
			deep: true,
			handler() {
				this.refresh().catch(() => {})
			},
		},
	},
	mounted() {
		this.onListUpdated = ({ view, folder, contents }) => {
			if (!folder || !contents) {
				return
			}

			if (normalizePath(folder.path) !== this.normalizedPath) {
				return
			}
			if (this.fileTableView?.id && view?.id && view.id !== this.fileTableView.id) {
				return
			}

			this.cachedContents = contents
			this.refresh().catch(() => {})
		}

		subscribe('files:list:updated', this.onListUpdated)
		this.refresh().catch(() => {})
	},
	beforeDestroy() {
		if (this.onListUpdated) {
			unsubscribe('files:list:updated', this.onListUpdated)
		}
	},
	methods: {
		async refresh() {
			this.content = await this.fillContent()
		},
		async fillContent() {
			const elected = await this.getElectedFile()
			if (!elected) {
				this.fileName = null
				this.fileNode = null
				return null
			}

			this.fileName = elected.name
			this.fileNode = elected.node
			return this.getFile()
		},
		onTextEditorUnavailable() {
			this.textEditorForcedOff = true
		},
		onZoneFileRemoved() {
			this.fileName = null
			this.fileNode = null
			this.content = null
		},
		async getDirectoryContents() {
			if (this.cachedContents && this.cachedContents.length > 0) {
				return this.cachedContents
			}

			if (this.mode === 'public') {
				const files = OCA?.Sharing?.PublicApp?.fileList?.files
				return Array.isArray(files) ? files : []
			}

			const path = normalizePath(this.path)
			const timeout = createTimeoutSignal(30_000)
			try {
				if (this.fileTableView?.getContents) {
					const { contents } = await this.fileTableView.getContents(path, {
						signal: timeout.signal,
					})
					return contents || []
				}
			} catch (error) {
				logger.debug('[' + this.zone + '] getContents failed for ' + path, { error })
			} finally {
				timeout.cancel()
			}

			const davTimeout = createTimeoutSignal(30_000)
			try {
				return await listDirectoryDav(path, davTimeout.signal)
			} finally {
				davTimeout.cancel()
			}
		},
		async getElectedFile() {
			if (this.candidateFileNames.length === 0) {
				return null
			}

			const contents = await this.getDirectoryContents()
			const elected = electNodeByName(contents, this.candidateFileNames)
			if (!elected) {
				return null
			}
			return { name: elected.fileName, node: elected.node }
		},
		async getFile() {
			let url

			if (this.mode === 'public') {
				const token = document.getElementById('sharingToken')?.value
				if (!token) {
					return null
				}
				url = generateUrl('/s/{token}/download?path={path}&files={file}', {
					token,
					path: this.path,
					file: this.fileName,
				})
			} else {
				const dir = normalizePath(this.path).replace('?', '%3F')
				const fileName = this.fileName.replace('?', '%3F')
				url = OC.linkToRemoteBase('files' + dir + '/' + fileName)
			}

			const response = await axios.get(url)
			return response.data
		},
	},
}
</script>
