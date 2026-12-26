<?php
/** Private, non-autoloaded site options. Read from the database, including inside the edit transaction. */
function gigpress_bulk_prefix(): string {
	$scope = array(get_current_blog_id(), get_current_user_id(), (string) get_option('gigpress_confirmation_epoch', ''));
	return 'gigpress_bulk_edit_' . hash('sha256', serialize($scope)) . '_';
}

function gigpress_bulk_record(string $stage, array $data): array {
	return array(
		'version' => 1, 'stage' => $stage, 'token' => $stage . '_' . wp_generate_password(40, false, false),
		'owner' => get_current_user_id(), 'site' => get_current_blog_id(), 'created' => time(),
		'expires' => time() + ($stage === 'report' ? DAY_IN_SECONDS : 15 * MINUTE_IN_SECONDS),
	) + $data;
}

function gigpress_bulk_raw(string $key, bool $lock = false): ?string {
	global $wpdb;
	$sql = $wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $key);
	$rows = gigpress_permanent_rows($sql . ($lock ? ' FOR UPDATE' : ''));
	return $rows[0]['option_value'] ?? null;
}

function gigpress_bulk_read(string $token, bool $lock = false): array {
	if (!gigpress_listing_allowed() || !preg_match('/\A(draft|review|report)_[a-zA-Z0-9]{40}\z/', $token, $parts)) return array();
	$raw = gigpress_bulk_raw(gigpress_bulk_prefix() . $token, $lock);
	if ($raw === null) return array();
	$record = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
	if (($record['version'] ?? 0) !== 1 || ($record['site'] ?? 0) !== get_current_blog_id()
		|| ($record['owner'] ?? 0) !== get_current_user_id() || ($record['token'] ?? '') !== $token
		|| ($parts[1] === 'report' && ($record['complete'] ?? false) !== true)
		|| ($record['stage'] ?? '') !== $parts[1] || !is_int($record['expires'] ?? null) || $record['expires'] <= time()) return array();
	return $record;
}

function gigpress_bulk_schedule(array $record): void {
	$key = gigpress_bulk_prefix() . $record['token'];
	if (!wp_schedule_single_event($record['expires'], 'gigpress_bulk_expire', array($key))) throw new RuntimeException('schedule_failed');
}

function gigpress_bulk_save(array $record, bool $create = false): void {
	global $wpdb;
	$key = gigpress_bulk_prefix() . $record['token'];
	$value = json_encode($record, JSON_THROW_ON_ERROR);
	$written = $create
		? $wpdb->insert($wpdb->options, array('option_name' => $key, 'option_value' => $value, 'autoload' => 'no'))
		: $wpdb->update($wpdb->options, array('option_value' => $value), array('option_name' => $key));
	if ($written !== 1 || gigpress_bulk_raw($key) !== $value) throw new RuntimeException('storage_failed');
	wp_cache_delete($key, 'options');
}

function gigpress_bulk_consume(array $record): void {
	if (!gigpress_permanent_consume(gigpress_bulk_prefix() . $record['token'], json_encode($record, JSON_THROW_ON_ERROR))) {
		throw new RuntimeException('already_consumed');
	}
}

function gigpress_bulk_expire(string $key): void {
	if (!preg_match('/\Agigpress_bulk_edit_[0-9a-f]{64}_(draft|review|report)_[a-zA-Z0-9]{40}\z/', $key)) return;
	global $wpdb;
	$previous = $wpdb->suppress_errors(true);
	try {
		$raw = gigpress_bulk_raw($key);
		if ($raw === null) return;
		$record = json_decode($raw, true);
		if (($record['expires'] ?? 0) <= time()) gigpress_permanent_consume($key, $raw);
	} catch (Throwable $error) {
		// Expiry is enforced synchronously even if cleanup has to be retried.
		wp_schedule_single_event(time() + HOUR_IN_SECONDS, 'gigpress_bulk_expire', array($key));
	} finally { $wpdb->suppress_errors($previous); }
}
