<template>
	<div ref="container" class="markdown-body" v-html="renderedContent" />
</template>

<script>
import { generateUrl } from '@nextcloud/router'
import markdownit from 'markdown-it'
import markdownitanchor from 'markdown-it-anchor'
import markdownitcontainer from 'markdown-it-container'
import { full as markdownitemoji } from 'markdown-it-emoji'
import implicitFigures from 'markdown-it-image-figures'
import markdownitimsize from 'markdown-it-imsize'
import markdownitreplacelink from 'markdown-it-replace-link'
import markdownittasklist from 'markdown-it-task-lists'
import markdownittocdoneright from 'markdown-it-toc-done-right'
import { hardenMarkdownLinks, sanitizeMarkdownHref, sanitizeMarkdownHtml } from '../utils/markdownSecurity.js'

export default {
	name: 'MarkdownEngine',
	props: {
		content: {
			type: String,
			default: '',
		},
		mode: {
			type: String,
			default: 'private',
		},
		path: {
			type: String,
			default: '/',
		},
	},

	data() {
		return {
			renderedContent: '',
		}
	},

	watch: {
		content: {
			immediate: true,
			async handler() {
				if (!this.content) {
					this.renderedContent = ''
					return
				}

				this.renderedContent = await this.renderMarkdown()
			},
		},
	},

	created() {
		this.optionalPluginPromises = {}

		const slugify = (value) => `md-${encodeURIComponent(String(value).trim().toLowerCase().replace(/\s+/g, '-'))}`

		this.converter = markdownit({
			html: false,
			breaks: true,
			linkify: false,
			typographer: true,
			validateLink: (href) => !!sanitizeMarkdownHref(href, { allowRelative: true }),
		})
			.enable('strikethrough')
			.enable('table')
			.use(markdownitcontainer, 'info')
			.use(markdownitcontainer, 'warn')
			.use(markdownitcontainer, 'error')
			.use(markdownitcontainer, 'success')
			.use(markdownittasklist, { enabled: true })
			.use(implicitFigures)
			.use(markdownitimsize)
			.use(markdownitemoji)
			.use(markdownitanchor, { slugify })
			.use(markdownittocdoneright)
			.use(markdownitreplacelink, {
				replaceLink: (link) => this.resolveLink(link),
			})

		hardenMarkdownLinks(this.converter, { openExternalInNewTab: true })

		this.loadThemeCss()
	},

	updated() {
		this.lockRenderedCheckboxes()
	},

	methods: {
		resolveLink(link) {
			const safeLink = sanitizeMarkdownHref(link, { allowRelative: true })
			if (!safeLink) {
				return '#'
			}

			if (
				safeLink.startsWith('mailto:')
				|| safeLink.startsWith('http://')
				|| safeLink.startsWith('https://')
				|| safeLink.startsWith(generateUrl('core/preview'))
				|| safeLink.startsWith('#')
			) {
				return safeLink
			}

			if (this.mode === 'public') {
				const token = document.getElementById('sharingToken')?.value
				if (!token) {
					return '#'
				}
				return generateUrl('/s/{token}/download?path={path}&files={file}', {
					token,
					path: this.path,
					file: safeLink,
				})
			}

			const basePath = safeLink.startsWith('/') ? '' : this.path
			return OC.linkToRemoteBase(`files${basePath}/${safeLink}`)
		},

		loadThemeCss() {
			const themes = document.body?.dataset?.themes || ''
			if (this.mode === 'public') {
				import('github-markdown-css/github-markdown.css')
				return
			}

			if (themes.startsWith('dark')) {
				import('github-markdown-css/github-markdown-dark.css')
				return
			}
			if (themes.startsWith('light')) {
				import('github-markdown-css/github-markdown-light.css')
				return
			}
			import('github-markdown-css/github-markdown.css')
		},

		async renderMarkdown() {
			await this.loadOptionalPlugins(this.converter)
			const html = this.converter.render(this.content)
			return sanitizeMarkdownHtml(html)
		},

		ensureOptionalPlugin(name, loader) {
			if (!this.optionalPluginPromises[name]) {
				this.optionalPluginPromises[name] = loader()
			}
			return this.optionalPluginPromises[name]
		},

		async loadOptionalPlugins(converter) {
			const loaders = []

			if (this.content.includes('```')) {
				loaders.push(
					this.ensureOptionalPlugin('highlight', () => (
						import('markdown-it-highlightjs').then((module) => {
							import('highlight.js/styles/github.css')
							converter.use(module.default)
						})
					)),
				)
			}

			const hasMermaidSyntax = this.content.match(/(gantt|sequenceDiagram|graph (?:TB|BT|RL|LR|TD))/) !== null
			if (hasMermaidSyntax && this.mode === 'private') {
				loaders.push(
					this.ensureOptionalPlugin('mermaid', () => (
						import('@wekanteam/markdown-it-mermaid').then((module) => {
							converter.use(module.default)
						})
					)),
				)
			}

			if (this.content.includes('$')) {
				loaders.push(
					this.ensureOptionalPlugin('katex', () => (
						Promise.all([
							import('katex'),
							import('@vscode/markdown-it-katex'),
						]).then(([, katexModule]) => {
							converter.use(katexModule.default)
						})
					)),
				)
			}

			await Promise.all(loaders)
		},

		lockRenderedCheckboxes() {
			const checkboxes = this.$refs.container?.querySelectorAll('input[type=checkbox]') || []
			checkboxes.forEach((checkbox) => {
				checkbox.onclick = () => false
			})
		},
	},
}
</script>
