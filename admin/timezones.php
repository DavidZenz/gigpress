<?php
require_once __DIR__ . '/sale-time.php';
/** Resolve only while preparing a new choice. Readers use the value saved on the show. */
function gigpress_show_timezone(array $raw, ?array $existing, array &$errors): string {
	global $wpdb;
	$venue = (string) ($raw['show_venue_id'] ?? '');
	$choice = $raw['show_timezone'] ?? ($existing['show_timezone'] ?? 'venue');
	$default = $raw['venue_timezone'] ?? '';
	if ($venue === 'new' && (!is_string($default) || !gigpress_timezone_valid($default))) {
		$errors['venue_timezone'] = __('Choose a named timezone or WordPress site time for this venue.', 'gigpress');
		return '';
	}
	if ($choice === 'venue') {
		if ($venue === 'new') return $default;
		if (preg_match('/\A[1-9][0-9]{0,17}\z/', $venue)) {
			// get_var() maps the valid empty site choice to null, just like a missing venue.
			$row = $wpdb->get_row($wpdb->prepare('SELECT venue_timezone FROM ' . GIGPRESS_VENUES . ' WHERE venue_id = %d', $venue));
			$choice = $row->venue_timezone ?? null;
			if ($choice !== null && gigpress_timezone_valid($choice)) return $choice;
		}
		$errors['show_venue_id'] = __('Choose an available venue to use its timezone.', 'gigpress');
		return '';
	}
	if (!is_string($choice) || !gigpress_timezone_valid($choice)) {
		$errors['show_timezone'] = __('Choose the venue default, WordPress site time or a named timezone.', 'gigpress');
		return '';
	}
	return $choice;
}

/** Read only the submitted dates and clock. Never prepare related records here. */
function gigpress_show_clock(array $raw, ?array $existing, array &$errors): array {
	$clock = gigpress_performance_clock($raw, $existing, $errors);
	if (!$clock) return array();
	$sale = gigpress_sale_clock($raw, $clock['fields'], $existing, $errors);
	$clock['sale'] = $sale;
	$clock['fields']['show_sale_window'] = $sale['value'];
	$clock['fields']['show_presale_url'] = $sale['url'];
	return $clock;
}

function gigpress_performance_clock(array $raw, ?array $existing, array &$errors): array {
	foreach (array('show_date', 'show_end_date', 'replace_show_date', 'replace_show_end_date',
		'show_date_picker', 'show_end_date_picker', 'show_multi', 'gp_hh', 'gp_min', 'gp_sec', 'show_timezone', 'venue_timezone', 'show_venue_id') as $key) {
		if (array_key_exists($key, $_POST) && !is_scalar($_POST[$key])) $errors[$key] = __('Enter a single value for this field.', 'gigpress');
	}
	foreach (array('show_multi', 'replace_show_date', 'replace_show_end_date') as $field) {
		if (isset($raw[$field]) && !in_array($raw[$field], array('', '0', '1'), true)) $errors[$field] = __('Choose whether this option is checked.', 'gigpress');
	}
	$first = gigpress_show_received_date($raw);
	$multi = ($raw['show_multi'] ?? '') === '1';
	$last = $multi ? gigpress_show_received_date($raw, true) : $first;
	if (!gigpress_show_calendar_date($first)) $errors['show_date'] = __('Enter a valid date in YYYY-MM-DD format.', 'gigpress');
	if ($multi && !gigpress_show_calendar_date($last)) $errors['show_end_date'] = __('Enter a valid end date in YYYY-MM-DD format.', 'gigpress');
	if ($multi && !isset($errors['show_date']) && !isset($errors['show_end_date']) && $last < $first) {
		$errors['show_end_date'] = __('Enter an end date on or after the start date.', 'gigpress');
	}
	$hour = $raw['gp_hh'] ?? 'na';
	$minute = $raw['gp_min'] ?? 'na';
	if ($hour !== 'na' && !preg_match('/\A(?:[01]?[0-9]|2[0-3])\z/', $hour)) $errors['gp_hh'] = __('Select an hour from 00 to 23, or Not specified.', 'gigpress');
	if ($minute !== 'na' && !preg_match('/\A[0-5]?[0-9]\z/', $minute)) $errors['gp_min'] = __('Select a minute from 00 to 59.', 'gigpress');
	if (isset($raw['gp_sec']) && !preg_match('/\A[0-5]?[0-9]\z/', $raw['gp_sec'])) $errors['gp_sec'] = __('Enter seconds from 00 to 59.', 'gigpress');
	$choice = gigpress_show_timezone($raw, $existing, $errors);
	if ($errors) return array();
	$time = gigpress_show_received_time($raw);
	if ($hour !== 'na' && gigpress_time_is_unspecified($time)) {
		$errors['gp_sec'] = __('00:00:01 is reserved for an unspecified time. Choose another second or Not specified.', 'gigpress');
		return array();
	}
	$fields = array('show_date' => $first, 'show_expire' => $last, 'show_multi' => (int) $multi,
		'show_time' => $time, 'show_timezone' => $choice);
	$zone = gigpress_event_timezone((object) $fields);
	$untimed = gigpress_time_is_unspecified($time);
	$unchanged = $existing && $existing['show_timezone'] === $choice && $existing['show_time'] === $time
		&& $existing['show_date'] === $first && $existing['show_expire'] === $last;
	$scheduledPost = ($raw['show_related'] ?? '') === 'new' && ($raw['show_related_date'] ?? get_option('gigpress_settings')['related_date']) === 'show';
	foreach (array_unique(array($first, $last)) as $date) {
		$problem = gigpress_clock_problem($date, $time, $zone);
		if ($problem !== '') {
			// A notes-only edit must not reinterpret a historical clock or assign it a new instant.
			if ($unchanged && !$scheduledPost) return array('fields' => $fields, 'legacy' => true);
			$message = $problem === 'overlap'
				? __('This time occurs twice on %1$s in %2$s. Choose another time.', 'gigpress')
				: __('This time does not exist on %1$s in %2$s. Choose another time.', 'gigpress');
			$errors['gp_hh'] = sprintf($message, $date, $zone->getName());
			return array();
		}
	}
	$dates = gigpress_event_dates((object) $fields);
	if (!$unchanged && ($first < '1000-01-01' || ($untimed && $last === '9999-12-31')
		|| (!$untimed && (strlen($dates['ical_start']) !== 16 || strlen($dates['google_end']) !== 16)))) {
		$errors['show_date'] = __('Choose dates that keep the full calendar event within four-digit years.', 'gigpress');
		return array();
	}
	return array('fields' => $fields, 'dates' => $dates);
}

/** Show the same boundaries used by the feeds and bind a changed zone to its reviewed result. */
function gigpress_show_clock_preview(array $clock, array $raw, ?array $existing): array {
	$fields = $clock['fields'];
	$name = gigpress_event_timezone((object) $fields)->getName();
	$site = wp_timezone();
	$lines = array();
	if (!empty($clock['legacy'])) {
		$lines[] = sprintf(__('Existing clock in %s. Changing the date, time or timezone requires an unambiguous time.', 'gigpress'), $name);
	} elseif ($clock['dates']['untimed']) {
		$lines[] = sprintf(__('%s · Time not specified. Calendar dates stay as entered.', 'gigpress'), $name);
	} else {
		$dates = $clock['dates'];
		$times = array($dates['local_start']);
		if ($fields['show_date'] !== $fields['show_expire']) $times[] = $dates['local_end'];
		$utc = new DateTimeZone('UTC');
		foreach ($times as $local) {
			if ($lines) $lines[] = '';
			$lines[] = sprintf(__('%1$s (UTC%2$s)', 'gigpress'), $name, $local->format('P'));
			$lines[] = sprintf(__('Local %s', 'gigpress'), $local->format('Y-m-d H:i:s'));
			$lines[] = sprintf(__('Calendar %s UTC', 'gigpress'), $local->setTimezone($utc)->format('Y-m-d H:i:s'));
			$lines[] = sprintf(__('Site %s', 'gigpress'), $local->setTimezone($site)->format('Y-m-d H:i:s'));
		}
	}
	$saleLines = $clock['sale']['lines'] ?? array();
	if ($saleLines) $lines = array_merge($lines, $saleLines);
	$token = '';
	if ($saleLines || $fields['show_timezone'] !== '' || ($existing['show_timezone'] ?? '') !== '') {
		// Changing the venue, either clock, the site setting or the proposed dates requires a new preview.
		$intent = array(get_current_blog_id(), $existing,
			(string) ($raw['show_venue_id'] ?? ''), $fields, $site->getName(), $lines);
		$token = wp_create_nonce('gigpress-time-' . hash('sha256', serialize($intent)));
	}
	return array('text' => implode("\n", $lines), 'token' => $token, 'sale_text' => implode("\n", $saleLines));
}

/** Load only a verified edit target. Copy is an Add with a preselected saved zone. */
function gigpress_entry_existing(array $raw): ?array {
	global $wpdb;
	if (($raw['gpaction'] ?? '') !== 'update' || !preg_match('/\A[1-9][0-9]{0,17}\z/', $raw['show_id'] ?? '')) return null;
	return $wpdb->get_row($wpdb->prepare('SELECT * FROM '
		. GIGPRESS_SHOWS . ' WHERE show_id = %d', $raw['show_id']), ARRAY_A);
}

function gigpress_entry_preview(array $raw): array {
	$errors = array();
	$existing = gigpress_entry_existing($raw);
	$clock = gigpress_show_clock($raw, $existing, $errors);
	$choices = $clock['sale']['choices'] ?? array();
	if ($errors) return array('text' => reset($errors), 'token' => '', 'choices' => $choices,
		'sale_text' => array_intersect_key($errors, array_flip(array('gp_sale_start', 'gp_sale_end', 'gp_sale_zone', 'gp_sale_pre', 'gp_sale_until', 'gp_presale_url'))) ? reset($errors) : '');
	return gigpress_show_clock_preview($clock, $raw, $existing) + array('choices' => $choices);
}

/** Set both WordPress dates so its site-local parser cannot choose a different occurrence. */
function gigpress_related_post_dates(array $clock, bool $onShowDate): array {
	if (!$onShowDate) return array('post_date' => '');
	$fields = $clock['fields'];
	$start = $clock['dates']['local_start'] ?? null;
	if (!$start) return array('post_date' => $fields['show_date'] . ' ' . $fields['show_time']);
	return array('post_date' => $start->setTimezone(wp_timezone())->format('Y-m-d H:i:s'),
		'post_date_gmt' => $start->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'));
}

/** Both venue forms and the show editor use the same named-zone list and site fallback. */
function gigpress_timezone_select(string $field, string $value, array $errors): void {
	$show = $field === 'show_timezone';
	$options = $show ? array('venue' => __('Use venue default', 'gigpress')) : array();
	$options[''] = __('WordPress site time', 'gigpress');
	$options['UTC'] = 'UTC';
	$options += gigpress_timezone_choices();
	// Keep invalid input visible for correction without turning it into a valid choice.
	echo '<select class="gp-timezone" name="' . esc_attr($field) . '" id="' . esc_attr($field) . '"';
	gigpress_entry_error_attributes($field, $errors, $field . '-help');
	echo '>';
	gigpress_entry_options($options, $value);
	echo '</select>';
	$help = $show
		? __('Changing the timezone keeps the local date and time. Choose “Use venue default” to copy the venue’s timezone when you save.', 'gigpress')
		: __('New shows can use this timezone. Changing it leaves existing shows unchanged.', 'gigpress');
	$help .= ' ' . sprintf(__('The site timezone is %s.', 'gigpress'), wp_timezone_string());
	echo '<p class="description" id="' . esc_attr($field) . '-help">' . esc_html($help) . '</p>';
}
