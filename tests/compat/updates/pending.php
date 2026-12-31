<?php
/** A second owner starts a timezone-aware review on the pinned version, independently of the 2.4.5 review. */
if (PHP_SAPI !== 'cli' || !defined('ABSPATH') || !is_readable('/releases/transition.json')) exit(1);
require_once WP_PLUGIN_DIR . '/gigpress/admin/handlers.php';
$transition = json_decode(file_get_contents('/releases/transition.json'), true, 512, JSON_THROW_ON_ERROR);
$key = 'gp_compat_pinned_review';
if ($task === 'begin-pending') {
	if (GIGPRESS_VERSION !== $transition['previous']) throw new RuntimeException('Wrong version for pending review');
	$id = wp_insert_user(array('user_login' => 'tour-reviewer', 'user_pass' => wp_generate_password(32), 'role' => 'editor'));
	if (is_wp_error($id)) throw new RuntimeException('Could not create disposable reviewer');
	$reviewer = new WP_User($id);
	$reviewer->add_cap(get_option('gigpress_settings')['user_level']);
	wp_set_current_user($id);
	$fixture = require '/compat/fixtures/csv/import-records.php';
	$record = array_replace($fixture['base'], array('Artist' => 'Pending Quartet', 'Venue' => 'Pending Hall',
		'Date' => '2032-05-07', 'Time' => '20:00:17', 'Show timezone' => 'Europe/Vienna'));
	$pending = gigpress_csv_create_preview(array($record), false);
	if (empty($pending['token']) || !set_transient($key, $pending['token'], 15 * MINUTE_IN_SECONDS)) {
		throw new RuntimeException('Missing pending timezone review');
	}
}

$owner = get_user_by('login', 'tour-reviewer');
if (!$owner) throw new RuntimeException('Pending review owner missing');
wp_set_current_user($owner->ID);
$token = get_transient($key);
$review = get_user_meta($owner->ID, gigpress_csv_preview_key(), true);
if (!$token || count($review['accepted'] ?? array()) !== 1 || $review['expires'] <= time()
	|| empty($review['accepted'][0]['clock_signature']) || !hash_equals($review['token_hash'], hash('sha256', $token))
	|| ($review['publication'] ?? 'draft') !== 'draft') throw new RuntimeException('Lost pending review or clock');
if ($task !== 'finish-pending') {
	echo hash('sha256', serialize($review));
	return;
}

if (GIGPRESS_VERSION !== $transition['target']) throw new RuntimeException('Unexpected version after retry');
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = array('gpaction' => 'import-confirm', 'review_token' => $token, '_wpnonce' => wp_create_nonce('gigpress-csv-confirm'),
	'selection_page' => '1', 'selection_end' => '1', 'selected' => array('2'), 'import_publication' => 'published');
if (empty(gigpress_csv_confirm_preview()['file_error'])) throw new RuntimeException('Upgraded review allowed publication');
unset($_POST['import_publication']);
$result = gigpress_csv_confirm_preview();
$id = (int) ($result['records']['imported'][0]['show_id'] ?? 0);
if (!$id || ($result['publication'] ?? '') !== 'draft' || empty(gigpress_csv_confirm_preview()['file_error'])) {
	throw new RuntimeException('Expected a single, private confirmation of the pinned review');
}
delete_transient($key);
$original = array_map('intval', get_option('gigpress_browser_fixture')['ids']);
$rows = $wpdb->get_results('SELECT * FROM ' . GIGPRESS_SHOWS, ARRAY_A);
$published = $private = 0;
$protected = fixture_private_rows();
if (count($protected) !== 2) throw new RuntimeException('Lost private ticket fixtures');
foreach ($rows as $row) {
	if (in_array((int) $row['show_id'], $protected, true)) continue;
	$known = in_array((int) $row['show_id'], $original, true);
	if ($row['show_publication'] !== ($known ? 'published' : 'draft')
		|| $row['show_announce_at'] !== '0' || $row['show_announcement'] !== '') {
		throw new RuntimeException('Changed publication state after confirming the old reviews');
	}
	if ((int) $row['show_id'] === $id && ($row['show_timezone'] !== 'Europe/Vienna'
		|| $row['show_time'] !== '20:00:17' || $row['show_date'] !== '2032-05-07')) {
		throw new RuntimeException('Lost the named time of the pending performance');
	}
	if ($known) $published++;
	else $private++;
}
if ($published !== 26 || $private !== 2) throw new RuntimeException('Unexpected upgraded show counts');
echo wp_json_encode(compact('id', 'published', 'private'));
