import logger from '../logger.js'

/**
 *
 * @param path
 * @param signal
 */
export async function listDirectoryDav(path, signal) {
	try {
		const { getClient, defaultRootPath, resultToNode } = await import('@nextcloud/files/dav')
		const client = getClient()
		const davRoot = defaultRootPath
		let normalized = path || '/'
		if (!normalized.startsWith('/')) {
			normalized = `/${normalized}`
		}

		const response = await client.getDirectoryContents(`${davRoot}${normalized}`, { signal })
		const raw = response?.data ?? response
		const entries = Array.isArray(raw) ? raw : []
		const davPath = `${davRoot}${normalized}`.replace(/\/+$/, '') || davRoot

		return entries
			.filter((entry) => {
				const filename = entry?.filename || ''
				return filename !== davPath && filename !== `${davPath}/`
			})
			.map((entry) => resultToNode(entry, davRoot))
	} catch (error) {
		logger.debug('WebDAV list failed', { path, error })
		return []
	}
}

/**
 *
 * @param timeoutMs
 */
export function createTimeoutSignal(timeoutMs = 30_000) {
	const controller = new AbortController()
	const timer = setTimeout(() => controller.abort(), timeoutMs)

	return {
		signal: controller.signal,
		cancel() {
			clearTimeout(timer)
		},
	}
}
