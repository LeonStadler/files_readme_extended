import { normalizePath } from './constants.js'
import { sanitizeTemplateValue } from './markdownSecurity.js'

export const TEMPLATE_VARIABLE_DEFINITIONS = [
	{ key: 'folder.name', meaning: 'Current folder name' },
	{ key: 'folder.path', meaning: 'Current folder path' },
	{ key: 'date.iso', meaning: 'Current date/time (ISO)' },
	{ key: 'date.local', meaning: 'Current local date/time' },
	{ key: 'date.de', meaning: 'Current date (de-AT)' },
	{ key: 'date.year', meaning: 'Current year (4 digits)' },
	{ key: 'date.format:YYYY-MM-DD', meaning: 'Date with custom format tokens (YYYY, YY, MM, M, DD, D, HH, mm, ss)' },
	{ key: 'user.current.username', meaning: 'Current user username' },
	{ key: 'user.current.displayName', meaning: 'Current user display name' },
	{ key: 'user.creator.username', meaning: 'Owner username of rendered markdown file' },
	{ key: 'user.creator.displayName', meaning: 'Owner display name of rendered markdown file' },
	{ key: 'nc.name', meaning: 'Nextcloud instance name' },
	{ key: 'nc.url', meaning: 'Nextcloud base URL' },
	{ key: 'nc.slogan', meaning: 'Nextcloud slogan' },
	{ key: 'nc.imprintUrl', meaning: 'Configured imprint URL' },
	{ key: 'nc.privacyUrl', meaning: 'Configured privacy URL' },
	{ key: 'nc.logoUrl', meaning: 'Current Nextcloud logo URL' },
]

function flattenObject(prefix, value, target) {
	if (value === null || value === undefined) {
		return
	}
	if (typeof value !== 'object') {
		target[prefix] = String(value)
		return
	}

	for (const [key, nested] of Object.entries(value)) {
		const nextPrefix = prefix ? `${prefix}.${key}` : key
		flattenObject(nextPrefix, nested, target)
	}
}

function resolveTemplateValueMap({
	path = '/',
	node = null,
	renderContext = {},
	currentUser = {},
	runtimeNc = {},
	now = new Date(),
} = {}) {
	const normalizedPath = normalizePath(path || '/')
	const folderParts = normalizedPath.split('/').filter(Boolean)
	const folderName = normalizedPath === '/'
		? '/'
		: folderParts[folderParts.length - 1] || '/'

	const creatorUsername = node?.owner
		|| node?.uid_owner
		|| node?.ownerId
		|| node?.owner_id
		|| node?.createdBy
		|| node?.created_by
		|| node?.attributes?.['{http://owncloud.org/ns}owner-id']
		|| ''
	let creatorDisplayName = node?.ownerDisplayName
		|| node?.owner_displayname
		|| node?.displayOwner
		|| node?.attributes?.['{http://owncloud.org/ns}owner-display-name']
		|| creatorUsername

	const flat = {}
	flattenObject('', renderContext || {}, flat)

	flat['folder.name'] = folderName
	flat['folder.path'] = normalizedPath
	flat['date.iso'] = now.toISOString()
	flat['date.local'] = now.toLocaleString()
	flat['date.de'] = new Intl.DateTimeFormat('de-AT', {
		year: 'numeric',
		month: '2-digit',
		day: '2-digit',
	}).format(now)
	flat['date.year'] = String(now.getFullYear())

	flat['user.current.username'] = currentUser?.uid || flat['user.current.username'] || ''
	flat['user.current.displayName'] = currentUser?.displayName || flat['user.current.displayName'] || ''
	flat['user.creator.username'] = creatorUsername
	if (
		creatorUsername
		&& flat['user.current.username']
		&& creatorUsername === flat['user.current.username']
		&& flat['user.current.displayName']
	) {
		creatorDisplayName = flat['user.current.displayName']
	}
	flat['user.creator.displayName'] = creatorDisplayName

	flat['nc.name'] = runtimeNc?.name || flat['nc.name'] || 'Nextcloud'
	flat['nc.slogan'] = runtimeNc?.slogan || flat['nc.slogan'] || ''
	if (!flat['nc.url'] || /^https?:\/\/localhost(?::\d+)?$/i.test(flat['nc.url'])) {
		flat['nc.url'] = runtimeNc?.url || flat['nc.url'] || ''
	}

	return flat
}

function formatDateWithPattern(now, pattern) {
	if (!pattern) {
		return ''
	}
	const values = {
		YYYY: String(now.getFullYear()),
		YY: String(now.getFullYear()).slice(-2),
		MM: String(now.getMonth() + 1).padStart(2, '0'),
		M: String(now.getMonth() + 1),
		DD: String(now.getDate()).padStart(2, '0'),
		D: String(now.getDate()),
		HH: String(now.getHours()).padStart(2, '0'),
		mm: String(now.getMinutes()).padStart(2, '0'),
		ss: String(now.getSeconds()).padStart(2, '0'),
	}

	return String(pattern).replace(/YYYY|YY|MM|M|DD|D|HH|mm|ss/g, (token) => values[token] ?? token)
}

function resolveDynamicTemplateValue(rawKey, values, now) {
	const key = String(rawKey || '').trim()
	if (!key) {
		return undefined
	}
	if (Object.prototype.hasOwnProperty.call(values, key)) {
		return values[key]
	}
	if (key.startsWith('date.format:')) {
		const pattern = key.slice('date.format:'.length).trim()
		return formatDateWithPattern(now, pattern)
	}
	return undefined
}

export function applyTemplateVariables(content, options = {}) {
	if (!content) {
		return ''
	}
	const values = resolveTemplateValueMap(options)
	const now = options?.now instanceof Date ? options.now : new Date()
	return String(content).replace(/\{\{\s*([^{}]+?)\s*\}\}/g, (full, rawKey) => {
		const resolved = resolveDynamicTemplateValue(rawKey, values, now)
		if (resolved !== undefined) {
			return sanitizeTemplateValue(resolved)
		}
		return full
	})
}

export function getTemplateVariableExamples(options = {}) {
	const values = resolveTemplateValueMap(options)
	const now = options?.now instanceof Date ? options.now : new Date()
	return TEMPLATE_VARIABLE_DEFINITIONS.map((definition) => ({
		...definition,
		example: resolveDynamicTemplateValue(definition.key, values, now) || '',
	}))
}
