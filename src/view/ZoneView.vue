<template>
	<EditableMarkdownZone v-if="fileName !== null && fileName !== undefined"
		:zone="zone"
		:file-node="fileNode"
		:folder-path="normalizedPath"
		:preview-content="renderedContent || ''"
		:mode="mode"
		:editable="zoneEditable"
		:collapsed-height="zoneCollapsedHeight"
		:focused-height="zoneFocusedHeight"
		:show-fade-overlay="showFadeOverlay"
		@editor-unavailable="onTextEditorUnavailable"
		@request-refresh="onEditorRequestRefresh"
		@file-removed="onZoneFileRemoved" />
</template>

<script>
import axios from '@nextcloud/axios'
import { subscribe, unsubscribe } from '@nextcloud/event-bus'
import { loadState } from '@nextcloud/initial-state'
import { generateUrl } from '@nextcloud/router'
import EditableMarkdownZone from '../components/EditableMarkdownZone.vue'
import logger from '../logger.js'
import { normalizePath } from '../utils/constants.js'
import { electNodesByBasenames, getConfiguredBasenames } from '../utils/fileSelection.js'
import { createTimeoutSignal, listDirectoryDav } from '../utils/listDirectoryDav.js'
import { applyTemplateVariables as renderTemplateVariables } from '../utils/templateVariables.js'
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
			fileSource: 'local',
			fileTableView: null,
			path: '/',
			content: '',
			renderedContent: '',
			cachedContents: null,
			textEditorForcedOff: false,
		}
	},
	computed: {
		configuredBasenames() {
			return getConfiguredBasenames(this.config, this.zone)
		},
		normalizedPath() {
			return normalizePath(this.path)
		},
		zoneEditable() {
			if (this.textEditorForcedOff || this.mode !== 'private' || !isTextEditorAvailable()) {
				return false
			}
			if (this.fileSource === 'global' || this.fileSource === 'local_all') {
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
		showFadeOverlay() {
			const zoneKey = this.zone === 'header' ? 'header_show_fade_overlay' : 'footer_show_fade_overlay'
			const zoneValue = this.config?.[zoneKey]
			if (zoneValue === 'true' || zoneValue === 'false') {
				return zoneValue !== 'false'
			}
			return this.config?.show_fade_overlay !== 'false'
		},
		globalFooterApplyMode() {
			return this.config?.global_footer_apply_mode || this.config?.global_footer_mode || 'disabled'
		},
		globalFooterScopeMode() {
			return this.config?.global_footer_scope_mode || 'global'
		},
		globalFooterScopePaths() {
			const configured = Array.isArray(this.config?.global_footer_scope_paths)
				? this.config.global_footer_scope_paths
				: []
			if (configured.length > 0) {
				return configured.map((path) => normalizePath(path)).filter(Boolean)
			}
			const legacyPath = normalizePath(this.config?.global_footer_scope_path || '')
			return legacyPath ? [legacyPath] : []
		},
		globalFooterContent() {
			return this.config?.global_footer_content || ''
		},
		globalFooterRootPaths() {
			const configured = Array.isArray(this.config?.global_footer_root_paths)
				? this.config.global_footer_root_paths
				: []
			if (configured.length > 0) {
				return configured.map((path) => normalizePath(path)).filter(Boolean)
			}
			const legacyPath = normalizePath(this.config?.global_footer_root_path || '')
			return legacyPath ? [legacyPath] : []
		},
		renderContext() {
			return this.config?.render_context || {}
		},
		basenameDisplayMode() {
			const key = this.zone === 'header' ? 'header_basename_display_mode' : 'footer_basename_display_mode'
			return this.config?.[key] || 'highest_only'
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
			const state = await this.fillContent()
			this.content = state.content
			this.renderedContent = renderTemplateVariables(state.content, {
				path: this.normalizedPath,
				node: state.node,
				renderContext: this.renderContext,
				currentUser: loadState('core', 'user', {}),
				runtimeNc: {
					name: OCA?.Theming?.name || OC?.theme?.name || '',
					slogan: OCA?.Theming?.slogan || OC?.theme?.slogan || '',
					url: window?.location?.origin || '',
				},
			})
		},
		async fillContent() {
			const electedFiles = await this.getElectedFiles()
			const elected = electedFiles[0] || null
			if (this.zone === 'footer') {
				const globalFooter = this.resolveGlobalFooter(elected)
				if (globalFooter) {
					this.fileName = globalFooter.fileName
					this.fileNode = null
					this.fileSource = 'global'
					return { content: globalFooter.content, node: null }
				}
			}

			if (!elected) {
				this.fileName = null
				this.fileNode = null
				this.fileSource = 'local'
				return { content: '', node: null }
			}

			this.fileName = elected.name
			this.fileNode = elected.node
			this.fileSource = electedFiles.length > 1 ? 'local_all' : 'local'
			if (electedFiles.length > 1) {
				const chunks = []
				for (const selected of electedFiles) {
					const content = await this.getFile(selected.name, selected.node)
					if (content) {
						chunks.push(content)
					}
				}
				return { content: chunks.join('\n\n---\n\n'), node: elected.node }
			}
			return { content: await this.getFile(elected.name, elected.node), node: elected.node }
		},
		onTextEditorUnavailable() {
			this.textEditorForcedOff = true
		},
		onZoneFileRemoved() {
			this.fileName = null
			this.fileNode = null
			this.content = ''
			this.renderedContent = ''
			this.fileSource = 'local'
		},
		async onEditorRequestRefresh() {
			this.cachedContents = null
			await this.refresh()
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
		async getElectedFiles() {
			if (this.configuredBasenames.length === 0) {
				return []
			}
			const contents = await this.getDirectoryContents()
			const elected = electNodesByBasenames(contents, this.configuredBasenames)
			if (this.basenameDisplayMode === 'show_all') {
				return elected.map((entry) => ({ name: entry.fileName, node: entry.node }))
			}
			const first = elected[0]
			return first ? [{ name: first.fileName, node: first.node }] : []
		},
		async getFile(selectedFileName = this.fileName, selectedNode = this.fileNode) {
			let url

			if (this.mode === 'public') {
				const token = document.getElementById('sharingToken')?.value
				if (!token) {
					return null
				}
				url = generateUrl('/s/{token}/download?path={path}&files={file}', {
					token,
					path: this.path,
					file: selectedFileName,
				})
			} else {
				const dir = normalizePath(this.path).replace('?', '%3F')
				const fileName = selectedFileName.replace('?', '%3F')
				url = OC.linkToRemoteBase('files' + dir + '/' + fileName)
			}

			const cacheKey = selectedNode?.etag || selectedNode?.mtime || Date.now()
			url += (url.includes('?') ? '&' : '?') + `frxv=${encodeURIComponent(String(cacheKey))}`
			const response = await axios.get(url)
			return String(response.data || '')
		},
		resolveGlobalFooter(localSelection) {
			if (!this.globalFooterContent || this.zone !== 'footer') {
				return null
			}

			const applyMode = this.globalFooterApplyMode
			if (applyMode === 'disabled') {
				return null
			}

			const currentPath = normalizePath(this.path)
			const scopeMode = this.globalFooterScopeMode
			let scopeMatches = true
			if (scopeMode === 'subtree') {
				scopeMatches = this.globalFooterRootPaths.some((rootPath) => (
					rootPath === '/'
					|| currentPath === rootPath
					|| currentPath.startsWith(rootPath + '/')
				))
			}
			if (scopeMode === 'folder') {
				scopeMatches = this.globalFooterScopePaths.some((scopePath) => currentPath === scopePath)
			}
			if (!scopeMatches) {
				return null
			}
			if (applyMode === 'if_missing' && localSelection) {
				return null
			}
			if (applyMode === 'override_all' || applyMode === 'if_missing') {
				return {
					fileName: '__global_footer__',
					content: this.globalFooterContent,
				}
			}

			return null
		},
	},
}
</script>
