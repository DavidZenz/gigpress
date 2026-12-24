<?php
/** Private editor shortcuts. Public requests only use IDs embedded in the link. */
function gigpress_calendar_presets_key(): string {
	return '_gigpress_calendar_presets_' . get_current_blog_id();
}

function gigpress_calendar_presets(): array {
	$saved = get_user_meta(get_current_user_id(), gigpress_calendar_presets_key(), true);
	return is_array($saved) ? $saved : array();
}

/** Accept only explicit preset actions. Revalidate the displayed selection before storing it. */
function gigpress_calendar_preset_action(array $post): array {
	$failed = array('error' => __('Could not use that preset. Reload the page and try again.', 'gigpress'));
	$action = $post['gp_preset_action'] ?? '';
	$id = $post['gp_preset_id'] ?? '';
	$nonce = $post['gp_preset_nonce'] ?? '';
	if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !current_user_can('manage_options')
		|| !is_string($id) || !is_string($nonce) || !wp_verify_nonce($nonce, gigpress_calendar_presets_key())
		|| !in_array($action, array('save', 'open', 'update', 'rename', 'delete'), true)) return $failed;

	return gigpress_with_data_lock(function () use ($post, $action, $id, $failed) {
		$presets = gigpress_calendar_presets();
		if ($action === 'save') $id = wp_generate_uuid4();
		elseif (!isset($presets[$id])) return array('error' => __('Choose one of your saved presets.', 'gigpress'));

		if ($action === 'open') return array('id' => $id, 'selection' => $presets[$id]['selection']);
		if ($action === 'delete') {
			if (($post['gp_confirm_delete'] ?? '') !== 'yes') {
				return array('error' => __('Confirm deletion of the selected preset first.', 'gigpress'));
			}
			unset($presets[$id]);
		} else {
			if ($action !== 'update') {
				$name = is_string($post['gp_preset_name'] ?? null) ? trim(sanitize_text_field($post['gp_preset_name'])) : '';
				if ($name === '' || strlen($name) > 160) return array('error' => __('Enter a short preset name.', 'gigpress'));
				foreach ($presets as $key => $preset) {
					if ($key !== $id && strcasecmp($preset['name'], $name) === 0) {
						return array('error' => __('Choose a different preset name. That name is already in use.', 'gigpress'));
					}
				}
				$presets[$id]['name'] = $name;
			}
			if ($action !== 'rename') {
				$input = $post['gp_preview'] ?? null;
				if (!is_array($input) || array_diff(array('scope', 'artist', 'tour', 'venue'), array_keys($input))) return $failed;
				$preview = gigpress_calendar_preview_data($input);
				if (is_wp_error($preview)) return array('error' => $preview->get_error_message());
				$presets[$id]['selection'] = $preview['selection'];
			}
		}

		$user = get_current_user_id();
		if ($presets) update_user_meta($user, gigpress_calendar_presets_key(), wp_slash($presets));
		else delete_user_meta($user, gigpress_calendar_presets_key());
		if (gigpress_calendar_presets() !== $presets) return $failed;

		if ($action === 'delete') return array('message' => __('Preset deleted. Shared links still work.', 'gigpress'));
		return array('id' => $id, 'selection' => $presets[$id]['selection'],
			'message' => sprintf(__('Saved preset “%s”.', 'gigpress'), $presets[$id]['name']));
	}, static fn() => $failed);
}

function gigpress_calendar_preset_controls(array $preview, string $selected): void {
	$presets = gigpress_calendar_presets();
	?>
	<fieldset class="gp-calendar-presets">
		<legend><?php esc_html_e('My calendar presets', 'gigpress'); ?></legend>
		<p class="description"><?php esc_html_e('Only you can use these presets on this site. Changing or deleting one leaves shared links unchanged.', 'gigpress'); ?></p>
		<p class="description"><?php esc_html_e('Check the preview before saving or updating a preset. Preset actions reload the page, so save other settings first.', 'gigpress'); ?></p>
		<?php foreach (array('scope', 'artist', 'tour', 'venue') as $key) { ?>
			<input type="hidden" form="gp-preset-form" name="gp_preview[<?php echo esc_attr($key); ?>]" data-filter="<?php echo esc_attr($key); ?>" value="<?php echo esc_attr($preview['selection'][$key] ?? ''); ?>" />
		<?php } ?>
		<?php if ($presets) { ?>
			<label for="gp-preset-id"><?php esc_html_e('Saved preset', 'gigpress'); ?></label>
			<div class="gp-calendar-actions">
				<select form="gp-preset-form" id="gp-preset-id" name="gp_preset_id">
					<option value=""><?php esc_html_e('Choose a preset', 'gigpress'); ?></option>
					<?php foreach ($presets as $id => $preset) { ?>
						<option value="<?php echo esc_attr($id); ?>" <?php selected($selected, $id); ?>><?php echo esc_html($preset['name']); ?></option>
					<?php } ?>
				</select>
				<button class="button" type="submit" form="gp-preset-form" name="gp_preset_action" value="open"><?php esc_html_e('Open preset', 'gigpress'); ?></button>
				<button class="button" type="submit" form="gp-preset-form" name="gp_preset_action" value="update" <?php disabled(!$preview); ?>><?php esc_html_e('Update from preview', 'gigpress'); ?></button>
			</div>
		<?php } ?>
		<label for="gp-preset-name"><?php esc_html_e('New preset name', 'gigpress'); ?></label>
		<div class="gp-calendar-actions">
			<input type="text" form="gp-preset-form" id="gp-preset-name" name="gp_preset_name" maxlength="160" />
			<button class="button" type="submit" form="gp-preset-form" name="gp_preset_action" value="save" <?php disabled(!$preview); ?>><?php esc_html_e('Save as new preset', 'gigpress'); ?></button>
			<?php if ($presets) { ?>
				<button class="button" type="submit" form="gp-preset-form" name="gp_preset_action" value="rename"><?php esc_html_e('Rename selected', 'gigpress'); ?></button>
			<?php } ?>
		</div>
		<?php if ($presets) { ?>
			<div class="gp-calendar-actions">
				<label><input type="checkbox" form="gp-preset-form" name="gp_confirm_delete" value="yes" /> <?php esc_html_e('Confirm deletion', 'gigpress'); ?></label>
				<button class="button" type="submit" form="gp-preset-form" name="gp_preset_action" value="delete"><?php esc_html_e('Delete selected preset', 'gigpress'); ?></button>
			</div>
		<?php } ?>
	</fieldset>
	<?php
}
