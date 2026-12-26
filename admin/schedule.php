<?php
/** Native Add a show → Multiple dates. Tokens and operations are separate from bulk edits. */
require_once __DIR__ . '/schedule-dates.php';
require_once __DIR__ . '/schedule-screen.php';

function gigpress_schedule_defaults(): array {
	$settings = get_option('gigpress_settings');
	$clock = $settings['default_time'] ?? '';
	return array(
		'mode' => 'individual', 'dates' => '', 'from' => '', 'through' => '', 'weekdays' => array(), 'exclude' => '',
		'clock' => gigpress_time_is_unspecified($clock) ? '' : $clock, 'length' => '1',
		'show_artist_id' => (string) (gigpress_list_positive_id($settings['default_artist'] ?? '') ?: ''),
		'show_venue_id' => (string) (gigpress_list_positive_id($settings['default_venue'] ?? '') ?: ''),
		'show_tour_id' => (string) (gigpress_list_positive_id($settings['default_tour'] ?? '') ?: 0),
		'show_related' => '0', 'show_status' => 'active', 'show_ages' => $settings['default_ages'] ?? 'Not sure',
		'show_price' => '', 'show_tix_url' => '', 'show_tix_phone' => '', 'show_external_url' => '', 'show_notes' => '',
	);
}

function gigpress_schedule_action(string $command, string $token): string {
	return 'gigpress-dates-' . get_current_blog_id() . '-' . $command . '-' . $token;
}

function gigpress_schedule_invalid(): WP_Error {
	return new WP_Error('invalid', __('This schedule is unavailable, expired or already used. Check Schedule history or start again.', 'gigpress'));
}

function gigpress_schedule_open(string $stage, array $data, array $previous = array()): array {
	$record = gigpress_bulk_record($stage, array('channel' => 'dates') + $data);
	gigpress_bulk_schedule($record);
	gigpress_bulk_save($record, true);
	if ($previous) gigpress_bulk_consume($previous);
	return array('kind' => $stage, 'record' => $record);
}

/** Require every control, except unchecked weekday checkboxes. Never silently fill truncated requests. */
function gigpress_schedule_input(array $input): bool {
	$expected = gigpress_schedule_defaults();
	if (array_diff_key($input, $expected) || array_diff_key($expected, $input)) return false;
	foreach ($input as $field => $value) {
		if ($field !== 'weekdays') {
			if (!is_string($value) || strlen($value) > 131072) return false;
		} elseif (!is_array($value) || !array_is_list($value) || count($value) > 7 || array_filter($value, 'is_string') !== $value) return false;
	}
	return true;
}

function gigpress_schedule_dispatch(string $command, array $record, array $input): array|WP_Error {
	$stage = $record['stage'] ?? 'entry';
	if ($command === 'cancel' && in_array($stage, array('review', 'draft'), true)) {
		gigpress_bulk_consume($record);
		return array('kind' => 'entry', 'input' => $record['input'], 'cancelled' => true);
	}
	if ($command === 'review' && in_array($stage, array('entry', 'draft'), true)) {
		$input += array('weekdays' => array());
		if (!gigpress_schedule_input($input)) return gigpress_schedule_invalid();
		$errors = array();
		$proposal = gigpress_schedule_review($input, $errors);
		if ($errors) return array('kind' => 'entry') + compact('errors', 'input', 'record');
		return gigpress_schedule_open('review', $proposal, $record);
	}
	return gigpress_schedule_invalid();
}

function gigpress_schedule_submit(array $post): array|WP_Error {
	$commands = $post['gp_dates'] ?? null;
	$token = $post['gp_record'] ?? null;
	$input = $post['gp_input'] ?? array();
	if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !gigpress_listing_allowed() || ($post['gp_complete'] ?? '') !== '1'
		|| !is_array($commands) || count($commands) !== 1 || !is_string($token) || strlen($token) > 48 || !is_array($input)
		|| isset($post['gpaction']) || isset($post['show_id']) || isset($post['gp_bulk'])) return gigpress_schedule_invalid();
	$command = array_key_first($commands);
	if (!is_string($command) || !is_string($commands[$command]) || ($input && !in_array($command, array('review', 'cancel'), true))
		|| !wp_verify_nonce($commands[$command], gigpress_schedule_action($command, $token))) return gigpress_schedule_invalid();
	return gigpress_with_data_lock(static function () use ($token, $command, $input) {
		$record = $token === '' ? array() : gigpress_bulk_read($token, false, 'dates');
		if ($token !== '' && !$record) return gigpress_schedule_invalid();
		return gigpress_schedule_dispatch($command, $record, $input);
	}, static fn() => new WP_Error('busy', __('Another show change is in progress. Try again.', 'gigpress')));
}
