import DOMPurify from 'dompurify'

const DISALLOWED_PROTOCOL_PATTERN = /^\s*(?:javascript|data|vbscript|file|blob):/i
const MARKDOWN_HTML_ALLOWED_ATTR = [
	'align',
	'alt',
	'checked',
	'class',
	'colspan',
	'data-processed',
	'disabled',
	'height',
	'href',
	'id',
	'rel',
	'rowspan',
	'src',
	'style',
	'target',
	'title',
	'type',
	'width',
]

/**
 * @param html
 */
export function sanitizeMarkdownHtml(html) {
	return DOMPurify.sanitize(html, {
		USE_PROFILES: { html: true, svg: true, mathMl: true },
		ADD_ATTR: MARKDOWN_HTML_ALLOWED_ATTR,
	})
}

const ALLOWED_PROTOCOLS = new Set(['http:', 'https:', 'mailto:'])
const MARKDOWN_ESCAPE_PATTERN = /[\\`*_{}[\]()#+\-!|<>]/g

function stripControlChars(value) {
	let sanitized = ''
	for (const char of String(value ?? '')) {
		const code = char.charCodeAt(0)
		if ((code >= 0 && code <= 31) || code === 127) {
			continue
		}
		sanitized += char
	}
	return sanitized
}

/**
 *
 * @param value
 */
export function sanitizeTemplateValue(value) {
	return stripControlChars(value)
		.replace(/\r\n/g, '\n')
		.replace(MARKDOWN_ESCAPE_PATTERN, '\\$&')
}

/**
 *
 * @param href
 * @param options
 */
export function sanitizeMarkdownHref(href, options = {}) {
	const { allowRelative = true } = options
	const raw = stripControlChars(href).trim()
	if (!raw) {
		return null
	}

	if (raw.startsWith('#')) {
		return raw
	}
	if (raw.startsWith('//')) {
		return null
	}

	if (DISALLOWED_PROTOCOL_PATTERN.test(raw)) {
		return null
	}

	const hasProtocol = /^[a-zA-Z][a-zA-Z0-9+.-]*:/.test(raw)
	if (!hasProtocol) {
		return allowRelative ? raw : null
	}

	let parsed
	try {
		parsed = new URL(raw)
	} catch {
		return null
	}

	if (!ALLOWED_PROTOCOLS.has(parsed.protocol)) {
		return null
	}

	return raw
}

/**
 *
 * @param converter
 * @param options
 */
export function hardenMarkdownLinks(converter, options = {}) {
	const { openExternalInNewTab = true } = options
	const defaultRender = converter.renderer.rules.link_open
		|| function fallbackRender(tokens, idx, renderOptions, env, self) {
			return self.renderToken(tokens, idx, renderOptions)
		}

	converter.renderer.rules.link_open = (tokens, idx, renderOptions, env, self) => {
		const hrefIndex = tokens[idx].attrIndex('href')
		const href = hrefIndex >= 0 ? tokens[idx].attrs[hrefIndex][1] : ''
		const safeHref = sanitizeMarkdownHref(href, { allowRelative: true })
		if (!safeHref) {
			if (hrefIndex >= 0) {
				tokens[idx].attrs[hrefIndex][1] = '#'
			}
		} else if (hrefIndex >= 0) {
			tokens[idx].attrs[hrefIndex][1] = safeHref
		}

		const relValue = 'noopener noreferrer nofollow'
		const relIndex = tokens[idx].attrIndex('rel')
		if (relIndex < 0) {
			tokens[idx].attrPush(['rel', relValue])
		} else {
			tokens[idx].attrs[relIndex][1] = relValue
		}

		if (openExternalInNewTab) {
			const targetIndex = tokens[idx].attrIndex('target')
			if (targetIndex < 0) {
				tokens[idx].attrPush(['target', '_blank'])
			} else {
				tokens[idx].attrs[targetIndex][1] = '_blank'
			}
		}

		return defaultRender(tokens, idx, renderOptions, env, self)
	}
}
