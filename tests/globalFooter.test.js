import { describe, expect, it } from 'vitest'
import { resolveGlobalFooter } from '../src/utils/globalFooter.js'

describe('resolveGlobalFooter', () => {
	const baseOptions = {
		zone: 'footer',
		path: '/Projects',
		globalFooterContent: 'Global footer',
		globalFooterApplyMode: 'override_all',
		globalFooterScopeMode: 'global',
		globalFooterScopePaths: [],
		globalFooterRootPaths: [],
		localSelection: null,
	}

	it('returns null outside footer zone', () => {
		expect(resolveGlobalFooter({ ...baseOptions, zone: 'header' })).toBeNull()
	})

	it('returns null when apply mode is disabled', () => {
		expect(resolveGlobalFooter({ ...baseOptions, globalFooterApplyMode: 'disabled' })).toBeNull()
	})

	it('applies global footer for override_all', () => {
		expect(resolveGlobalFooter(baseOptions)).toEqual({
			fileName: '__global_footer__',
			content: 'Global footer',
		})
	})

	it('skips global footer in if_missing mode when local file exists', () => {
		expect(resolveGlobalFooter({
			...baseOptions,
			globalFooterApplyMode: 'if_missing',
			localSelection: { name: 'Footer.md' },
		})).toBeNull()
	})

	it('limits subtree scope to configured root paths', () => {
		expect(resolveGlobalFooter({
			...baseOptions,
			globalFooterScopeMode: 'subtree',
			globalFooterRootPaths: ['/Projects'],
			path: '/Other',
		})).toBeNull()

		expect(resolveGlobalFooter({
			...baseOptions,
			globalFooterScopeMode: 'subtree',
			globalFooterRootPaths: ['/Projects'],
			path: '/Projects/Child',
		})?.content).toBe('Global footer')
	})

	it('limits folder scope to exact paths', () => {
		expect(resolveGlobalFooter({
			...baseOptions,
			globalFooterScopeMode: 'folder',
			globalFooterScopePaths: ['/Projects'],
			path: '/Projects/Child',
		})).toBeNull()

		expect(resolveGlobalFooter({
			...baseOptions,
			globalFooterScopeMode: 'folder',
			globalFooterScopePaths: ['/Projects'],
			path: '/Projects',
		})?.content).toBe('Global footer')
	})
})
