import { describe, expect, it } from 'vitest'
import { applyTemplateVariables } from '../src/utils/templateVariables.js'

describe('applyTemplateVariables', () => {
	it('replaces date.year and custom date.format tokens', () => {
		const now = new Date('2026-06-02T15:04:05.000Z')
		const content = 'Year {{date.year}} / Format {{date.format:YYYY-MM-DD}}'
		expect(applyTemplateVariables(content, {
			path: '/Docs',
			now,
			renderContext: {},
			currentUser: {},
			runtimeNc: {},
		})).toBe('Year 2026 / Format 2026\\-06\\-02')
	})

	it('uses runtime nc.url fallback when render context url is localhost', () => {
		const content = '[Instance]({{nc.url}})'
		expect(applyTemplateVariables(content, {
			path: '/',
			renderContext: { nc: { url: 'http://localhost:8080' } },
			currentUser: {},
			runtimeNc: { url: 'https://cloud.example.com' },
		})).toBe('[Instance](https://cloud.example.com)')
	})
})
