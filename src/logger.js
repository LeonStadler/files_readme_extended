export default {
	info(message, context) {
		console.info('[files_readme_extended]', message, context || '')
	},
	debug(message, context) {
		console.debug('[files_readme_extended]', message, context || '')
	},
	error(message, context) {
		console.error('[files_readme_extended]', message, context || '')
	},
}
