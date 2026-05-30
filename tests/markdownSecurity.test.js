import MarkdownIt from 'markdown-it'
import { describe, expect, it } from 'vitest'
import { hardenMarkdownLinks, sanitizeMarkdownHref, sanitizeTemplateValue } from '../src/utils/markdownSecurity.js'

describe('sanitizeTemplateValue', () => {
	it('escapes markdown control characters', () => {
		expect(sanitizeTemplateValue('[x](javascript:alert(1))')).toBe('\\[x\\]\\(javascript:alert\\(1\\)\\)')
	})
})

describe('sanitizeMarkdownHref', () => {
	it('allows safe protocols only', () => {
		expect(sanitizeMarkdownHref('https://example.com')).toBe('https://example.com')
		expect(sanitizeMarkdownHref('mailto:test@example.com')).toBe('mailto:test@example.com')
		expect(sanitizeMarkdownHref('javascript:alert(1)')).toBeNull()
		expect(sanitizeMarkdownHref('data:text/html;base64,AAAA')).toBeNull()
	})
})

describe('hardenMarkdownLinks', () => {
	it('injects rel and target for rendered links', () => {
		const md = new MarkdownIt({
			html: false,
			linkify: true,
		})
		hardenMarkdownLinks(md, { openExternalInNewTab: true })

		const html = md.render('[link](https://example.com)')
		expect(html).toContain('href="https://example.com"')
		expect(html).toContain('rel="noopener noreferrer nofollow"')
		expect(html).toContain('target="_blank"')
	})
})
