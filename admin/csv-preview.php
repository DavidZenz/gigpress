<?php
/* Private, short-lived import reviews. Raw files are never placed in uploads. */
require_once __DIR__ . '/csv-profiles.php';
require_once __DIR__ . '/csv-selection.php';
require_once __DIR__ . '/csv-report.php';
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
	foreach (array(gigpress_csv_preview_key(), gigpress_csv_profiles_key(), gigpress_csv_report_key()) as $key) {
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
			if (isset($venues[$venueKey]) && $venues[$venueKey]['fields'] !== $venueDetail) {
				$earlier = $venues[$venueKey];
				$differences = array();
				foreach ($venueDetail as $field => $value) {
					if ($earlier['fields'][$field] !== $value) $differences[$field] = array($earlier['fields'][$field], $value);
				}
				$item = gigpress_csv_detail('conflict', $row, $prepared['identity'], implode(', ', array_keys($differences)),
					sprintf(__('Venue details differ from row %d.', 'gigpress'), $earlier['row']),
					__('Reconcile the venue details and preview the file again.', 'gigpress'))
					+ array('differences' => $differences, 'earlier_row' => $earlier['row']);
			} elseif (isset($seen[$key]) && $seen[$key]['timezone'] !== $prepared['timezone']) {
				$item = gigpress_csv_zone_conflict($prepared, $seen[$key]['timezone'], $seen[$key]['row']);
			} elseif (isset($seen[$key])) {
				$item = gigpress_csv_detail('duplicate', $row, $prepared['identity'], 'Artist, Date, Time, Venue',
					sprintf(__('Row %d has the same artist, date, time and venue.', 'gigpress'), $seen[$key]['row']),
					__('Only the first matching row is eligible. Remove the duplicate or correct the source.', 'gigpress'));
			} else {
				$accepted[] = array('row' => $row, 'values' => $raw, 'clock_signature' => $prepared['clock_signature'],
					'description' => $prepared['description']);
				$seen[$key] = array('row' => $row, 'timezone' => $prepared['timezone']);
				$venues[$venueKey] ??= array('row' => $row, 'fields' => $venueDetail);
			}
		}
		$items[] = $item;
	}
	return array($items, $accepted);
}

function gigpress_csv_create_preview(array $records, bool $include_related, string $publication = 'draft'): array {
	if (!gigpress_csv_can_import($publication)) return gigpress_csv_mode_error();
	$user = get_current_user_id();
	if (count($records) > GIGPRESS_CSV_MAX_ROWS) {
		gigpress_csv_discard_preview($user);
		$limit = gigpress_csv_row_limit_error();
		return gigpress_csv_import_result(array(), array('reason' => $limit['error'], 'next_step' => $limit['next_step']));
	}
	list($items, $accepted) = gigpress_csv_preview_rows($records, $include_related);
	$issues = array();
	foreach ($items as $item) if ($item['group'] !== 'ready') $issues[$item['row']] = $item;
	return gigpress_csv_save_review(array('expires' => time() + 15 * MINUTE_IN_SECONDS, 'user' => $user,
		'blog' => get_current_blog_id(), 'timezone' => wp_timezone_string(), 'publication' => $publication, 'include_related' => $include_related,
		'accepted' => $accepted, 'issues' => $issues, 'page' => 1, 'omitted' => array()));
}

const GIGPRESS_CSV_REVIEW_ACTIONS = array('import-confirm', 'import-cancel', 'import-map', 'import-separator', 'import-back',
	'profile-apply', 'profile-save', 'profile-update', ...GIGPRESS_CSV_SELECTION_ACTIONS);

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
	// Reviews created before the choice was available may only import privately.
	$publication = $review['publication'] ?? 'draft';
	if ($_POST['gpaction'] !== 'import-cancel' && (!gigpress_csv_can_import($publication)
		|| (array_key_exists('import_publication', $_POST) && $_POST['import_publication'] !== $publication))) {
		return gigpress_csv_mode_error();
	}
	$site_changed = ($review['timezone'] ?? '') !== wp_timezone_string();
	// Older reviews lack per-row clock facts and must still expire on a site timezone change.
	if (($review['expires'] ?? 0) <= time() || ($site_changed && !isset($review['accepted'][0]['clock_signature']))) { delete_user_meta($user, $key, wp_slash($review)); return $failure(); }
	if (!gigpress_require_database_ready()) return $failure();
	$action = $_POST['gpaction'];
	$stored = $review;
	// Previously issued native reviews have no selection controls. Only those can use the old confirmation.
	if (in_array($action, GIGPRESS_CSV_SELECTION_ACTIONS, true) || ($action === 'import-confirm' && isset($review['omitted']))) {
		if (!isset($review['omitted'])) return $failure();
		$review = gigpress_csv_select_rows($review, $action, $_POST);
		if (!$review) return $failure();
		if ($action !== 'import-confirm') return gigpress_csv_save_review($review, $stored);
		if (count($review['omitted']) === count($review['accepted'])) {
			return gigpress_csv_review_screen($review, $token, array(__('No rows selected. Choose at least one ready row to import.', 'gigpress')));
		}
	}
	if ($action !== 'import-confirm' && $action !== 'import-cancel') {
		if (!isset($review['custom'])) return $failure();
		return gigpress_csv_mapping_request($review, $token, $action);
	}
	if ($action === 'import-confirm' && isset($review['custom'])) {
		if (empty($review['accepted']) || $review['custom']['stage'] !== 'review') return $failure();
		if ($review['custom']['ambiguous'] && ($_POST['confirm_dates'] ?? '') !== 'y') {
			return gigpress_csv_review_screen($review, $token, array(__('Confirm how the ambiguous dates are interpreted before importing.', 'gigpress')));
		}
	}
	// Compare-and-delete claims the exact reviewed payload once, before any show write.
	if (!delete_user_meta($user, $key, wp_slash($stored))) return $failure();
	if (($_POST['gpaction'] ?? '') === 'import-cancel') return gigpress_csv_import_result(array(), array('reason' => __('Review cancelled. No shows were imported.', 'gigpress')));
	$outcomes = array();
	foreach ($review['accepted'] as $record) {
		if (isset($review['omitted'][$record['row']])) continue;
		$prepared = gigpress_csv_validate_record($record['values'], (int) $record['row'], (bool) $review['include_related']);
		if (isset($record['clock_signature']) && ($record['clock_signature'] !== ($prepared['clock_signature'] ?? '')
			|| ($site_changed && $prepared['timezone'] === ''))) {
			$outcomes[] = gigpress_csv_clock_changed($prepared);
			continue;
		}
		$outcomes[] = $prepared['group'] === 'prepared' ? gigpress_csv_persist_record($prepared, false, $publication) : $prepared;
	}
	return array('publication' => $publication) + gigpress_csv_finish_review($review, $outcomes);
}

function gigpress_csv_render_preview(array $result): string {
	$start = ($result['page'] - 1) * GIGPRESS_CSV_REVIEW_PAGE_SIZE;
	ob_start();
	?>
	<section id="gp-import-review" class="gp-custom-csv" tabindex="-1" aria-labelledby="gp-import-review-heading">
		<h4 id="gp-import-review-heading"><?php esc_html_e('Review CSV import', 'gigpress'); ?></h4>
		<p><?php esc_html_e('No shows have been changed. This review expires in 15 minutes. Existing records are never overwritten. Only selected ready rows are checked again and imported.', 'gigpress'); ?></p>
		<?php foreach ($result['errors'] as $error) echo '<p class="notice notice-error inline" role="alert">' . esc_html($error) . '</p>'; ?>
		<?php gigpress_csv_selection_start($result); ?>
		<ol class="gp-native-rows">
			<?php foreach (array_slice($result['items'], $start, GIGPRESS_CSV_REVIEW_PAGE_SIZE) as $item) : ?>
				<li><p><strong><?php echo esc_html(sprintf(__('Row %1$d · %2$s', 'gigpress'), $item['row'], gigpress_csv_outcome_label($item))); ?></strong>
					<?php echo esc_html($item['identity']); ?></p>
					<?php if ($item['group'] === 'ready') gigpress_csv_choice($result, $item['row']);
					else echo gigpress_csv_issue_html($item); ?>
				</li>
			<?php endforeach; ?>
		</ol>
		<?php gigpress_csv_selection_end($result, count($result['items'])); ?>
	</section>
	<?php
	return ob_get_clean();
}

function gigpress_csv_nonce_field(string $action): string {
	return '<input type="hidden" name="_wpnonce" value="' . esc_attr(wp_create_nonce($action)) . '" />';
}

function gigpress_csv_template_download(): void {
	if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !gigpress_csv_export_authorized()) { wp_die(esc_html__('You are not authorized to download this template.', 'gigpress'), '', array('response' => 403)); }
	nocache_headers();
	header('Content-Type: text/csv; charset=UTF-8');
	header('Content-Disposition: attachment; filename="gigpress-template.csv"');
	echo gigpress_csv_export_encode(array(), ($_POST['csv_format'] ?? '') === 'zones');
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
	foreach (get_user_meta($user, gigpress_csv_report_key()) as $report) {
		if (!gigpress_csv_preview_is_owned($report, $user)) continue;
		if ($report['expires'] <= $now) delete_user_meta($user, gigpress_csv_report_key(), wp_slash($report));
		elseif ($next === null || $report['expires'] < $next) $next = $report['expires'];
	}
	// A prior review's event can run while its replacement is still valid.
	if ($next !== null) wp_schedule_single_event($next + 1, 'gigpress_csv_expire_preview', array($user));
}
