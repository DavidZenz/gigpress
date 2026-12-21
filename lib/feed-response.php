<?php
const GIGPRESS_PUBLIC_FEEDS = array('gigpress', 'gigpress-ical', 'gigpress-ical-all', 'gigpress-ical-filtered', 'gigpress-ical-stable');

/** Core's post-modification validators do not describe GigPress tables.
 * Capture ours before WP::send_headers can terminate a request using its own tag.
 */
function gigpress_feed_capture_condition($wp): void {
	if (!in_array($wp->query_vars['feed'] ?? '', GIGPRESS_PUBLIC_FEEDS, true)) return;
	$GLOBALS['gigpress_feed_request_condition'] = isset($_SERVER['HTTP_IF_NONE_MATCH']) && is_string($_SERVER['HTTP_IF_NONE_MATCH']) ? wp_unslash($_SERVER['HTTP_IF_NONE_MATCH']) : '';
	unset($_SERVER['HTTP_IF_NONE_MATCH'], $_SERVER['HTTP_IF_MODIFIED_SINCE']);
}

function gigpress_feed_core_headers($headers, $wp) {
	if (in_array($wp->query_vars['feed'] ?? '', GIGPRESS_PUBLIC_FEEDS, true)) unset($headers['ETag'], $headers['Last-Modified']);
	return $headers;
}

function gigpress_feed_allow_head($exit) {
	return in_array(get_query_var('feed'), GIGPRESS_PUBLIC_FEEDS, true) ? false : $exit;
}
add_action('parse_request', 'gigpress_feed_capture_condition');
add_filter('wp_headers', 'gigpress_feed_core_headers', 10, 2);
add_filter('exit_on_http_head', 'gigpress_feed_allow_head');

/** Read a feed query without letting a database diagnostic corrupt the response. */
function gigpress_feed_rows(string $sql): array {
	global $wpdb;
	$previous = $wpdb->suppress_errors(true);
	try {
		$wpdb->last_error = '';
		$rows = $wpdb->get_results($sql);
		if ($wpdb->last_error !== '' || !is_array($rows)) throw new RuntimeException('GigPress feed query failed.');
		return $rows;
	} finally { $wpdb->suppress_errors($previous); }
}

/** Match weak validators for GET/HEAD, including a comma-separated validator list. */
function gigpress_feed_etag_matches(string $etag, string $condition): bool {
	if (trim($condition) === '*') return true;
	preg_match_all('/(?:W\/)?"[^"\r\n]*"/', $condition, $matches);
	foreach ($matches[0] as $candidate) if (preg_replace('/^W\//', '', $candidate) === preg_replace('/^W\//', '', $etag)) return true;
	return false;
}

function gigpress_feed_unavailable(): void {
	gigpress_feed_error(503, __('GigPress could not generate a complete feed. Please try again later.', 'gigpress'));
}

function gigpress_feed_error(int $status, string $message): void {
	status_header($status);
	nocache_headers();
	header_remove('ETag'); header_remove('Content-Disposition');
	header('Cache-Control: no-store, max-age=0');
	header('Content-Type: text/plain; charset=UTF-8');
	if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') echo esc_html($message);
}

/** Spool the entire response before emitting headers or bytes. Large feeds spill to disk.
 * No shared content cache: each request reflects current records and settings.
 */
function gigpress_feed_response(callable $producer, string $type, string $filename = '', bool $calendar = false): void {
	$stream = fopen('php://temp/maxmemory:2097152', 'w+b');
	if ($stream === false) { gigpress_feed_unavailable(); return; }
	$level = ob_get_level();
	try {
		ob_start(function ($chunk) use ($stream) {
			$length = strlen($chunk); $written = 0;
			while ($written < $length) {
				$bytes = fwrite($stream, substr($chunk, $written));
				if ($bytes === false || $bytes === 0) throw new RuntimeException('GigPress feed spool failed.');
				$written += $bytes;
			}
			return '';
		}, 8192);
		$producer();
		ob_end_flush();
		if (!fflush($stream) || !rewind($stream)) throw new RuntimeException('GigPress feed spool could not be read.');
		$hash = hash_init('sha256');
		if ($calendar) {
			// DTSTAMP records serialization time. Exclude it from a weak semantic validator.
			while (($line = fgets($stream)) !== false) if (strpos($line, 'DTSTAMP:') !== 0) hash_update($hash, $line);
		} else hash_update_stream($hash, $stream);
		if (!feof($stream) || !rewind($stream)) throw new RuntimeException('GigPress feed spool was incomplete.');
		$etag = 'W/"' . hash_final($hash) . '"';
		$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
		header('Cache-Control: private, no-cache, must-revalidate');
		header('ETag: ' . $etag);
		$condition = $GLOBALS['gigpress_feed_request_condition'] ?? wp_unslash((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''));
		if (in_array($method, array('GET', 'HEAD'), true) && gigpress_feed_etag_matches($etag, $condition)) {
			status_header(304); return;
		}
		status_header(200);
		header('Content-Type: ' . $type);
		if ($filename !== '') header('Content-Disposition: attachment; filename="' . sanitize_file_name($filename) . '"');
		if ($method !== 'HEAD') fpassthru($stream);
	} catch (Throwable $error) {
		while (ob_get_level() > $level) ob_end_clean();
		error_log('GigPress feed generation unavailable: ' . $error->getMessage());
		gigpress_feed_unavailable();
	} finally { fclose($stream); }
}
