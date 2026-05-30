const BASENAME_EXTENSION_PATTERN = /\.(md|markdown|adoc|asciidoc|html?)$/i
const BASENAME_ALLOWED_CHARS_PATTERN = /[^a-zA-Z0-9._-]/g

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
export function normalizeBasename(value) {
	const normalized = stripControlChars(value)
		.trim()
		.replace(BASENAME_EXTENSION_PATTERN, '')
		.replace(/^\.+/, '')
		.replace(BASENAME_ALLOWED_CHARS_PATTERN, '')

	return normalized
}

/**
 *
 * @param value
 * @param options
 */
export function normalizeFolderPath(value, options = {}) {
	const { allowEmpty = false } = options
	const raw = String(value || '').trim()
	if (!raw) {
		return allowEmpty ? '' : '/'
	}

	const withLeadingSlash = raw.startsWith('/') ? raw : `/${raw}`
	const deduped = withLeadingSlash.replace(/\/{2,}/g, '/')
	const segments = deduped.split('/')
	const normalizedSegments = []

	for (const segment of segments) {
		if (!segment || segment === '.') {
			continue
		}
		if (segment === '..') {
			return allowEmpty ? '' : '/'
		}
		normalizedSegments.push(segment)
	}

	const normalizedPath = `/${normalizedSegments.join('/')}`.replace(/\/+$/g, '')
	return normalizedPath || '/'
}
