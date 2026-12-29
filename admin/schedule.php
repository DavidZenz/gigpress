<?php
/** Native Add a show → Multiple dates. Tokens and operations are separate from bulk edits. */
require_once __DIR__ . '/schedule-dates.php';
require_once __DIR__ . '/schedule-screen.php';
require_once __DIR__ . '/schedule-save.php';

function gigpress_schedule_defaults(): array {
	$settings = get_option('gigpress_settings');
	$clock = $settings['default_time'] ?? '';
	return array(
		'mode' => 'individual', 'dates' => '', 'from' => '', 'through' => '', 'weekdays' => array(), 'exclude' => '',
		'timezone' => 'venue', 'clock' => gigpress_time_is_unspecified($clock) ? '' : $clock, 'length' => '1',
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

function gigpress_schedule_open(string $stage, array $data, array $previous = array(), ?int $deadline = null): array {
	$record = gigpress_bulk_record($stage, array('channel' => 'dates') + $data);
	if ($deadline !== null) $record['expires'] = min($record['expires'], $deadline);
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

/** Keep the proposed corrections even if a shared destination disappeared while editing one row. */
function gigpress_schedule_draft(array $record, array $overrides, array $errors = array()): array {
	$input = $record['input'];
	$draft = gigpress_schedule_open('draft', compact('input', 'overrides'), $record);
	return array('kind' => 'entry', 'record' => $draft['record']) + compact('input', 'errors');
}

/** Index addresses a row of this immutable review only. Changes mint a new preview. */
function gigpress_schedule_change(string $command, array $record, array $input): array|WP_Error {
	if (isset($record['parent'])) return gigpress_schedule_invalid();
	if ($command === 'correct') return gigpress_schedule_draft($record, $record['overrides']);
	if ($command === 'back') return array('kind' => 'review', 'record' => $record);
	if (!preg_match('/\A(change|update|reset)_(0|[1-9]\d?)\z/', $command, $parts)) return gigpress_schedule_invalid();
	$index = (int) $parts[2];
	$row = $record['rows'][$index] ?? null;
	if (!$row) return gigpress_schedule_invalid();
	$errors = array();
	$overrides = $record['overrides'];
	$key = $row['key'];
	if ($parts[1] === 'change') {
		$input = array('venue' => $row['venue'], 'timezone' => $row['choice'] ?? '', 'clock' => gigpress_time_is_unspecified($row['time']) ? '' : $row['time']);
		return array('kind' => 'change') + compact('record', 'index', 'input');
	}
	if ($parts[1] === 'reset') {
		unset($overrides[$key]);
	} else {
		$input += array('timezone' => $row['choice'] ?? '');
		if (count($input) !== 3 || !is_string($input['timezone']) || !is_string($input['venue'] ?? null) || !is_string($input['clock'] ?? null)) return gigpress_schedule_invalid();
		$venue = $input['venue'];
		$venues = gigpress_list_positive_id($venue) ? gigpress_bulk_records(GIGPRESS_VENUES, 'venue_id', array($venue), false) : array();
		if (!isset($venues[$venue])) {
			$errors['venue'] = __('Choose an existing venue.', 'gigpress');
		}
		$time = gigpress_schedule_clock($input['clock']);
		if ($time === null) $errors['clock'] = __('Choose a valid time or leave it empty.', 'gigpress');
		$timezone = $input['timezone'];
		if ($timezone !== 'venue' && !gigpress_timezone_valid($timezone)) {
			$errors['timezone'] = __('Choose the venue default, WordPress site time or a named timezone.', 'gigpress');
		}
		if (!$errors) {
			$zone = gigpress_tour_zone($timezone, $venues[$venue]);
			$clock = gigpress_tour_clock($row['date'], $row['end'], $time, $zone);
			if ($clock['problem']) $errors['clock'] = $clock['problem'];
		}
		if ($errors) return array('kind' => 'change') + compact('record', 'index', 'input', 'errors');
		$overrides[$key] = array_diff_assoc(compact('venue', 'time', 'timezone'), array(
			'timezone' => $record['input']['timezone'] ?? '',
			'venue' => $record['input']['show_venue_id'], 'time' => gigpress_schedule_clock($record['input']['clock'])));
		if (!$overrides[$key]) unset($overrides[$key]);
	}
	$proposal = gigpress_schedule_review($record['input'], $errors, $overrides);
	if ($errors) return gigpress_schedule_draft($record, $overrides, $errors);
	return gigpress_schedule_open('review', $proposal, $record);
}

function gigpress_schedule_dispatch(string $command, array $record, array $input): array|WP_Error {
	$stage = $record['stage'] ?? 'entry';
	if ($command === 'cancel' && in_array($stage, array('review', 'draft'), true)) {
		gigpress_bulk_consume($record);
		if (isset($record['parent'])) {
			$parent = gigpress_bulk_read($record['parent'], false, 'dates');
			return $parent ? array('kind' => 'report', 'record' => $parent) : gigpress_schedule_invalid();
		}
		return array('kind' => 'entry', 'input' => $record['input'], 'cancelled' => true);
	}
	if ($command === 'review' && in_array($stage, array('entry', 'draft'), true)) {
		$input += array('weekdays' => array());
		if (!gigpress_schedule_input($input)) return gigpress_schedule_invalid();
		$errors = array();
		$proposal = gigpress_schedule_review($input, $errors, $record['overrides'] ?? array());
		if ($errors) return array('kind' => 'entry') + compact('errors', 'input', 'record');
		return gigpress_schedule_open('review', $proposal, $record);
	}
	if ($stage === 'report' && $command === 'view') return array('kind' => 'report', 'record' => $record);
	if ($stage === 'report' && $command === 'retry') return gigpress_schedule_retry($record);
	if ($stage === 'review' && $command === 'confirm') return gigpress_schedule_confirm($record);
	if ($stage === 'review') return gigpress_schedule_change($command, $record, $input);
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
	if (!is_string($command) || !is_string($commands[$command]) || ($input && !preg_match('/\A(review|cancel|back|(?:reset|update)_\d{1,2})\z/', $command))
		|| !wp_verify_nonce($commands[$command], gigpress_schedule_action($command, $token))) return gigpress_schedule_invalid();
	return gigpress_with_data_lock(static function () use ($token, $command, $input) {
		if (!gigpress_can_publish_shows()) return new WP_Error('publication', gigpress_publication_denied());
		$record = $token === '' ? array() : gigpress_bulk_read($token, false, 'dates');
		if ($token !== '' && !$record) return gigpress_schedule_invalid();
		return gigpress_schedule_dispatch($command, $record, $input);
	}, static fn() => new WP_Error('busy', __('Another show change is in progress. Try again.', 'gigpress')));
}
