import { describe, expect, it } from 'vitest'
import { electNodesByBasenames } from '../src/utils/fileSelection.js'

describe('electNodesByBasenames', () => {
	const entries = [
		{ type: 'file', basename: 'Header.md', fileid: 1 },
		{ type: 'file', basename: '.Header.md', fileid: 2 },
		{ type: 'file', basename: 'Footer.MARKDOWN', fileid: 3 },
		{ type: 'folder', basename: 'Sub', fileid: 4 },
	]

	it('matches exact markdown filenames', () => {
		const elected = electNodesByBasenames(entries, [{ name: 'Header', allowHidden: false, ignoreCase: false }])
		expect(elected).toHaveLength(1)
		expect(elected[0].fileName).toBe('Header.md')
	})

	it('can match hidden markdown files when allowHidden is enabled', () => {
		const elected = electNodesByBasenames(
			[{ type: 'file', basename: '.Header.md', fileid: 2 }],
			[{ name: 'Header', allowHidden: true, ignoreCase: false }],
		)
		expect(elected).toHaveLength(1)
		expect(elected[0].fileName).toBe('.Header.md')
	})

	it('matches case-insensitively when ignoreCase is enabled', () => {
		const elected = electNodesByBasenames(entries, [{ name: 'footer', allowHidden: false, ignoreCase: true }])
		expect(elected).toHaveLength(1)
		expect(elected[0].fileName).toBe('Footer.MARKDOWN')
	})
})
