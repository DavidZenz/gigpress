<?php
/** A public form narrows the published listing. It never writes to the site or the visitor's session. */
require_once __DIR__ . '/listing-selection.php';

function gigpress_visitor_fields($value): ?array {
	if ($value === '') return array();
	$fields = is_string($value) ? explode(',', $value) : $value;
	if (!is_array($fields) || !array_is_list($fields) || !$fields || count($fields) > 4) return null;
	$enabled = array();
	foreach (array('artist', 'tour', 'venue', 'date') as $field) {
		if (in_array($field, $fields, true)) $enabled[] = $field;
	}
	return count($enabled) === count($fields) ? $enabled : null;
}

function gigpress_visitor_id_valid($value): bool {
	return is_string($value) && preg_match('/\A[a-z][a-z0-9-]{0,39}\z/', $value);
}

/** Duplicating a shortcode verbatim must not couple two forms. An authored ID cannot contain "_". */
function gigpress_visitor_instance(string $id): string {
	static $copies = array();
	$copies[$id] = ($copies[$id] ?? 0) + 1;
	return 'gpv_' . $id . ($copies[$id] === 1 ? '' : '_' . $copies[$id]);
}

/** PHP flattens repeated keys and changes dots to underscores. Keep each original pair for other listings. */
function gigpress_visitor_query_parts(): Generator {
	$query = wp_unslash($_SERVER['QUERY_STRING'] ?? '');
	if ($query === '') $query = http_build_query(wp_unslash($_GET), '', '&', PHP_QUERY_RFC3986);
	foreach (explode('&', $query) as $part) {
		if ($part === '') continue;
		[$name, $value] = array_pad(explode('=', $part, 2), 2, '');
		$name = urldecode($name);
		// Use PHP's top-level key for matching and the original spelling for round trips.
		$base = strtr(ltrim(substr($name, 0, strcspn($name, "[\0")), ' '), '. ', '__');
		yield array($base, $name, urldecode($value));
	}
}

/** Apply and Reset stay on this page and carry the same query, excluding action credentials and this form. */
function gigpress_visitor_query(string $key): array {
	$exclude = array('_wpnonce', '_wp_http_referer', 'preview_nonce', 'password', 'action',
		$key . '_artist', $key . '_tour', $key . '_venue', $key . '_date');
	$fields = $reset = array();
	foreach (gigpress_visitor_query_parts() as [$base, $name, $value]) {
		if (!array_key_exists($base, $_GET) || in_array($base, $exclude, true)) continue;
		$fields[] = array($name, $value);
		$reset[] = rawurlencode($name) . '=' . rawurlencode($value);
	}
	return array($fields, '?' . implode('&', $reset) . '#' . $key);
}

/** Reject repeated or array fields even when PHP keeps only the last scalar value. */
function gigpress_visitor_request(string $key, array $fields): ?array {
	$names = array();
	foreach ($fields as $field) $names[$key . '_' . $field] = $field;
	$seen = array();
	foreach (gigpress_visitor_query_parts() as [$base, $name]) {
		if (!isset($names[$base])) continue;
		if ($base !== $name || isset($seen[$name]) || !isset($_GET[$name])) return null;
		$seen[$name] = true;
	}
	$choices = array();
	foreach ($names as $name => $field) {
		if (!array_key_exists($name, $_GET) || $_GET[$name] === '') continue;
		if (!is_string($_GET[$name])) return null;
		$choices[$field] = $_GET[$name];
	}
	return $choices;
}

/** Offer only names on eligible shows, before any visitor choices or display limit. */
function gigpress_visitor_options(string $field, string $source): array {
	[$columns, $where] = match ($field) {
		'artist' => array('a.artist_id AS id, a.artist_name AS name', ''),
		'tour' => array('t.tour_id AS id, t.tour_name AS name', " AND t.tour_status = 'active'"),
		'venue' => array('v.venue_id AS id, v.venue_name AS name, v.venue_city', ''),
	};
	$options = array();
	foreach (gigpress_feed_rows("SELECT DISTINCT $columns" . $source . $where . ' ORDER BY name, id') as $row) {
		$label = gigpress_calendar_plain_text($row->name);
		if (!empty($row->venue_city)) $label .= ' — ' . gigpress_calendar_plain_text($row->venue_city);
		$options[(int) $row->id] = $label;
	}
	return $options;
}

/** A year choice must not remove a publisher's fixed month, even when choosing "All dates". */
function gigpress_visitor_period(string $value, bool $monthly, array $published): ?array {
	if (strlen($value) !== ($monthly ? 7 : 4)) return null;
	$selection = gigpress_public_dates(false, false, array('gigpress_date' => $value));
	if (!$selection['queried'] || $selection['errors']) return null;
	if ($published['from'] !== null) {
		$selection['from'] = max($published['from'], $selection['from']);
		$selection['to'] = min($published['to'], $selection['to']);
		if ($selection['from'] > $selection['to']) return null;
	}
	return $selection;
}

function gigpress_visitor_selection($value, $id, array $filters, string $scope, array $period, array $menu): ?array {
	$fields = gigpress_visitor_fields($value);
	if (!$fields || !gigpress_visitor_id_valid($id) || $period['errors']) return null;
	$key = gigpress_visitor_instance($id);
	$choices = gigpress_visitor_request($key, $fields);
	$valid = $choices !== null;
	$source = gigpress_listing_source($filters, $scope) . gigpress_listing_period_sql($period);
	$options = $narrowed = array();
	foreach (array_diff($fields, array('date')) as $field) {
		$options[$field] = gigpress_visitor_options($field, $source);
		if (!isset($choices[$field])) continue;
		$selected = gigpress_public_id($choices[$field]);
		if (!$selected || !isset($options[$field][$selected])) {
			$valid = false;
			continue;
		}
		$narrowed[$field] = array($selected);
	}
	$date_label = '';
	if (in_array('date', $fields, true)) {
		$monthly = $menu['show_menu'] !== 'yearly';
		$counts = $menu['show_menu_count'] === 'yes';
		$date_label = is_string($menu['menu_title']) ? trim(wp_strip_all_tags($menu['menu_title'])) : '';
		if ($date_label === '') $date_label = $monthly ? __('Month', 'gigpress') : __('Year', 'gigpress');
		$options['date'] = gigpress_listing_period_options($source, $monthly, $menu['menu_sort'], $counts, $narrowed);
		if (isset($choices['date'])) {
			$date = $choices['date'];
			$selected = gigpress_visitor_period($date, $monthly, $period);
			if ($selected === null) {
				$valid = false;
			} else {
				$period = $selected;
				// Keep an empty month visible when a visitor changes the artist or a show moves.
				$options['date'][$date] ??= gigpress_listing_period_label($date, $counts ? 0 : null);
			}
		}
	}
	// Identical selections should have one calendar URL regardless of which group was fixed.
	$filters = $narrowed + $filters;
	ksort($filters);
	return compact('key', 'options', 'choices', 'filters', 'valid', 'period', 'date_label');
}

/** A calendar follows the entities, even if the current period has no matching shows. */
function gigpress_visitor_subscription(array $visitor): string {
	if (!$visitor['valid']) return '';
	$filters = $visitor['filters'];
	$url = $filters ? gigpress_ical_filtered_url($filters) : gigpress_ical_all_url();
	$text = $filters ? __('Subscribe to all dates for this selection', 'gigpress') : __('Subscribe to all shows', 'gigpress');
	$cap = gigpress_ical_past_limit();
	$history = $cap
		/* translators: %s is the maximum number of past shows included in the calendar. */
		? sprintf(_n('Includes ongoing and future shows and up to %s recent past show.',
			'Includes ongoing and future shows and up to %s recent past shows.', $cap, 'gigpress'), number_format_i18n($cap))
		: __('Includes past, ongoing and future shows.', 'gigpress');
	$note = $history . ' ' . __('Date filters and show limits apply only to this page.', 'gigpress');
	$id = $visitor['key'] . '_calendar';
	return '<p class="gigpress-subscribe gigpress-visitor-subscribe">'
		. '<a class="gigpress-ical" type="text/calendar" href="' . esc_url($url) . '" aria-describedby="' . esc_attr($id) . '">'
		. esc_html($text) . '</a><span id="' . esc_attr($id) . '">' . esc_html($note) . '</span></p>';
}

function gigpress_visitor_form(array $visitor): void {
	static $number = 0;
	$key = $visitor['key'];
	/* translators: %d is the position of this filter form on the page. */
	$title = sprintf(__('Filter shows, listing %d', 'gigpress'), ++$number);
	[$query, $reset] = gigpress_visitor_query($key);
	$labels = array(
		'artist' => array(__('Artist', 'gigpress'), __('All artists', 'gigpress')),
		'tour' => array(__('Tour', 'gigpress'), __('All tours', 'gigpress')),
		'venue' => array(__('Venue', 'gigpress'), __('All venues', 'gigpress')),
		'date' => array($visitor['date_label'], __('All dates', 'gigpress')),
	);
	$current_labels = array();
	foreach ($visitor['options'] as $field => $items) {
		$current = $visitor['choices'][$field] ?? '';
		if (isset($items[$current])) $current_labels[] = $items[$current];
	}
	?>
	<form class="gigpress-visitor" id="<?php echo esc_attr($key); ?>" aria-label="<?php echo esc_attr($title); ?>"
		method="get" action="#<?php echo esc_attr($key); ?>" tabindex="-1">
		<?php foreach ($query as [$name, $value]) {
			// These are literal query values. Preserve entity-like text through the browser's HTML parser.
			?>
			<input type="hidden" name="<?php echo esc_attr(str_replace('&', '&amp;', $name)); ?>" value="<?php echo esc_attr(str_replace('&', '&amp;', $value)); ?>" />
		<?php } ?>
		<fieldset>
			<legend><?php esc_html_e('Filter shows', 'gigpress'); ?></legend>
			<div class="gigpress-visitor-fields">
				<?php foreach ($visitor['options'] as $field => $items) {
					$name = $key . '_' . $field;
					$current = $visitor['choices'][$field] ?? '';
					?>
					<div>
						<label for="<?php echo esc_attr($name); ?>"><?php echo esc_html($labels[$field][0]); ?></label>
						<select id="<?php echo esc_attr($name); ?>" name="<?php echo esc_attr($name); ?>">
							<option value=""><?php echo esc_html($labels[$field][1]); ?></option>
							<?php foreach ($items as $value => $label) { ?>
								<option value="<?php echo esc_attr($value); ?>"<?php selected($value, $current); ?>><?php echo esc_html($label); ?></option>
							<?php } ?>
						</select>
					</div>
				<?php } ?>
			</div>
			<?php if (!$visitor['valid']) { ?>
				<p class="gigpress-filter-error" role="status"><?php esc_html_e('A filter is unavailable. Choose another option or reset the filters.', 'gigpress'); ?></p>
			<?php } elseif ($current_labels) { ?>
				<p class="gigpress-visitor-current"><strong><?php esc_html_e('Applied filters', 'gigpress'); ?></strong>
					<?php echo esc_html(implode(' · ', $current_labels)); ?></p>
			<?php } ?>
			<div class="gigpress-visitor-actions">
				<button type="submit"><?php esc_html_e('Apply filters', 'gigpress'); ?></button>
				<a href="<?php echo esc_url($reset); ?>"><?php esc_html_e('Reset filters', 'gigpress'); ?></a>
			</div>
		</fieldset>
	</form>
	<?php
}
