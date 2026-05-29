/**
 *
 * @param name
 */
function normalizeBasename(name) {
	if (!name || typeof name !== 'string') {
		return ''
	}

	return name.trim().replace(/^\.+/, '').replace(/\.(md|markdown)$/i, '')
}

/**
 *
 * @param config
 * @param zone
 */
export function getConfiguredBasenames(config, zone) {
	const key = zone === 'footer' ? 'fileslist_footer' : 'fileslist_header'
	const names = Array.isArray(config?.[key]) ? config[key] : []
	return names.map(normalizeBasename).filter(Boolean)
}

/**
 *
 * @param config
 * @param zone
 */
export function getCandidateFileNames(config, zone) {
	const candidates = []

	for (const basename of getConfiguredBasenames(config, zone)) {
		candidates.push(
			`${basename}.md`,
			`${basename}.markdown`,
			`.${basename}.md`,
			`.${basename}.markdown`,
		)
	}

	return candidates
}

/**
 *
 * @param entries
 * @param candidateNames
 */
export function electNodeByName(entries, candidateNames) {
	for (const candidate of candidateNames) {
		const node = entries.find((entry) => {
			const currentName = entry?.basename || entry?.displayname || entry?.name
			return entry?.type === 'file' && currentName === candidate
		})
		if (node) {
			return { fileName: candidate, node }
		}
	}

	return null
}
