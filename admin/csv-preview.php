<?php
/* Private, short-lived import reviews. Raw files are never placed in uploads. */
require_once __DIR__ . '/csv-profiles.php';
const GIGPRESS_CSV_LEGACY_PREVIEW_KEY = '_gigpress_csv_preview';

function gigpress_csv_preview_key(): string {
	return GIGPRESS_CSV_LEGACY_PREVIEW_KEY . '_' . get_current_blog_id();
}

function gigpress_csv_preview_is_owned($review, int $user): bool {
	return is_array($review) && ($review['user'] ?? 0) === $user && ($review['blog'] ?? 0) === get_current_blog_id();
}

function gigpress_csv_discard_legacy_previews(int $user): bool {
	foreach (get_user_meta($user, GIGPRESS_CSV_LEGACY_PREVIEW_KEY) as $review) {
		if (gigpress_csv_preview_is_owned($review, $user) && !delete_user_meta($user, GIGPRESS_CSV_LEGACY_PREVIEW_KEY, wp_slash($review))) return false;
	}
	return true;
}

function gigpress_csv_discard_preview(int $user): bool {
	$key = gigpress_csv_preview_key();
	if (metadata_exists('user', $user, $key) && !delete_user_meta($user, $key)) return false;
	return gigpress_csv_discard_legacy_previews($user);
}

function gigpress_csv_purge_previews(): bool {
	global $wpdb;
	foreach (array(gigpress_csv_preview_key(), gigpress_csv_profiles_key()) as $key) {
		delete_metadata('user', 0, $key, '', true);
		if ((int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->usermeta} WHERE meta_key = %s", $key)) !== 0 || $wpdb->last_error !== '') return false;
	}

	// The old key was shared across sites. Retain any legacy reviews owned by other sites.
	$cursor = 0;
	do {
		$users = $wpdb->get_col($wpdb->prepare("SELECT DISTINCT user_id FROM {$wpdb->usermeta} WHERE meta_key = %s AND user_id > %d ORDER BY user_id LIMIT 100", GIGPRESS_CSV_LEGACY_PREVIEW_KEY, $cursor));
		if ($wpdb->last_error !== '') return false;
		foreach ($users as $user) {
			$cursor = (int) $user;
			if (!gigpress_csv_discard_legacy_previews($cursor)) return false;
		}
	} while (count($users) === 100);
	return wp_unschedule_hook('gigpress_csv_expire_preview') !== false;
}

function gigpress_csv_preview_rows(array $records, bool $include_related): array {
	$items = array(); $accepted = array(); $seen = array(); $venues = array();
	foreach ($records as $index => $raw) {
		$row = $index + 2;
		$prepared = ($raw['group'] ?? '') === 'rejected' ? $raw : gigpress_csv_validate_record((array) $raw, $row, $include_related);
		$item = ($prepared['group'] ?? '') === 'prepared' ? gigpress_csv_persist_record($prepared, true) : $prepared;
		if ($item['group'] === 'ready') {
			$v = $prepared['values'];
			$venueKey = wp_json_encode(array($v['Venue'], $v['City'], $v['Country']));
			$venueDetail = array_intersect_key($v, array_flip(array('Address', 'State', 'Postal code', 'Venue phone', 'Venue URL')));
			$key = wp_json_encode(array($v['Artist'], $v['Date'], $prepared['time'], $venueKey));
			if (isset($venues[$venueKey]) && $venues[$venueKey] !== $venueDetail) $item = gigpress_csv_detail('conflict', $row, $prepared['identity'], 'Venue', __('Earlier rows in this file use different details for this venue.', 'gigpress'), __('Reconcile the venue details and preview the file again.', 'gigpress'));
			elseif (isset($seen[$key])) $item = gigpress_csv_detail('duplicate', $row, $prepared['identity'], '', __('An earlier reviewed row has the same artist, date, time and venue.', 'gigpress'), __('Only the first matching row will be imported.', 'gigpress'));
			else { $accepted[] = array('row' => $row, 'values' => $raw); $seen[$key] = true; $venues[$venueKey] = $venueDetail; }
		}
		$items[] = $item;
	}
	return array($items, $accepted);
}

function gigpress_csv_create_preview(array $records, bool $include_related): array {
	$user = get_current_user_id();
	if (count($records) > GIGPRESS_CSV_MAX_ROWS) {
		gigpress_csv_discard_preview($user);
		$limit = gigpress_csv_row_limit_error();
		return gigpress_csv_import_result(array(), array('reason' => $limit['error'], 'next_step' => $limit['next_step']));
	}
	list($items, $accepted) = gigpress_csv_preview_rows($records, $include_related);
	$token = wp_generate_password(48, false, false);
	$review = array('token_hash' => hash('sha256', $token), 'expires' => time() + 15 * MINUTE_IN_SECONDS,
		'user' => $user, 'blog' => get_current_blog_id(), 'timezone' => wp_timezone_string(), 'include_related' => $include_related, 'accepted' => $accepted);
	$saved = gigpress_with_data_lock(function () use ($user, $review, $accepted) {
		if (!gigpress_csv_discard_preview($user)) return false;
		if (!$accepted) return true;
		if (!add_user_meta($user, gigpress_csv_preview_key(), wp_slash($review), true)) return false;
		wp_schedule_single_event($review['expires'] + 1, 'gigpress_csv_expire_preview', array($user));
		return true;
	}, function () { return false; });
	if (!$saved) return gigpress_csv_import_result(array(), array('reason' => __('The review could not be saved. Preview the CSV again.', 'gigpress')));
	return array('preview' => true, 'items' => $items, 'token' => $accepted ? $token : '', 'accepted_count' => count($accepted));
}

const GIGPRESS_CSV_REVIEW_ACTIONS = array('import-confirm', 'import-cancel', 'import-map', 'import-separator', 'import-back', 'import-page',
	'profile-apply', 'profile-save', 'profile-update');

function gigpress_csv_confirm_preview(): array {
	$failure = function () { return gigpress_csv_import_result(array(), array('reason' => __('This review expired or could not be confirmed. Upload the CSV and preview it again.', 'gigpress'))); };
	$nonce = is_string($_POST['_wpnonce'] ?? null) ? wp_unslash($_POST['_wpnonce']) : '';
	$token = is_string($_POST['review_token'] ?? null) ? wp_unslash($_POST['review_token']) : '';
	if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !in_array($_POST['gpaction'] ?? '', GIGPRESS_CSV_REVIEW_ACTIONS, true) || !gigpress_csv_user_can_manage() || !wp_verify_nonce($nonce, 'gigpress-csv-confirm') || !preg_match('/\A[a-zA-Z0-9]{48}\z/', $token)) return $failure();
	$user = get_current_user_id(); $key = gigpress_csv_preview_key();
	$review = get_user_meta($user, $key, true);
	if ($review === '') {
		$key = GIGPRESS_CSV_LEGACY_PREVIEW_KEY;
		$review = get_user_meta($user, $key, true);
	}
	if (!gigpress_csv_preview_is_owned($review, $user) || !hash_equals($review['token_hash'] ?? '', hash('sha256', $token))) return $failure();
	if (($review['expires'] ?? 0) < time() || ($review['timezone'] ?? '') !== wp_timezone_string()) { delete_user_meta($user, $key, wp_slash($review)); return $failure(); }
	if (!gigpress_require_database_ready()) return $failure();
	$action = $_POST['gpaction'];
	if ($action !== 'import-confirm' && $action !== 'import-cancel') {
		if (!isset($review['custom'])) return $failure();
		return gigpress_csv_mapping_request($review, $token, $action);
	}
	if ($action === 'import-confirm' && isset($review['custom'])) {
		if (empty($review['accepted']) || $review['custom']['stage'] !== 'review') return $failure();
		if ($review['custom']['ambiguous'] && ($_POST['confirm_dates'] ?? '') !== 'y') {
			return gigpress_csv_custom_screen($review, $token, array(__('Confirm how the ambiguous dates are interpreted before importing.', 'gigpress')));
		}
	}
	// Compare-and-delete claims the exact reviewed payload once, before any show write.
	if (!delete_user_meta($user, $key, wp_slash($review))) return $failure();
	if (($_POST['gpaction'] ?? '') === 'import-cancel') return gigpress_csv_import_result(array(), array('reason' => __('Review cancelled. No shows were imported.', 'gigpress')));
	$outcomes = array();
	foreach ($review['accepted'] as $record) {
		$prepared = gigpress_csv_validate_record($record['values'], (int) $record['row'], (bool) $review['include_related']);
		$outcomes[] = $prepared['group'] === 'prepared' ? gigpress_csv_persist_record($prepared) : $prepared;
	}
	return gigpress_csv_import_result($outcomes);
}

function gigpress_csv_render_preview(array $result): string {
	$labels = array('ready' => __('Ready', 'gigpress'), 'duplicate' => __('Duplicate — skipped', 'gigpress'), 'conflict' => __('Conflict — skipped', 'gigpress'), 'rejected' => __('Rejected — skipped', 'gigpress'), 'failed' => __('Could not check — skipped', 'gigpress'));
	$html = '<section id="gp-import-review" tabindex="-1" aria-labelledby="gp-import-review-heading"><h4 id="gp-import-review-heading">' . esc_html__('Review CSV import', 'gigpress') . '</h4><p>' . esc_html__('No shows have been changed. Only Ready rows will be imported. Existing records are never overwritten; conflicts and duplicates are skipped. Correct skipped rows in your source file and preview them again.', 'gigpress') . '</p><ol>';
	foreach ($result['items'] as $item) $html .= '<li><p><strong>' . esc_html(sprintf(__('Row %1$d · %2$s', 'gigpress'), $item['row'], $labels[$item['group']])) . '</strong> — ' . esc_html($item['identity']) . '</p><p>' . esc_html(($item['field'] ? $item['field'] . ': ' : '') . $item['reason']) . ' ' . esc_html($item['next_step']) . '</p></li>';
	$html .= '</ol>';
	if ($result['token']) {
		$html .= '<form method="post">' . gigpress_csv_nonce_field('gigpress-csv-confirm') . '<input type="hidden" name="review_token" value="' . esc_attr($result['token']) . '" /><p>' . esc_html__('This review expires in 15 minutes. Permissions and current records are checked again when you confirm. A new preview replaces your previous review.', 'gigpress') . '</p><button class="button button-primary" name="gpaction" value="import-confirm">' . esc_html(sprintf(_n('Import %d ready row', 'Import %d ready rows', $result['accepted_count'], 'gigpress'), $result['accepted_count'])) . '</button> <button class="button" name="gpaction" value="import-cancel">' . esc_html__('Cancel review', 'gigpress') . '</button></form>';
	}
	return $html . '</section>';
}

function gigpress_csv_nonce_field(string $action): string {
	return '<input type="hidden" name="_wpnonce" value="' . esc_attr(wp_create_nonce($action)) . '" />';
}

function gigpress_csv_template_download(): void {
	if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !gigpress_csv_export_authorized()) { wp_die(esc_html__('You are not authorized to download this template.', 'gigpress'), '', array('response' => 403)); }
	nocache_headers();
	header('Content-Type: text/csv; charset=UTF-8');
	header('Content-Disposition: attachment; filename="gigpress-template.csv"');
	echo gigpress_csv_export_encode(array());
	exit;
}

function gigpress_csv_expire_preview($user): void {
	$user = (int) $user;
	$now = time(); $next = null;
	foreach (array(gigpress_csv_preview_key(), GIGPRESS_CSV_LEGACY_PREVIEW_KEY) as $key) {
		$review = get_user_meta($user, $key, true);
		if (!gigpress_csv_preview_is_owned($review, $user)) continue;
		$expires = (int) ($review['expires'] ?? 0);
		if ($expires < $now) delete_user_meta($user, $key, wp_slash($review));
		elseif ($next === null || $expires < $next) $next = $expires;
	}
	// A prior review's event can run while its replacement is still valid.
	if ($next !== null) wp_schedule_single_event($next + 1, 'gigpress_csv_expire_preview', array($user));
}
