<template>
	<div :class="workspaceShellClass"
		:data-files-readme-extended-plugin="zone === 'header' ? 'header' : null"
		:data-files-readme-extended-zone="zone">
		<div :id="zone === 'header' ? 'rich-workspace' : undefined"
			ref="richWorkspaceRoot"
			data-rich-workspace-root
			:class="richWorkspaceClasses"
			:style="richWorkspaceStyle"
			@click="onWorkspaceClick"
			@focusout.capture="onWorkspaceFocusOut">
			<div v-if="showReadonlyPreview"
				class="content-wrapper files-readme-extended-readonly-content">
				<MarkdownEngine class="rich-workspace--preview files-readme-extended-text-workspace__preview"
					:content="previewContent"
					:mode="mode"
					:path="folderPath" />
			</div>
			<div v-else-if="showLoadingPreview"
				class="content-wrapper files-readme-extended-loading-content">
				<MarkdownEngine class="rich-workspace--preview files-readme-extended-text-workspace__preview files-readme-extended-text-workspace__preview--loading"
					:content="previewContent"
					:mode="mode"
					:path="folderPath"
					tabindex="0"
					role="button"
					@click.stop="focusEditor"
					@keydown.enter.prevent="focusEditor" />
			</div>
			<component :is="editorComponent"
				v-if="showEditor"
				v-show="editorReady"
				:key="fileInfo.path"
				:file-id="fileInfo.id"
				:relative-path="fileInfo.path"
				:mime="fileInfo.mimetype"
				:hide-menu="hideMenu"
				active
				rich-workspace
				@ready="onEditorReady"
				@focus="onEditorFocus" />
		</div>
	</div>
</template>

<script>
import { subscribe, unsubscribe } from '@nextcloud/event-bus';
import logger from '../logger.js';
import { loadTextEditorComponent } from '../utils/textEditor.js';
import MarkdownEngine from './MarkdownEngine.vue';

export default {
	name: 'EditableMarkdownZone',
	components: {
		MarkdownEngine,
	},
	props: {
		zone: {
			type: String,
			required: true,
		},
		fileNode: {
			type: Object,
			required: false,
			default: null,
		},
		folderPath: {
			type: String,
			required: true,
		},
		previewContent: {
			type: String,
			default: '',
		},
		mode: {
			type: String,
			default: 'private',
		},
		editable: {
			type: Boolean,
			default: true,
		},
		collapsedHeight: {
			type: String,
			default: '30vh',
		},
		focusedHeight: {
			type: String,
			default: '50vh',
		},
		showFadeOverlay: {
			type: Boolean,
			default: true,
		},
	},
	data() {
		return {
			editorComponent: null,
			editorReady: false,
			hideMenu: true,
			focus: false,
			darkTheme: window?.OCA?.Accessibility?.theme === 'dark',
		}
	},
	computed: {
		workspaceShellClass() {
			if (this.zone === 'header') {
				return 'files-list__header-workspace'
			}
			return 'files-list__header-workspace files-readme-extended-footer-workspace'
		},
		richWorkspaceClasses() {
			const hasContent = !!this.previewContent || (this.showEditor && this.editorReady)
			return {
				focus: this.focus,
				dark: this.darkTheme,
				empty: !hasContent,
				'files-readme-extended-zone--readonly': !this.editable,
				'files-readme-extended-no-fade': !this.showFadeOverlay,
			}
		},
		richWorkspaceStyle() {
			return {
				'--files-readme-extended-collapsed-height': this.collapsedHeight,
				'--files-readme-extended-focused-height': this.focusedHeight,
			}
		},
		fileInfo() {
			const node = this.fileNode
			if (!node?.fileid) {
				return null
			}

			return {
				id: node.fileid,
				path: node.path,
				mimetype: node.mime || 'text/markdown',
			}
		},
		showEditor() {
			return this.editable && this.focus && this.editorComponent && this.fileInfo
		},
		showReadonlyPreview() {
			return !this.editable || !this.focus
		},
		showLoadingPreview() {
			return this.editable && this.focus && this.editorComponent && !this.editorReady
		},
	},
	watch: {
		fileNode(nextNode, previousNode) {
			if (
				(nextNode?.fileid || null) === (previousNode?.fileid || null)
				&& (nextNode?.path || null) === (previousNode?.path || null)
			) {
				return
			}
			this.resetEditor()
		},
		folderPath() {
			this.resetEditor()
		},
		editable() {
			this.resetEditor()
		},
		focus(value) {
			if (!value) {
				this.getRichWorkspaceRoot()?.querySelector('.text-editor__main')?.scrollTo?.(0, 0)
			}
		},
	},
	async mounted() {
		this.onFileDeleted = (node) => {
			if (node?.fileid && node.fileid === this.fileNode?.fileid) {
				this.$emit('file-removed')
			}
		}
		subscribe('files:node:deleted', this.onFileDeleted)

		if (this.editable) {
			try {
				this.editorComponent = await loadTextEditorComponent()
				this.listenKeydownEvents()
			} catch (error) {
				logger.debug('Editable zone fallback to preview', { zone: this.zone, error })
				this.$emit('editor-unavailable')
			}
		}
	},
	beforeDestroy() {
		if (this.onFileDeleted) {
			unsubscribe('files:node:deleted', this.onFileDeleted)
		}
		this.unlistenKeydownEvents()
	},
	methods: {
		resetEditor() {
			this.editorReady = false
			this.setFocused(false)
		},
		getRichWorkspaceRoot() {
			return this.$refs.richWorkspaceRoot ?? null
		},
		onEditorReady(editor) {
			this.editorReady = true
			this.$nextTick(() => {
				const root = this.getRichWorkspaceRoot()
				const textEditor = root?.querySelector('.text-editor')
				if (editor?.resize && textEditor) {
					editor.resize(textEditor)
				}
			})
		},
		onEditorFocus() {
			this.setFocused(true)
		},
		onWorkspaceClick(event) {
			if (!this.editable || !this.fileInfo) {
				return
			}
			const root = this.getRichWorkspaceRoot()
			if (root && !root.contains(event.target)) {
				return
			}
			this.focusEditor()
		},
		onWorkspaceFocusOut(event) {
			if (!this.focus) {
				return
			}
			const root = this.getRichWorkspaceRoot()
			const next = event.relatedTarget
			if (root && next && root.contains(next)) {
				return
			}
			this.setFocused(false)
			this.$emit('request-refresh')
		},
		setFocused(value) {
			this.focus = value
			this.hideMenu = !value
			if (value) {
				this.unlistenKeydownEvents()
			} else {
				this.listenKeydownEvents()
			}
		},
		focusEditor() {
			if (!this.editable || !this.editorComponent) {
				return
			}
			this.setFocused(true)
			this.$nextTick(() => {
				const root = this.getRichWorkspaceRoot()
				const editable = root?.querySelector('.ProseMirror') || root?.querySelector('[contenteditable=true]')
				editable?.focus?.()
			})
		},
		listenKeydownEvents() {
			if (this.onKeydown) {
				return
			}
			this.onKeydown = (event) => {
				if (event.key !== 'Tab') {
					return
				}
				const root = this.getRichWorkspaceRoot()
				if (!root || !root.contains(document.activeElement)) {
					return
				}
				this.setFocused(true)
			}
			window.addEventListener('keydown', this.onKeydown)
		},
		unlistenKeydownEvents() {
			if (!this.onKeydown) {
				return
			}
			window.removeEventListener('keydown', this.onKeydown)
			this.onKeydown = null
		},
	},
}
</script>
