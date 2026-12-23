<?php
/* Downloads contain diagnostics only. The original source stays in the short-lived review. */
function gigpress_csv_report_key(): string {
	return '_gigpress_csv_reports_' . get_current_blog_id();
}

function gigpress_csv_report_rows(array $issues): array {
	$rows = array();
	foreach ($issues as $item) {
		if (in_array($item['group'], array('ready', 'imported'), true)) continue;
		$rows[$item['row']] = array($item['row'], gigpress_csv_outcome_label($item), $item['field'], $item['reason'], $item['next_step']);
	}
	ksort($rows, SORT_NUMERIC);
	return $rows;
}

function gigpress_csv_finish_review(array $review, array $outcomes): array {
	$result = gigpress_csv_import_result($outcomes);
	$issues = gigpress_csv_review_issues($review);
	$result['review_skipped'] = count($issues);
	$result['unselected'] = count($review['omitted'] ?? array());
	$rows = gigpress_csv_report_rows(array_merge($issues, $outcomes));
	if (!$rows) return $result;

	$token = wp_generate_password(48, false, false);
	$report = array('user' => $review['user'], 'blog' => $review['blog'], 'expires' => time() + 15 * MINUTE_IN_SECONDS,
		'token_hash' => hash('sha256', $token), 'rows' => $rows);
	if (add_user_meta($report['user'], gigpress_csv_report_key(), wp_slash($report))) {
		wp_schedule_single_event($report['expires'] + 1, 'gigpress_csv_expire_preview', array($report['user']));
		$result['report_token'] = $token;
	} else {
		$result['report_error'] = __('The import completed but the correction report could not be saved.', 'gigpress');
	}
	return $result;
}

function gigpress_csv_report_for_user(string $token): array {
	if (!gigpress_csv_user_can_manage() || !preg_match('/\A[a-zA-Z0-9]{48}\z/', $token)) return array();
	$user = get_current_user_id();
	$hash = hash('sha256', $token);
	$review = get_user_meta($user, gigpress_csv_preview_key(), true);
	if (gigpress_csv_preview_is_owned($review, $user) && ($review['expires'] ?? 0) > time()
		&& hash_equals($review['token_hash'], $hash) && $review['timezone'] === wp_timezone_string()) {
		return gigpress_csv_report_rows(gigpress_csv_review_issues($review));
	}
	foreach (get_user_meta($user, gigpress_csv_report_key()) as $report) {
		if (gigpress_csv_preview_is_owned($report, $user) && $report['expires'] > time()
			&& hash_equals($report['token_hash'], $hash)) return $report['rows'];
	}
	return array();
}

function gigpress_csv_report_download(): void {
	require_once __DIR__ . '/handlers.php';
	$nonce = $_POST['_wpnonce'] ?? '';
	$token = $_POST['report_token'] ?? '';
	$rows = array();
	if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && is_string($nonce) && is_string($token)
		&& wp_verify_nonce($nonce, 'gigpress-csv-report') && gigpress_require_database_ready()) {
		$rows = gigpress_csv_report_for_user($token);
	}
	if (!$rows) wp_die(esc_html__('This report is unavailable or has expired. Preview the file again.', 'gigpress'), '', array('response' => 403));
	nocache_headers();
	header('Content-Type: text/csv; charset=UTF-8');
	header('Content-Disposition: attachment; filename="gigpress-corrections.csv"');
	$stream = fopen('php://output', 'wb');
	fputcsv($stream, array('Source row', 'Outcome', 'Fields', 'Reason', 'Next step'), ',', '"', '', "\r\n");
	foreach ($rows as $fields) fputcsv($stream, $fields, ',', '"', '', "\r\n");
	fclose($stream);
	exit;
}

function gigpress_csv_report_form(string $token, bool $completed): string {
	$message = $completed ? __('Available for 15 minutes after import.', 'gigpress') : __('Available during this review.', 'gigpress');
	return '<form method="post" class="gp-csv-actions" action="' . esc_url(admin_url('admin-post.php')) . '">' .
		gigpress_csv_nonce_field('gigpress-csv-report') . '<input type="hidden" name="action" value="gigpress_csv_report" />' .
		'<input type="hidden" name="report_token" value="' . esc_attr($token) . '" />' .
		'<button class="button" type="submit">' . esc_html__('Download correction CSV', 'gigpress') . '</button>' .
		'<span class="description">' . esc_html($message . ' ' . __('Use the row numbers to correct your original file.', 'gigpress')) . '</span></form>';
}
