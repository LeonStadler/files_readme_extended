<?php
/**
 * @var \OCP\IL10N $l
 * @var array $_
 */

script('files_readme_extended', 'files_readme_extended-config');
style('files_readme_extended', 'admin');
?>

<div id="files-readme-extended-settings"
	class="section"
	data-render-context="<?php p(json_encode($_['render_context'] ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)); ?>">
	<h2><?php p($l->t('README Extended zones')); ?></h2>
	<p class="settings-hint">
		<?php p($l->t('Configure markdown header and footer zones for the files list.')); ?>
	</p>

	<fieldset>
		<legend><?php p($l->t('Native folder description')); ?></legend>
		<p>
			<input id="frx-disable-workspace" name="frx-disable-workspace"
				type="checkbox" class="checkbox" value="1"<?php if ($_['disable_workspace'] === 'true'): ?> checked="checked"<?php endif; ?> />
			<label for="frx-disable-workspace">
				<?php p($l->t('Hide native folder description when a header markdown file is rendered by this app.')); ?>
			</label>
		</p>
		<p class="settings-hint">
			<?php p($l->t('Header priority default is custom first. Native description is hidden when a custom header is rendered.')); ?>
		</p>
		<p class="files-readme-extended-settings__row">
			<label for="frx-header-priority-mode"><?php p($l->t('Header priority mode')); ?></label>
			<select id="frx-header-priority-mode" class="files-readme-extended-settings__input">
				<option value="custom_first"<?php if ($_['header_priority_mode'] === 'custom_first'): ?> selected<?php endif; ?>><?php p($l->t('Custom header first')); ?></option>
				<option value="native_first"<?php if ($_['header_priority_mode'] === 'native_first'): ?> selected<?php endif; ?>><?php p($l->t('Native description first')); ?></option>
				<option value="show_both"<?php if ($_['header_priority_mode'] === 'show_both'): ?> selected<?php endif; ?>><?php p($l->t('Show both')); ?></option>
			</select>
		</p>
		<p id="frx-show-both-order-row" class="files-readme-extended-settings__row">
			<label for="frx-show-both-order"><?php p($l->t('Order when showing both')); ?></label>
			<select id="frx-show-both-order" class="files-readme-extended-settings__input">
				<option value="custom_above"<?php if (($_['show_both_order'] ?? 'custom_above') === 'custom_above'): ?> selected<?php endif; ?>><?php p($l->t('Custom header above native description')); ?></option>
				<option value="native_above"<?php if (($_['show_both_order'] ?? 'custom_above') === 'native_above'): ?> selected<?php endif; ?>><?php p($l->t('Native description above custom header')); ?></option>
			</select>
		</p>
	</fieldset>

	<fieldset>
		<legend><?php p($l->t('Header zone')); ?></legend>
		<p>
			<input id="frx-header-editable" name="frx-header-editable"
				type="checkbox" class="checkbox" value="1"<?php if ($_['header_editable'] === 'true'): ?> checked="checked"<?php endif; ?> />
			<label for="frx-header-editable"><?php p($l->t('Allow editing with Nextcloud Text app.')); ?></label>
		</p>
		<p class="files-readme-extended-settings__row">
			<label for="frx-header-collapsed-height"><?php p($l->t('Collapsed height')); ?></label>
			<input type="text" id="frx-header-collapsed-height"
				class="files-readme-extended-settings__input"
				value="<?php p($_['header_collapsed_height']); ?>"
				placeholder="30vh" />
		</p>
		<p class="files-readme-extended-settings__row">
			<label for="frx-header-focused-height"><?php p($l->t('Focused height')); ?></label>
			<input type="text" id="frx-header-focused-height"
				class="files-readme-extended-settings__input"
				value="<?php p($_['header_focused_height']); ?>"
				placeholder="50vh" />
		</p>
		<p>
			<input id="frx-header-show-fade-overlay" name="frx-header-show-fade-overlay"
				type="checkbox" class="checkbox" value="1"<?php if (($_['header_show_fade_overlay'] ?? $_['show_fade_overlay'] ?? 'true') !== 'false'): ?> checked="checked"<?php endif; ?> />
			<label for="frx-header-show-fade-overlay"><?php p($l->t('Show fade overlay when header is collapsed.')); ?></label>
		</p>
		<p class="files-readme-extended-settings__row">
			<label for="frx-header-basename-display-mode"><?php p($l->t('Basename display mode')); ?></label>
			<select id="frx-header-basename-display-mode" class="files-readme-extended-settings__input">
				<option value="highest_only"<?php if (($_['header_basename_display_mode'] ?? 'highest_only') === 'highest_only'): ?> selected<?php endif; ?>><?php p($l->t('Show highest-priority match only')); ?></option>
				<option value="show_all"<?php if (($_['header_basename_display_mode'] ?? 'highest_only') === 'show_all'): ?> selected<?php endif; ?>><?php p($l->t('Show all matching basenames')); ?></option>
			</select>
		</p>

		<h3><?php p($l->t('Header basenames')); ?></h3>
		<p class="settings-hint">
			<?php p($l->t('Basename must match exactly (without extension). Example: basename "HEADER" matches HEADER.md and HEADER.markdown.')); ?>
		</p>
		<ul id="frx-fileslist-header" class="files-readme-extended-settings__list">
			<?php foreach ($_['fileslist_header'] as $index => $entry): ?>
				<?php $basename = is_array($entry) ? ($entry['name'] ?? '') : $entry; ?>
				<?php $allowHidden = is_array($entry) ? (($entry['allowHidden'] ?? false) === true) : false; ?>
				<?php $ignoreCase = is_array($entry) ? (($entry['ignoreCase'] ?? false) === true) : false; ?>
				<li class="files-readme-extended-settings__list-item" id="frx-fileslist-header-<?php p($basename); ?>"
					data-zone="header"
					data-filename="<?php p($basename); ?>">
					<span class="files-readme-extended-settings__basename"><?php p($basename); ?></span>
					<label class="files-readme-extended-settings__hidden-toggle">
						<input type="checkbox"
							class="frx-fileslist-hidden"
							data-zone="header"
							data-filename="<?php p($basename); ?>"
							<?php if ($allowHidden): ?>checked<?php endif; ?> />
						<span><?php p($l->t('Allow hidden (.basename.md)')); ?></span>
					</label>
					<label class="files-readme-extended-settings__hidden-toggle">
						<input type="checkbox"
							class="frx-fileslist-ignorecase"
							data-zone="header"
							data-filename="<?php p($basename); ?>"
							<?php if ($ignoreCase): ?>checked<?php endif; ?> />
						<span><?php p($l->t('Ignore case (HEADER == header)')); ?></span>
					</label>
					<div class="files-readme-extended-settings__actions">
						<button type="button"
							data-zone="header"
							data-filename="<?php p($basename); ?>"
							data-direction="up"
							class="frx-fileslist-move icon-triangle-n"
							aria-label="<?php p($l->t('Move up')); ?>"
							<?php if ($index === 0): ?>disabled<?php endif; ?>></button>
						<button type="button"
							data-zone="header"
							data-filename="<?php p($basename); ?>"
							data-direction="down"
							class="frx-fileslist-move icon-triangle-s"
							aria-label="<?php p($l->t('Move down')); ?>"
							<?php if ($index === count($_['fileslist_header']) - 1): ?>disabled<?php endif; ?>></button>
						<button type="button" data-zone="header" data-filename="<?php p($basename); ?>"
							class="frx-fileslist-delete icon-delete" aria-label="<?php p($l->t('Remove')); ?>"></button>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
		<div class="files-readme-extended-settings__add">
			<input type="text" id="frx-fileslist-name-header" placeholder="<?php p($l->t('Header basename')); ?>" />
			<button type="button" id="frx-fileslist-submit-header" class="button primary"><?php p($l->t('Add')); ?></button>
		</div>
	</fieldset>

	<fieldset>
		<legend><?php p($l->t('Footer zone')); ?></legend>
		<p>
			<input id="frx-footer-editable" name="frx-footer-editable"
				type="checkbox" class="checkbox" value="1"<?php if ($_['footer_editable'] === 'true'): ?> checked="checked"<?php endif; ?> />
			<label for="frx-footer-editable"><?php p($l->t('Allow editing with Nextcloud Text app.')); ?></label>
		</p>
		<p class="files-readme-extended-settings__row">
			<label for="frx-footer-collapsed-height"><?php p($l->t('Collapsed height')); ?></label>
			<input type="text" id="frx-footer-collapsed-height"
				class="files-readme-extended-settings__input"
				value="<?php p($_['footer_collapsed_height']); ?>"
				placeholder="30vh" />
		</p>
		<p class="files-readme-extended-settings__row">
			<label for="frx-footer-focused-height"><?php p($l->t('Focused height')); ?></label>
			<input type="text" id="frx-footer-focused-height"
				class="files-readme-extended-settings__input"
				value="<?php p($_['footer_focused_height']); ?>"
				placeholder="50vh" />
		</p>
		<p>
			<input id="frx-footer-show-fade-overlay" name="frx-footer-show-fade-overlay"
				type="checkbox" class="checkbox" value="1"<?php if (($_['footer_show_fade_overlay'] ?? $_['show_fade_overlay'] ?? 'true') !== 'false'): ?> checked="checked"<?php endif; ?> />
			<label for="frx-footer-show-fade-overlay"><?php p($l->t('Show fade overlay when footer is collapsed.')); ?></label>
		</p>
		<p class="files-readme-extended-settings__row">
			<label for="frx-footer-basename-display-mode"><?php p($l->t('Basename display mode')); ?></label>
			<select id="frx-footer-basename-display-mode" class="files-readme-extended-settings__input">
				<option value="highest_only"<?php if (($_['footer_basename_display_mode'] ?? 'highest_only') === 'highest_only'): ?> selected<?php endif; ?>><?php p($l->t('Show highest-priority match only')); ?></option>
				<option value="show_all"<?php if (($_['footer_basename_display_mode'] ?? 'highest_only') === 'show_all'): ?> selected<?php endif; ?>><?php p($l->t('Show all matching basenames')); ?></option>
			</select>
		</p>

		<h3><?php p($l->t('Footer basenames')); ?></h3>
		<p class="settings-hint">
			<?php p($l->t('Basename must match exactly (without extension).')); ?>
		</p>
		<ul id="frx-fileslist-footer" class="files-readme-extended-settings__list">
			<?php foreach ($_['fileslist_footer'] as $index => $entry): ?>
				<?php $basename = is_array($entry) ? ($entry['name'] ?? '') : $entry; ?>
				<?php $allowHidden = is_array($entry) ? (($entry['allowHidden'] ?? false) === true) : false; ?>
				<?php $ignoreCase = is_array($entry) ? (($entry['ignoreCase'] ?? false) === true) : false; ?>
				<li class="files-readme-extended-settings__list-item" id="frx-fileslist-footer-<?php p($basename); ?>"
					data-zone="footer"
					data-filename="<?php p($basename); ?>">
					<span class="files-readme-extended-settings__basename"><?php p($basename); ?></span>
					<label class="files-readme-extended-settings__hidden-toggle">
						<input type="checkbox"
							class="frx-fileslist-hidden"
							data-zone="footer"
							data-filename="<?php p($basename); ?>"
							<?php if ($allowHidden): ?>checked<?php endif; ?> />
						<span><?php p($l->t('Allow hidden (.basename.md)')); ?></span>
					</label>
					<label class="files-readme-extended-settings__hidden-toggle">
						<input type="checkbox"
							class="frx-fileslist-ignorecase"
							data-zone="footer"
							data-filename="<?php p($basename); ?>"
							<?php if ($ignoreCase): ?>checked<?php endif; ?> />
						<span><?php p($l->t('Ignore case (HEADER == header)')); ?></span>
					</label>
					<div class="files-readme-extended-settings__actions">
						<button type="button"
							data-zone="footer"
							data-filename="<?php p($basename); ?>"
							data-direction="up"
							class="frx-fileslist-move icon-triangle-n"
							aria-label="<?php p($l->t('Move up')); ?>"
							<?php if ($index === 0): ?>disabled<?php endif; ?>></button>
						<button type="button"
							data-zone="footer"
							data-filename="<?php p($basename); ?>"
							data-direction="down"
							class="frx-fileslist-move icon-triangle-s"
							aria-label="<?php p($l->t('Move down')); ?>"
							<?php if ($index === count($_['fileslist_footer']) - 1): ?>disabled<?php endif; ?>></button>
						<button type="button" data-zone="footer" data-filename="<?php p($basename); ?>"
							class="frx-fileslist-delete icon-delete" aria-label="<?php p($l->t('Remove')); ?>"></button>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
		<div class="files-readme-extended-settings__add">
			<input type="text" id="frx-fileslist-name-footer" placeholder="<?php p($l->t('Footer basename')); ?>" />
			<button type="button" id="frx-fileslist-submit-footer" class="button primary"><?php p($l->t('Add')); ?></button>
		</div>
	</fieldset>

	<fieldset>
		<legend><?php p($l->t('Global footer')); ?></legend>
		<p class="settings-hint">
			<?php p($l->t('Define one global markdown footer directly in settings.')); ?>
		</p>
		<p class="files-readme-extended-settings__row">
			<label for="frx-global-footer-apply-mode"><?php p($l->t('When to apply global footer')); ?></label>
			<select id="frx-global-footer-apply-mode" class="files-readme-extended-settings__input">
				<option value="disabled"<?php if (($_['global_footer_apply_mode'] ?? 'disabled') === 'disabled'): ?> selected<?php endif; ?>><?php p($l->t('Disabled')); ?></option>
				<option value="override_all"<?php if (($_['global_footer_apply_mode'] ?? 'disabled') === 'override_all'): ?> selected<?php endif; ?>><?php p($l->t('Always (override local footer)')); ?></option>
				<option value="if_missing"<?php if (($_['global_footer_apply_mode'] ?? 'disabled') === 'if_missing'): ?> selected<?php endif; ?>><?php p($l->t('Only if no local footer exists')); ?></option>
			</select>
		</p>
		<p id="frx-global-footer-scope-row" class="files-readme-extended-settings__row<?php if (($_['global_footer_apply_mode'] ?? 'disabled') === 'disabled'): ?> files-readme-extended-settings__hidden<?php endif; ?>">
			<label for="frx-global-footer-scope-mode"><?php p($l->t('Where to apply global footer')); ?></label>
			<select id="frx-global-footer-scope-mode" class="files-readme-extended-settings__input">
				<option value="global"<?php if (($_['global_footer_scope_mode'] ?? 'global') === 'global'): ?> selected<?php endif; ?>><?php p($l->t('Everywhere')); ?></option>
				<option value="subtree"<?php if (($_['global_footer_scope_mode'] ?? 'global') === 'subtree'): ?> selected<?php endif; ?>><?php p($l->t('In selected subtree(s)')); ?></option>
				<option value="folder"<?php if (($_['global_footer_scope_mode'] ?? 'global') === 'folder'): ?> selected<?php endif; ?>><?php p($l->t('Specific folders')); ?></option>
			</select>
		</p>
		<div id="frx-global-footer-subtree-settings" class="<?php if (($_['global_footer_scope_mode'] ?? 'global') !== 'subtree'): ?>files-readme-extended-settings__hidden<?php endif; ?>">
			<label><?php p($l->t('Subtree root folders')); ?></label>
			<p class="settings-hint"><?php p($l->t('Add one or more folders. Global footer will be shown in these folders and their subfolders.')); ?></p>
			<ul id="frx-global-footer-root-paths" class="files-readme-extended-settings__list">
				<?php foreach (($_['global_footer_root_paths'] ?? []) as $path): ?>
					<li class="files-readme-extended-settings__list-item files-readme-extended-settings__list-item--path"
						data-path="<?php p($path); ?>">
						<span class="files-readme-extended-settings__basename"><?php p($path); ?></span>
						<div class="files-readme-extended-settings__actions">
							<button type="button"
								class="frx-global-footer-path-delete icon-delete"
								data-path="<?php p($path); ?>"
								aria-label="<?php p($l->t('Remove')); ?>"></button>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
			<div class="files-readme-extended-settings__add">
				<input type="text" id="frx-global-footer-root-path-input"
					placeholder="<?php p($l->t('/Documents/Projects')); ?>" />
				<button type="button" id="frx-global-footer-root-path-add" class="button"><?php p($l->t('Add folder')); ?></button>
				<button type="button" id="frx-global-footer-root-path-pick" class="button"><?php p($l->t('Choose folder')); ?></button>
			</div>
		</div>
		<div id="frx-global-footer-folder-settings" class="<?php if (($_['global_footer_scope_mode'] ?? 'global') !== 'folder'): ?>files-readme-extended-settings__hidden<?php endif; ?>">
			<label><?php p($l->t('Specific folders')); ?></label>
			<p class="settings-hint"><?php p($l->t('Add one or more folders. Global footer applies only in these exact folders, not in subfolders.')); ?></p>
			<ul id="frx-global-footer-scope-paths" class="files-readme-extended-settings__list">
				<?php foreach (($_['global_footer_scope_paths'] ?? []) as $path): ?>
					<li class="files-readme-extended-settings__list-item files-readme-extended-settings__list-item--path"
						data-path="<?php p($path); ?>">
						<span class="files-readme-extended-settings__basename"><?php p($path); ?></span>
						<div class="files-readme-extended-settings__actions">
							<button type="button"
								class="frx-global-footer-scope-path-delete icon-delete"
								data-path="<?php p($path); ?>"
								aria-label="<?php p($l->t('Remove')); ?>"></button>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
			<div class="files-readme-extended-settings__add">
				<input type="text" id="frx-global-footer-scope-path-input"
					placeholder="<?php p($l->t('/Documents/ProjectA')); ?>" />
				<button type="button" id="frx-global-footer-scope-path-add" class="button"><?php p($l->t('Add folder')); ?></button>
				<button type="button" id="frx-global-footer-scope-path-pick" class="button"><?php p($l->t('Choose folder')); ?></button>
			</div>
		</div>
		<div id="frx-global-footer-content-wrap">
			<label for="frx-global-footer-content"><?php p($l->t('Global footer markdown')); ?></label>
			<textarea id="frx-global-footer-content"
				class="files-readme-extended-settings__textarea"
				rows="6"><?php p($_['global_footer_content']); ?></textarea>
			<details id="frx-global-footer-preview-wrap" class="files-readme-extended-settings__preview-wrap">
				<summary><?php p($l->t('Show preview')); ?></summary>
				<div id="frx-global-footer-preview" class="files-readme-extended-settings__preview markdown-body"></div>
			</details>
		</div>
	</fieldset>

	<fieldset>
		<legend><?php p($l->t('Template variables')); ?></legend>
		<p class="settings-hint"><?php p($l->t('Use variables with syntax {{variable}} in markdown content.')); ?></p>
		<details class="files-readme-extended-settings__variables-details">
			<summary><?php p($l->t('Show all variables with description')); ?></summary>
			<table class="files-readme-extended-settings__variables-table">
				<thead>
					<tr>
						<th><?php p($l->t('Variable')); ?></th>
						<th><?php p($l->t('Meaning')); ?></th>
						<th><?php p($l->t('Example')); ?></th>
					</tr>
				</thead>
				<tbody id="frx-template-variables-body">
					<tr data-variable="folder.name">
						<td><code>{{folder.name}}</code></td>
						<td><?php p($l->t('Current folder name')); ?></td>
						<td class="frx-variable-example"></td>
					</tr>
					<tr data-variable="folder.path">
						<td><code>{{folder.path}}</code></td>
						<td><?php p($l->t('Current folder path')); ?></td>
						<td class="frx-variable-example"></td>
					</tr>
					<tr data-variable="date.iso">
						<td><code>{{date.iso}}</code></td>
						<td><?php p($l->t('Current date/time in ISO format')); ?></td>
						<td class="frx-variable-example"></td>
					</tr>
					<tr data-variable="date.local">
						<td><code>{{date.local}}</code></td>
						<td><?php p($l->t('Current local date/time')); ?></td>
						<td class="frx-variable-example"></td>
					</tr>
					<tr data-variable="date.de">
						<td><code>{{date.de}}</code></td>
						<td><?php p($l->t('Current date in de-AT format')); ?></td>
						<td class="frx-variable-example"></td>
					</tr>
					<tr data-variable="date.year">
						<td><code>{{date.year}}</code></td>
						<td><?php p($l->t('Current year (4 digits)')); ?></td>
						<td class="frx-variable-example"></td>
					</tr>
					<tr data-variable="date.format:YYYY-MM-DD">
						<td><code>{{date.format:YYYY-MM-DD}}</code></td>
						<td><?php p($l->t('Custom date format with tokens YYYY, YY, MM, M, DD, D, HH, mm, ss')); ?></td>
						<td class="frx-variable-example"></td>
					</tr>
					<tr data-variable="user.current.username">
						<td><code>{{user.current.username}}</code></td>
						<td><?php p($l->t('Username of current user')); ?></td>
						<td class="frx-variable-example"></td>
					</tr>
					<tr data-variable="user.current.displayName">
						<td><code>{{user.current.displayName}}</code></td>
						<td><?php p($l->t('Display name of current user')); ?></td>
						<td class="frx-variable-example"></td>
					</tr>
					<tr data-variable="user.creator.username">
						<td><code>{{user.creator.username}}</code></td>
						<td><?php p($l->t('Owner username of the rendered markdown file')); ?></td>
						<td class="frx-variable-example"></td>
					</tr>
					<tr data-variable="user.creator.displayName">
						<td><code>{{user.creator.displayName}}</code></td>
						<td><?php p($l->t('Owner display name of the rendered markdown file')); ?></td>
						<td class="frx-variable-example"></td>
					</tr>
					<tr data-variable="nc.name">
						<td><code>{{nc.name}}</code></td>
						<td><?php p($l->t('Nextcloud instance name')); ?></td>
						<td class="frx-variable-example"></td>
					</tr>
					<tr data-variable="nc.url">
						<td><code>{{nc.url}}</code></td>
						<td><?php p($l->t('Nextcloud base URL')); ?></td>
						<td class="frx-variable-example"></td>
					</tr>
					<tr data-variable="nc.slogan">
						<td><code>{{nc.slogan}}</code></td>
						<td><?php p($l->t('Nextcloud slogan')); ?></td>
						<td class="frx-variable-example"></td>
					</tr>
					<tr data-variable="nc.imprintUrl">
						<td><code>{{nc.imprintUrl}}</code></td>
						<td><?php p($l->t('Configured imprint URL')); ?></td>
						<td class="frx-variable-example"></td>
					</tr>
					<tr data-variable="nc.privacyUrl">
						<td><code>{{nc.privacyUrl}}</code></td>
						<td><?php p($l->t('Configured privacy URL')); ?></td>
						<td class="frx-variable-example"></td>
					</tr>
					<tr data-variable="nc.logoUrl">
						<td><code>{{nc.logoUrl}}</code></td>
						<td><?php p($l->t('URL of current Nextcloud logo')); ?></td>
						<td class="frx-variable-example"></td>
					</tr>
				</tbody>
			</table>
		</details>
	</fieldset>

	<fieldset class="files-readme-extended-settings__danger-zone">
		<legend><?php p($l->t('Danger zone')); ?></legend>
		<p class="settings-hint">
			<?php p($l->t('Restore all plugin settings to their installation defaults (basenames, heights, global footer, priorities).')); ?>
		</p>
		<button type="button" id="frx-reset-settings" class="button warning">
			<?php p($l->t('Reset all settings to defaults')); ?>
		</button>
	</fieldset>

	<div id="frx-reset-confirm-dialog"
		class="files-readme-extended-settings__dialog files-readme-extended-settings__hidden"
		role="dialog"
		aria-modal="true"
		aria-labelledby="frx-reset-confirm-title"
		aria-hidden="true">
		<div class="files-readme-extended-settings__dialog-backdrop" data-frx-reset-cancel></div>
		<div class="files-readme-extended-settings__dialog-panel">
			<h3 id="frx-reset-confirm-title"><?php p($l->t('Reset settings?')); ?></h3>
			<p class="files-readme-extended-settings__dialog-text">
				<?php p($l->t('All README Extended settings will be restored to their installation defaults. This cannot be undone.')); ?>
			</p>
			<div class="files-readme-extended-settings__dialog-actions">
				<button type="button" id="frx-reset-confirm-cancel" class="button">
					<?php p($l->t('Cancel')); ?>
				</button>
				<button type="button" id="frx-reset-confirm-accept" class="button warning">
					<?php p($l->t('Reset settings')); ?>
				</button>
			</div>
		</div>
	</div>
</div>
