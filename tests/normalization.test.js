import { describe, expect, it } from 'vitest'
import { normalizeBasename, normalizeFolderPath } from '../src/utils/normalization.js'

describe('normalizeBasename', () => {
	it('removes supported extensions and dots', () => {
		expect(normalizeBasename('.Test.MD')).toBe('Test')
		expect(normalizeBasename('README.markdown')).toBe('README')
		expect(normalizeBasename('Manual.adoc')).toBe('Manual')
	})

	it('removes unsupported characters and control chars', () => {
		expect(normalizeBasename('he\nad/er?')).toBe('header')
	})
})

describe('normalizeFolderPath', () => {
	it('normalizes slashes and strips dot segments', () => {
		expect(normalizeFolderPath('Documents//Projects/.')).toBe('/Documents/Projects')
	})

	it('rejects parent traversal by returning root/empty', () => {
		expect(normalizeFolderPath('/Docs/../Secret')).toBe('/')
		expect(normalizeFolderPath('/Docs/../Secret', { allowEmpty: true })).toBe('')
	})
})
