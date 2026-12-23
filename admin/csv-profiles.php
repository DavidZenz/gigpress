<?php
/* Durable preferences are scoped like reviews but never contain a schedule. */
function gigpress_csv_profiles_key(): string {
	return '_gigpress_csv_profiles_' . get_current_blog_id();
}

function gigpress_csv_profiles(): array {
	$saved = get_user_meta(get_current_user_id(), gigpress_csv_profiles_key(), true);
	return is_array($saved) ? $saved : array();
}

function gigpress_csv_profile_layout(array $headers): string {
	// Order, duplicate labels, case and empty positions all matter.
	return hash('sha256', serialize($headers));
}

function gigpress_csv_profile_change(string $action, string $id, string $name, array $settings = array()): array {
	$failed = array('error' => __('The profile could not be changed. Reload and try again.', 'gigpress'));
	return gigpress_with_data_lock(function () use ($action, $id, $name, $settings, $failed) {
		$profiles = gigpress_csv_profiles();
		if ($action === 'profile-save') $id = wp_generate_uuid4();
		elseif (!isset($profiles[$id])) return $failed;
		if ($action === 'profile-delete') {
			unset($profiles[$id]);
		} elseif ($action === 'profile-update') {
			$profiles[$id] = array('name' => $profiles[$id]['name']) + $settings;
		} else {
			$name = trim(sanitize_text_field($name));
			if ($name === '' || strlen($name) > 160) return array('error' => __('Enter a short profile name.', 'gigpress'));
			foreach ($profiles as $key => $profile) {
				if ($key !== $id && strcasecmp($profile['name'], $name) === 0) {
					return array('error' => __('That profile name is already in use. Choose another name.', 'gigpress'));
				}
			}
			$profiles[$id] = array('name' => $name) + ($settings ?: $profiles[$id]);
		}
		if ($profiles) {
			update_user_meta(get_current_user_id(), gigpress_csv_profiles_key(), wp_slash($profiles));
		} else {
			delete_user_meta(get_current_user_id(), gigpress_csv_profiles_key());
		}
		return gigpress_csv_profiles() === $profiles ? array('id' => $id) : $failed;
	}, function () use ($failed) { return $failed; });
}

function gigpress_csv_profile_manage(): array {
	require_once __DIR__ . '/handlers.php';
	$nonce = $_POST['_wpnonce'] ?? '';
	$id = $_POST['profile_id'] ?? '';
	$action = $_POST['gpaction'] ?? '';
	if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !is_string($id) || !is_string($nonce)
		|| !in_array($action, array('profile-rename', 'profile-delete'), true)
		|| !gigpress_csv_user_can_manage() || !wp_verify_nonce($nonce, 'gigpress-csv-profile-' . $id)
		|| !gigpress_require_database_ready()) {
		return array('error' => __('Reload the import page and try again.', 'gigpress'));
	}
	if ($action === 'profile-delete' && ($_POST['confirm_delete'] ?? '') !== 'y') {
		return array('error' => __('Check the delete confirmation for this profile first.', 'gigpress'));
	}
	$name = is_string($_POST['profile_name'] ?? null) ? wp_unslash($_POST['profile_name']) : '';
	$result = gigpress_csv_profile_change($action, $id, $name);
	if (isset($result['error'])) return $result;
	return array('message' => $action === 'profile-delete' ? __('Profile deleted.', 'gigpress') : __('Profile renamed.', 'gigpress'));
}

function gigpress_csv_apply_profile(array $review, string $token): array {
	$id = $_POST['profile_id'] ?? '';
	$profile = is_string($id) ? (gigpress_csv_profiles()[$id] ?? null) : null;
	if (!$profile) return gigpress_csv_review_screen($review, $token, array(__('Choose an available profile.', 'gigpress')));
	$previous = $review;
	$text = $review['custom']['text'];
	$table = gigpress_csv_source($text, $profile['separator']);
	if (!$table['error'] && gigpress_csv_profile_layout($table['headers']) === $profile['layout']
		&& !gigpress_csv_mapping_errors($table['headers'], $profile['map'], $profile['format'])) {
		$review['custom'] = array('stage' => 'map', 'text' => $text, 'separator' => $profile['separator'],
			'map' => $profile['map'], 'format' => $profile['format']);
	} else {
		// Never carry positional assignments across different headers.
		$review['custom'] = gigpress_csv_mapping_state($text, $review['custom']['separator']);
		$review['custom']['changed'] = true;
	}
	$review['custom']['profile'] = $id;
	return gigpress_csv_save_review($review, $previous);
}

function gigpress_csv_store_profile(array $review, array $previous, string $token, string $action, array $headers): array {
	$custom = $review['custom'];
	$name = is_string($_POST['profile_name'] ?? null) ? wp_unslash($_POST['profile_name']) : '';
	$settings = array('layout' => gigpress_csv_profile_layout($headers), 'map' => $custom['map'],
		'separator' => $custom['separator'], 'format' => $custom['format']);
	$result = gigpress_csv_profile_change($action, $custom['profile'] ?? '', $name, $settings);
	if (isset($result['error'])) return gigpress_csv_review_screen($review, $token, array($result['error']));
	$review['custom']['profile'] = $result['id'];
	unset($review['custom']['changed']);
	$screen = gigpress_csv_save_review($review, $previous);
	$screen['message'] = __('Profile saved. Review the mapped shows when you are ready.', 'gigpress');
	return $screen;
}
