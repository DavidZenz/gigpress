<?php
/* Custom mapping uses the same private per-site review, lifetime and cleanup as native CSV. */
const GIGPRESS_CSV_REVIEW_PAGE_SIZE = 25;

function gigpress_csv_custom_screen(array $review, string $token, array $errors = array(), int $page = 1): array {
	return array('custom' => $review['custom'], 'token' => $token, 'errors' => $errors, 'page' => $page,
		'include_related' => $review['include_related'], 'accepted_count' => count($review['accepted']));
}

function gigpress_csv_save_mapping(array $review, ?array $previous = null): array {
	$token = wp_generate_password(48, false, false);
	$review['token_hash'] = hash('sha256', $token);
	$saved = gigpress_with_data_lock(function () use ($previous, $review) {
		$user = $review['user'];
		$key = gigpress_csv_preview_key();
		if ($review['expires'] < time()) return false;
		// Consume exactly the preceding step. An older page cannot resurrect a cancelled review.
		if ($previous !== null && !delete_user_meta($user, $key, wp_slash($previous))) return false;
		if (!add_user_meta($user, $key, wp_slash($review), true)) return false;
		if ($previous === null) wp_schedule_single_event($review['expires'] + 1, 'gigpress_csv_expire_preview', array($user));
		return true;
	}, function () { return false; });
	if (!$saved) return gigpress_csv_import_result(array(), array('reason' => __('The CSV session expired or was replaced. Upload the file again.', 'gigpress')));
	return gigpress_csv_custom_screen($review, $token);
}

function gigpress_csv_mapping_state(string $text, string $separator): array {
	$table = gigpress_csv_source($text, $separator);
	return array('stage' => 'map', 'text' => $text, 'separator' => $separator, 'format' => '',
		'map' => $table['error'] ? array() : gigpress_csv_suggest_mapping($table['headers']));
}

function gigpress_csv_start_mapping(string $text, bool $related): array {
	if (strlen($text) > GIGPRESS_CSV_MAX_BYTES || str_contains($text, "\0") || preg_match('//u', $text) !== 1) {
		return gigpress_csv_import_result(array(), array('reason' => __('Choose a UTF-8 CSV file of up to 2 MB.', 'gigpress')));
	}
	$custom = gigpress_csv_mapping_state($text, gigpress_csv_detect_separator($text));
	return gigpress_csv_save_mapping(array('user' => get_current_user_id(), 'blog' => get_current_blog_id(),
		'expires' => time() + 15 * MINUTE_IN_SECONDS, 'timezone' => wp_timezone_string(),
		'include_related' => $related, 'accepted' => array(), 'custom' => $custom));
}

/* Called only after checking the review owner, capability, nonce, token, site and expiry. */
function gigpress_csv_mapping_request(array $review, string $token, string $action): array {
	$previous = $review;
	$custom = $review['custom'];
	$invalid = function () {
		return gigpress_csv_import_result(array(), array('reason' => __('This CSV step is no longer available. Start a new import.', 'gigpress')));
	};
	if ($custom['stage'] === 'review') {
		if ($action === 'import-page') {
			$page = $_POST['review_page'] ?? '';
			if (!is_string($page) || !ctype_digit($page)) return $invalid();
			return gigpress_csv_custom_screen($review, $token, array(), (int) $page);
		}
		if ($action !== 'import-back') return $invalid();
		$review['custom']['stage'] = 'map';
		unset($review['custom']['issues'], $review['custom']['ambiguous']);
		$review['accepted'] = array();
		return gigpress_csv_save_mapping($review, $previous);
	}
	if ($action === 'profile-apply') return gigpress_csv_apply_profile($review, $token);
	if ($action === 'import-separator') {
		$separator = $_POST['separator'] ?? '';
		if (!is_string($separator) || !isset(GIGPRESS_CSV_SEPARATORS[$separator])) {
			return gigpress_csv_custom_screen($review, $token, array(__('Choose a separator.', 'gigpress')));
		}
		if ($separator === $custom['separator']) return gigpress_csv_custom_screen($review, $token);
		$review['custom'] = gigpress_csv_mapping_state($custom['text'], $separator);
		if (isset($custom['profile'])) {
			$review['custom']['profile'] = $custom['profile'];
			$review['custom']['changed'] = true;
		}
		return gigpress_csv_save_mapping($review, $previous);
	}
	if (!in_array($action, array('import-map', 'profile-save', 'profile-update'), true)) return $invalid();
	$table = gigpress_csv_source($custom['text'], $custom['separator']);
	if ($table['error']) return gigpress_csv_custom_screen($review, $token);
	$map = is_array($_POST['mapping'] ?? null) ? wp_unslash($_POST['mapping']) : array();
	$format = is_string($_POST['date_format'] ?? null) ? wp_unslash($_POST['date_format']) : '';
	$errors = gigpress_csv_mapping_errors($table['headers'], $map, $format);
	$review['custom']['map'] = $map;
	$review['custom']['format'] = $format;
	if (!empty($custom['changed']) && ($_POST['confirm_layout'] ?? '') !== 'y') {
		$errors[] = __('Check the new column layout before continuing.', 'gigpress');
	}
	if ($errors) return gigpress_csv_custom_screen($review, $token, $errors);
	if ($action !== 'import-map') return gigpress_csv_store_profile($review, $previous, $token, $action, $table['headers']);
	unset($review['custom']['changed']);

	$records = array();
	$ambiguous = array();
	$dateColumns = array_intersect($map, array('Date', 'End date'));
	foreach ($table['rows'] as $index => $cells) {
		$record = gigpress_csv_map_record($cells, $map, $format, $index + 2);
		$records[] = $record;
		foreach ($dateColumns as $column => $field) {
			if (isset($record[$field]) && gigpress_csv_ambiguous_date($cells[$column])) {
				$ambiguous[$index + 2] = true;
			}
		}
	}
	unset($table);
	list($items, $review['accepted']) = gigpress_csv_preview_rows($records, $review['include_related']);
	$review['custom']['stage'] = 'review';
	$review['custom']['ambiguous'] = $ambiguous;
	$review['custom']['issues'] = array();
	foreach ($items as $item) {
		if ($item['group'] !== 'ready') {
			// Identity is already in the private source. Only retain the reason for display.
			unset($item['identity']);
			$review['custom']['issues'][$item['row']] = $item;
		}
	}
	return gigpress_csv_save_mapping($review, $previous);
}
