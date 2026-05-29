<?php
/**
 * @var \OCP\IL10N $l
 * @var array $_
 */

script('files_readme_extended', 'files_readme_extended-config');
style('files_readme_extended', 'admin');
?>

<div id="files-readme-extended-settings" class="section">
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

		<h3><?php p($l->t('Header basenames')); ?></h3>
		<ul id="frx-fileslist-header" class="files-readme-extended-settings__list">
			<?php foreach ($_['fileslist_header'] as $index => $basename): ?>
				<li class="files-readme-extended-settings__list-item" id="frx-fileslist-header-<?php p($basename); ?>"
					data-zone="header"
					data-filename="<?php p($basename); ?>">
					<span class="files-readme-extended-settings__basename"><?php p($basename); ?></span>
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

		<h3><?php p($l->t('Footer basenames')); ?></h3>
		<ul id="frx-fileslist-footer" class="files-readme-extended-settings__list">
			<?php foreach ($_['fileslist_footer'] as $index => $basename): ?>
				<li class="files-readme-extended-settings__list-item" id="frx-fileslist-footer-<?php p($basename); ?>"
					data-zone="footer"
					data-filename="<?php p($basename); ?>">
					<span class="files-readme-extended-settings__basename"><?php p($basename); ?></span>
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
</div>
