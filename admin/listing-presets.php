<?php
/** Listing shortcuts are private user preferences. The public shortcode never reads them. */
function gigpress_listing_presets_key(): string {
	return '_gigpress_listing_presets_' . get_current_blog_id();
}

function gigpress_listing_presets(): array {
	$saved = get_user_meta(get_current_user_id(), gigpress_listing_presets_key(), true);
	return is_array($saved) ? $saved : array();
}

/** Tie a save to the exact settings behind the last successful preview, including without JS. */
function gigpress_listing_review_action(array $settings): string {
	return gigpress_listing_presets_key() . ':review:' . wp_json_encode($settings);
}

function gigpress_listing_preset_action(array $post): array {
	$failed = array('error' => __('Could not use that listing preset. Reload the page and try again.', 'gigpress'));
	$action = $post['gp_listing_preset_action'] ?? '';
	$id = $post['gp_listing_preset_id'] ?? '';
	$nonce = $post['gp_listing_preset_nonce'] ?? '';
	if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !gigpress_listing_allowed()
		|| !is_string($id) || !is_string($nonce) || !wp_verify_nonce($nonce, gigpress_listing_presets_key())
		|| !in_array($action, array('save', 'open', 'update', 'rename', 'delete'), true)) return $failed;

	return gigpress_with_data_lock(function () use ($post, $action, $id, $failed) {
		$presets = gigpress_listing_presets();
		if ($action === 'save') $id = wp_generate_uuid4();
		elseif (!isset($presets[$id])) return array('error' => __('Choose one of your saved listing presets.', 'gigpress'));

		if ($action === 'open') {
			return array('id' => $id, 'settings' => $presets[$id]['settings'],
				'message' => sprintf(__('Opened “%s”.', 'gigpress'), $presets[$id]['name']));
		}
		if ($action === 'delete') {
			if (($post['gp_listing_confirm'] ?? '') !== 'yes') {
				return array('error' => __('Confirm deletion of the selected listing preset first.', 'gigpress'));
			}
			unset($presets[$id]);
		}
		if ($action === 'save' || $action === 'rename') {
			$name = $post['gp_listing_name'] ?? '';
			$name = is_string($name) ? trim(sanitize_text_field($name)) : '';
			if ($name === '' || strlen($name) > 160) return array('error' => __('Enter a short preset name.', 'gigpress'));
			foreach ($presets as $key => $preset) {
				if ($key !== $id && strcasecmp($preset['name'], $name) === 0) {
					return array('error' => __('That listing preset name is already in use. Choose another name.', 'gigpress'));
				}
			}
			$presets[$id]['name'] = $name;
		}
		if ($action === 'save' || $action === 'update') {
			$reviewed = $post['gp_listing_reviewed'] ?? '';
			$preview = gigpress_listing_request($post);
			if (is_wp_error($preview)) return array('error' => $preview->get_error_message(), 'preview' => $preview);
			if (!is_string($reviewed) || !wp_verify_nonce($reviewed, gigpress_listing_review_action($preview['settings']))) {
				return array('error' => __('Review the updated preview, then save the preset again.', 'gigpress'), 'preview' => $preview);
			}
			$presets[$id]['settings'] = $preview['settings'];
		}
		$user = get_current_user_id();
		if ($presets) update_user_meta($user, gigpress_listing_presets_key(), wp_slash($presets));
		else delete_user_meta($user, gigpress_listing_presets_key());
		if (gigpress_listing_presets() !== $presets) return $failed;

		if ($action === 'delete') return array('id' => '', 'message' => __('Listing preset deleted. Published pages are unchanged.', 'gigpress'));
		return array('id' => $id, 'preview' => $preview ?? null,
			'message' => sprintf(__('Saved listing preset “%s”.', 'gigpress'), $presets[$id]['name']));
	}, static fn() => $failed);
}

function gigpress_listing_preset_controls(array|WP_Error $result, string $selected, string $name): void {
	$presets = gigpress_listing_presets();
	$valid = !is_wp_error($result);
	?>
	<section class="gp-listing-panel gp-listing-presets">
		<h2><?php esc_html_e('My listing presets', 'gigpress'); ?></h2>
		<p class="description"><?php esc_html_e('Only you can open these presets on this site. Changing or deleting one leaves published pages unchanged.', 'gigpress'); ?></p>
		<input form="gp-listing-form" type="hidden" name="gp_listing_preset_nonce" value="<?php echo esc_attr(wp_create_nonce(gigpress_listing_presets_key())); ?>">
		<input form="gp-listing-form" type="hidden" id="gp-listing-reviewed" name="gp_listing_reviewed" value="<?php echo esc_attr($valid ? $result['reviewed'] : ''); ?>">
		<?php if ($presets) { ?>
			<label for="gp-listing-preset"><?php esc_html_e('Saved listing', 'gigpress'); ?></label>
			<select form="gp-listing-form" name="gp_listing_preset_id" id="gp-listing-preset">
				<option value=""><?php esc_html_e('Choose a preset', 'gigpress'); ?></option>
				<?php foreach ($presets as $id => $preset) { ?>
					<option value="<?php echo esc_attr($id); ?>" <?php selected($id, $selected); ?>><?php echo esc_html($preset['name']); ?></option>
				<?php } ?>
			</select>
			<div class="gp-listing-actions">
				<button form="gp-listing-form" type="submit" class="button" name="gp_listing_preset_action" value="open"><?php esc_html_e('Open preset', 'gigpress'); ?></button>
				<button form="gp-listing-form" type="submit" class="button" name="gp_listing_preset_action" value="update" <?php disabled(!$valid); ?>><?php esc_html_e('Update from preview', 'gigpress'); ?></button>
			</div>
		<?php } ?>
		<label for="gp-listing-name"><?php esc_html_e('Preset name', 'gigpress'); ?></label>
		<input form="gp-listing-form" type="text" name="gp_listing_name" id="gp-listing-name" maxlength="160" value="<?php echo esc_attr($name); ?>">
		<div class="gp-listing-actions">
			<button form="gp-listing-form" type="submit" class="button" name="gp_listing_preset_action" value="save" <?php disabled(!$valid); ?>><?php esc_html_e('Save as new preset', 'gigpress'); ?></button>
			<?php if ($presets) { ?>
				<button form="gp-listing-form" type="submit" class="button" name="gp_listing_preset_action" value="rename"><?php esc_html_e('Rename selected', 'gigpress'); ?></button>
			<?php } ?>
		</div>
		<?php if ($presets) { ?>
			<div class="gp-listing-actions gp-listing-delete">
				<label><input form="gp-listing-form" type="checkbox" name="gp_listing_confirm" value="yes"> <?php esc_html_e('Confirm deletion', 'gigpress'); ?></label>
				<button form="gp-listing-form" type="submit" class="button-link-delete" name="gp_listing_preset_action" value="delete"><?php esc_html_e('Delete selected preset', 'gigpress'); ?></button>
			</div>
		<?php } ?>
	</section>
	<?php
}
