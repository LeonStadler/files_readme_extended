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
 * @param entry
 */
function normalizeBasenameEntry(entry) {
	if (typeof entry === 'string') {
		const name = normalizeBasename(entry)
		return name ? { name, allowHidden: false } : null
	}
	if (!entry || typeof entry !== 'object') {
		return null
	}

	const name = normalizeBasename(entry.name)
	if (!name) {
		return null
	}

	return {
		name,
		allowHidden: entry.allowHidden === true,
		ignoreCase: entry.ignoreCase === true,
	}
}

/**
 *
 * @param config
 * @param zone
 */
export function getConfiguredBasenames(config, zone) {
	const key = zone === 'footer' ? 'fileslist_footer' : 'fileslist_header'
	const names = Array.isArray(config?.[key]) ? config[key] : []
	return names.map(normalizeBasenameEntry).filter(Boolean)
}

/**
 *
 * @param config
 * @param zone
 */
export function getCandidateFileNames(config, zone) {
	const candidates = []

	for (const basenameEntry of getConfiguredBasenames(config, zone)) {
		const basename = basenameEntry.name
		candidates.push(
			`${basename}.md`,
			`${basename}.markdown`,
		)
		if (basenameEntry.allowHidden) {
			candidates.push(
				`.${basename}.md`,
				`.${basename}.markdown`,
			)
		}
	}

	return candidates
}

/**
 *
 * @param basenameEntry
 */
function getCandidateNamesForEntry(basenameEntry) {
	const basename = basenameEntry.name
	const candidates = [
		`${basename}.md`,
		`${basename}.markdown`,
	]
	if (basenameEntry.allowHidden) {
		candidates.push(
			`.${basename}.md`,
			`.${basename}.markdown`,
		)
	}
	return candidates
}

/**
 *
 * @param node
 */
function getNodeFileName(node) {
	return node?.basename || node?.displayname || node?.name || ''
}

/**
 *
 * @param entries
 * @param basenameEntry
 */
function electNodeForBasename(entries, basenameEntry) {
	const candidates = getCandidateNamesForEntry(basenameEntry)
	if (!basenameEntry.ignoreCase) {
		for (const candidate of candidates) {
			const node = entries.find((entry) => (
				entry?.type === 'file' && getNodeFileName(entry) === candidate
			))
			if (node) {
				return { fileName: candidate, node, basenameEntry }
			}
		}
		return null
	}

	for (const candidate of candidates) {
		const lowered = candidate.toLowerCase()
		const matches = entries
			.filter((entry) => entry?.type === 'file' && getNodeFileName(entry).toLowerCase() === lowered)
			.sort((a, b) => getNodeFileName(a).localeCompare(getNodeFileName(b)))
		if (matches.length === 0) {
			continue
		}
		const exactMatch = matches.find((entry) => getNodeFileName(entry) === candidate)
		const node = exactMatch || matches[0]
		return { fileName: getNodeFileName(node), node, basenameEntry }
	}

	return null
}

/**
 *
 * @param entries
 * @param basenameEntries
 */
export function electNodesByBasenames(entries, basenameEntries) {
	const elected = []
	for (const basenameEntry of basenameEntries) {
		const match = electNodeForBasename(entries, basenameEntry)
		if (!match) {
			continue
		}
		const key = `${match.node?.fileid || ''}:${match.fileName}`
		if (elected.some((entry) => `${entry.node?.fileid || ''}:${entry.fileName}` === key)) {
			continue
		}
		elected.push(match)
	}
	return elected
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
