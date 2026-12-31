<?php
require_once __DIR__ . '/sale-time.php';

function gigpress_bulk_sale_labels(): array {
	return array('pre' => __('Presale opens', 'gigpress'), 'until' => __('Presale closes', 'gigpress'),
		'start' => __('General sale opens', 'gigpress'), 'end' => __('General sale closes', 'gigpress'),
		'url' => __('Presale URL', 'gigpress'));
}

function gigpress_bulk_review_labels(): array {
	return gigpress_bulk_fields() + array('show_sale_window' => __('Sale times', 'gigpress'),
		'show_presale_url' => __('Presale URL', 'gigpress'), 'tickets' => __('Ticket schedule', 'gigpress'));
}

/** Only store an instruction here. A clock is resolved separately for each checked show. */
function gigpress_bulk_input_patch(array $post): array|WP_Error {
	$patch = gigpress_bulk_patch($post['gp_modes'] ?? null, $post['gp_values'] ?? null);
	if (!array_key_exists('gp_tickets', $post)) return $patch;
	if (is_wp_error($patch) && $patch->get_error_code() !== 'empty') return $patch;
	$input = $post['gp_tickets'];
	$invalid = new WP_Error('tickets', __('Check all ticket choices and provide a value for each Set action.', 'gigpress'));
	if (!is_array($input) || !gigpress_can_publish_shows()) return $invalid;
	$zone = $input['zone'] ?? '';
	$fold = $input['fold'] ?? '';
	if (!is_string($zone) || ($zone !== 'venue' && !gigpress_sale_zone_valid($zone))
		|| !in_array($fold, array('ask', 'first', 'last'), true)) return $invalid;
	$intent = compact('zone', 'fold');
	foreach (gigpress_bulk_sale_labels() as $key => $label) {
		$mode = $input[$key . '_mode'] ?? null;
		$value = $input[$key] ?? null;
		if (!is_string($value) || !in_array($mode, array('keep', 'set', 'clear'), true)) return $invalid;
		if ($mode === 'keep') continue;
		$value = $mode === 'clear' ? '' : trim($value);
		if ($mode === 'set' && ($key === 'url' ? !gigpress_presale_url_valid($value)
			: !preg_match('/\A[1-9]\d{3}-\d\d-\d\dT\d\d:\d\d\z/', $value))) return $invalid;
		$intent[$key] = $value;
	}
	if (count($input) !== 2 + 2 * count(gigpress_bulk_sale_labels())) return $invalid;
	if (count($intent) === 2) return $patch;
	return (is_wp_error($patch) ? array() : $patch) + array('tickets' => $intent);
}

/** Keep a saved instant even when a different zone is chosen for the changed endpoints. */
function gigpress_bulk_sale_proposal(array $show, array $patch, array $data): array|WP_Error {
	$intent = $patch['tickets'];
	$prior = $show['show_sale_window'] ?? '';
	$sale = gigpress_sale_decode($prior);
	if ($prior !== '' && !$sale) return new WP_Error('tickets', __('Repair this sale schedule in the show editor first.', 'gigpress'));
	$venue = $data['venues'][$patch['show_venue_id'] ?? $show['show_venue_id']];
	$target = array_replace($show, $patch);
	$target['show_timezone'] = gigpress_tour_zone($target['show_timezone'], $venue);
	$zone = $intent['zone'] === 'venue'
		? (($venue['venue_timezone'] ?? '') ?: gigpress_event_timezone((object) $target)->getName()) : $intent['zone'];
	$times = array('pre', 'until', 'start', 'end');
	if (!array_intersect($times, array_keys($intent)) && $sale) $zone = $sale['zone'];
	if (!gigpress_sale_zone_valid($zone)) return new WP_Error('zone', __('Check this venue’s timezone.', 'gigpress'));
	$raw = array('gp_sale_zone' => $zone, 'gp_presale_url' => $intent['url'] ?? ($show['show_presale_url'] ?? ''));
	foreach ($times as $key) {
		$name = 'gp_sale_' . $key;
		$raw[$name] = $intent[$key] ?? '';
		if (!isset($intent[$key]) && isset($sale[$key])) {
			$raw[$name] = gigpress_sale_local($sale[$key], $zone)->format('Y-m-d\TH:i');
			$raw[$name . '_at'] = (string) $sale[$key];
		}
	}
	$errors = array();
	$clock = gigpress_sale_clock($raw, $target, $show, $errors);
	if ($errors && $clock['choices'] && $intent['fold'] !== 'ask') {
		foreach ($clock['choices'] as $name => $choices) {
			$raw[$name . '_at'] ??= (string) ($intent['fold'] === 'first' ? array_key_first($choices) : array_key_last($choices));
		}
		$errors = array();
		$clock = gigpress_sale_clock($raw, $target, $show, $errors);
	}
	if ($errors) return new WP_Error('tickets', reset($errors));
	return array('show_sale_window' => $clock['value'], 'show_presale_url' => $clock['url']);
}

function gigpress_bulk_sale_description(string $value, ?string $local = null): string {
	if ($value === '') return __('Immediate when eligible', 'gigpress');
	$sale = gigpress_sale_decode($value);
	if (!$sale) return __('Invalid sale schedule', 'gigpress');
	$lines = array();
	foreach (gigpress_bulk_sale_labels() as $key => $label) {
		if ($key === 'until' && isset($sale['pre']) && !isset($sale['until'])) {
			$lines[] = __('Presale closes at general opening', 'gigpress');
		} elseif (isset($sale[$key])) {
			$line = $label . ' ' . gigpress_sale_label($sale[$key], $sale['zone']) . ' · ' . gmdate('Y-m-d H:i', $sale[$key]) . ' UTC';
			if ($local && $local !== $sale['zone']) $line .= ' · ' . gigpress_sale_label($sale[$key], $local);
			$lines[] = $line;
		}
	}
	return implode("\n", $lines);
}

/** Include deadline transitions even when an idle site has not written a single row. */
function gigpress_bulk_sale_signature(array $before, array $after): string {
	$now = gigpress_current_instant();
	$states = array();
	foreach (array($before, $after) as $row) {
		$states[] = gigpress_effective_publication($row, $now);
		$states[] = $row['show_expire'] >= gigpress_public_day($row['show_timezone'], $now);
		$states[] = gigpress_sale_state((object) $row, $now);
		$states[] = gigpress_bulk_sale_description($row['show_sale_window'] ?? '', gigpress_event_timezone((object) $row)->getName());
	}
	return hash('sha256', serialize($states));
}

/** Use only the server's per-show resolution, never the common instruction as a column. */
function gigpress_bulk_reviewed_changes(array $row, array $patch): array {
	unset($patch['tickets']);
	$changes = array_intersect_key($patch + ($row['sale_changes'] ?? array()), $row['original']);
	if (isset($changes['show_timezone'])) $changes['show_timezone'] = $row['timezone'];
	return $changes;
}

function gigpress_bulk_sale_matches(array $row, array $show, array $patch, array $data): bool {
	if (isset($patch['tickets'])) {
		if (!gigpress_can_publish_shows() || !isset($row['sale_signature'])) return false;
		$proposal = gigpress_bulk_sale_proposal($show, $patch, $data);
		if (is_wp_error($proposal) || $proposal !== ($row['sale_changes'] ?? null)) return false;
	}
	if (!isset($row['sale_signature'])) return true;
	$after = array_replace($show, gigpress_bulk_reviewed_changes($row, $patch));
	return $row['sale_signature'] === gigpress_bulk_sale_signature($show, $after);
}

/** Raw columns cannot be written through the general bulk input allowlist. */
function gigpress_bulk_sale_write_allowed(array $show, array $changes): bool {
	if (!array_key_exists('show_sale_window', $changes) && !array_key_exists('show_presale_url', $changes)) return true;
	if (!gigpress_can_publish_shows()) return false;
	$target = array_replace($show, $changes);
	$window = $target['show_sale_window'];
	$url = $target['show_presale_url'];
	if (!is_string($window) || !is_string($url)) return false;
	$sale = gigpress_sale_decode($window);
	if ($window !== '' && !$sale) return false;
	return isset($sale['pre']) ? gigpress_presale_url_valid($url) : $url === '';
}
