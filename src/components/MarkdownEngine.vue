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
		const slugify = (value) => `md-${encodeURIComponent(String(value).trim().toLowerCase().replace(/\s+/g, '-'))}`

		this.converter = markdownit({
			html: false,
			breaks: true,
			linkify: true,
			typographer: true,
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

		const defaultRender = this.converter.renderer.rules.link_open
			|| function fallbackRender(tokens, idx, options, env, self) {
				return self.renderToken(tokens, idx, options)
			}

		this.converter.renderer.rules.link_open = (tokens, idx, options, env, self) => {
			const targetIndex = tokens[idx].attrIndex('target')
			if (targetIndex < 0) {
				tokens[idx].attrPush(['target', '_blank'])
			} else {
				tokens[idx].attrs[targetIndex][1] = '_blank'
			}
			return defaultRender(tokens, idx, options, env, self)
		}

		this.loadThemeCss()
	},

	updated() {
		this.lockRenderedCheckboxes()
	},

	methods: {
		resolveLink(link) {
			if (
				link.startsWith('mailto:')
				|| link.startsWith('http://')
				|| link.startsWith('https://')
				|| link.startsWith(generateUrl('core/preview'))
			) {
				return link
			}

			if (this.mode === 'public') {
				const token = document.getElementById('sharingToken')?.value
				if (!token) {
					return link
				}
				return generateUrl('/s/{token}/download?path={path}&files={file}', {
					token,
					path: this.path,
					file: link,
				})
			}

			const basePath = link.startsWith('/') ? '' : this.path
			return OC.linkToRemoteBase(`files${basePath}/${link}`)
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
			return this.converter.render(this.content)
		},

		async loadOptionalPlugins(converter) {
			const loaders = []

			if (this.content.includes('```')) {
				loaders.push(
					import('markdown-it-highlightjs').then((module) => {
						import('highlight.js/styles/github.css')
						converter.use(module.default)
					}),
				)
			}

			if (this.content.match(/(gantt|sequenceDiagram|graph (?:TB|BT|RL|LR|TD))/) !== null) {
				loaders.push(
					import('@wekanteam/markdown-it-mermaid').then((module) => {
						converter.use(module.default)
					}),
				)
			}

			if (this.content.includes('$')) {
				loaders.push(import('katex'))
				loaders.push(
					import('@vscode/markdown-it-katex').then((module) => {
						converter.use(module.default)
					}),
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
