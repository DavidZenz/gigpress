<?php
/** Native forms keep all schedule actions usable without a script or a dialog. */
function gigpress_schedule_url(string $page = 'dates'): string {
	return add_query_arg('gp_schedule', $page, admin_url('admin.php?page=gigpress/gigpress.php'));
}

function gigpress_schedule_form(array $record = array()): void {
	echo '<form method="post" novalidate action="' . esc_url(gigpress_schedule_url()) . '">';
	echo '<input type="hidden" name="gp_record" value="' . esc_attr($record['token'] ?? '') . '" />';
}

function gigpress_schedule_button(string $command, string $label, array $record, bool $primary = false, string $description = ''): void {
	$nonce = wp_create_nonce(gigpress_schedule_action($command, $record['token'] ?? ''));
	echo '<button class="button' . ($primary ? ' button-primary' : '') . '" type="submit" name="gp_dates[' . esc_attr($command)
		. ']" value="' . esc_attr($nonce) . '"' . ($description ? ' aria-describedby="' . esc_attr($description) . '"' : '')
		. '>' . esc_html($label) . '</button>';
}

function gigpress_schedule_close(): void {
	echo '<input type="hidden" name="gp_complete" value="1" /></form>';
}

function gigpress_schedule_venues(): array {
	$venues = array('' => __('Select a venue', 'gigpress'));
	foreach (fetch_gigpress_venues(public_only: false) ?: array() as $venue) {
		$venues[$venue->venue_id] = sprintf('%s, %s (#%d)', $venue->venue_name, $venue->venue_city, $venue->venue_id);
	}
	return $venues;
}

function gigpress_schedule_field(array $form, string $key, string $label, string|array $control = 'text', string $help = ''): void {
	$value = $form['input'][$key];
	$errors = $form['errors'] ?? array();
	$id = 'gp-dates-' . $key;
	echo '<div class="gp-dates-field"><label for="' . esc_attr($id) . '">' . esc_html($label) . '</label>';
	$attr = ' id="' . esc_attr($id) . '" name="gp_input[' . esc_attr($key) . ']"';
	if (isset($errors[$key])) $attr .= ' aria-invalid="true"';
	$described = trim(($help ? $id . '-help ' : '') . (isset($errors[$key]) ? $id . '-error' : ''));
	if ($described) $attr .= ' aria-describedby="' . esc_attr($described) . '"';
	if (is_array($control)) {
		echo '<select' . $attr . '>';
		if ($value !== '' && !array_key_exists($value, $control)) $control[$value] = sprintf(__('Unavailable (%s)', 'gigpress'), $value);
		gigpress_entry_options($control, $value);
		echo '</select>';
	} elseif ($control === 'textarea') {
		echo '<textarea rows="4"' . $attr . '>' . esc_textarea($value) . '</textarea>';
	} else {
		// Native date and time controls clear malformed values. Retain the received text for correction.
		if (isset($errors[$key])) $control = 'text';
		$range = $control === 'number' ? ' min="1" step="1"' : ($control === 'time' ? ' step="1"' : '');
		echo '<input type="' . esc_attr($control) . '"' . $attr . $range . ' value="' . esc_attr($value) . '" />';
	}
	if ($help) echo '<p class="description" id="' . esc_attr($id) . '-help">' . esc_html($help) . '</p>';
	if (isset($errors[$key])) echo '<p class="gigpress-field-error" id="' . esc_attr($id) . '-error">' . esc_html($errors[$key]) . '</p>';
	echo '</div>';
}

function gigpress_schedule_dates_form(array $form): void {
	global $wp_locale;
	$input = $form['input'];
	$errors = $form['errors'] ?? array();
	$weekly = $input['mode'] === 'weekly';
	echo '<fieldset class="gp-dates-pattern"><legend id="gp-dates-mode">' . esc_html__('Choose dates', 'gigpress') . '</legend>';
	foreach (array('individual' => __('Individual dates', 'gigpress'), 'weekly' => __('Weekly schedule', 'gigpress')) as $value => $label) {
		echo '<input type="radio" name="gp_input[mode]" id="gp-dates-' . esc_attr($value) . '" value="' . esc_attr($value) . '"'
			. checked($weekly, $value === 'weekly', false) . ' /><label for="gp-dates-' . esc_attr($value) . '">' . esc_html($label) . '</label>';
	}
	echo '<div class="gp-dates-individual">';
	gigpress_schedule_field($form, 'dates', __('Performance dates', 'gigpress'), 'textarea',
		__('Enter one date per line using YYYY-MM-DD. Repeat a date to add a second performance, then change its time or venue in review.', 'gigpress'));
	echo '</div><div class="gp-dates-weekly"><div class="gp-dates-pair">';
	gigpress_schedule_field($form, 'from', __('From', 'gigpress'), 'date');
	gigpress_schedule_field($form, 'through', __('Through (inclusive)', 'gigpress'), 'date');
	echo '</div><fieldset id="gp-dates-weekdays"' . (isset($errors['weekdays']) ? ' aria-invalid="true" aria-describedby="gp-weekdays-error"' : '') . '>';
	echo '<legend>' . esc_html__('Weekdays', 'gigpress') . '</legend>';
	for ($i = 0; $i < 7; $i++) {
		$day = ($i + (int) get_option('start_of_week')) % 7;
		$value = (string) ($day ?: 7);
		echo '<label><input type="checkbox" name="gp_input[weekdays][]" value="' . esc_attr($value) . '"'
			. checked(in_array($value, $input['weekdays'], true), true, false) . ' /> ' . esc_html($wp_locale->get_weekday($day)) . '</label> ';
	}
	if (isset($errors['weekdays'])) echo '<p class="gigpress-field-error" id="gp-weekdays-error">' . esc_html($errors['weekdays']) . '</p>';
	echo '</fieldset>';
	gigpress_schedule_field($form, 'exclude', __('Exclude dates (optional)', 'gigpress'), 'textarea', __('One scheduled date per line, using YYYY-MM-DD.', 'gigpress'));
	echo '</div></fieldset>';
}

function gigpress_schedule_entry(array $form): void {
	global $wpdb;
	$form += array('input' => gigpress_schedule_defaults(), 'record' => array());
	$record = $form['record'];
	$form['input'] += array('timezone' => '');
	$artists = array('' => __('Select an artist', 'gigpress'));
	foreach (fetch_gigpress_artists(public_only: false) ?: array() as $artist) $artists[$artist->artist_id] = sprintf('%s (#%d)', $artist->artist_name, $artist->artist_id);
	$tours = array('0' => __('No tour', 'gigpress'));
	foreach (fetch_gigpress_tours(public_only: false) ?: array() as $tour) $tours[$tour->tour_id] = sprintf('%s (#%d)', $tour->tour_name, $tour->tour_id);
	$posts = array('0' => __('None', 'gigpress'));
	$choices = gigpress_permanent_rows("SELECT ID, post_title FROM {$wpdb->posts} WHERE post_type = 'post'
		AND post_status IN ('publish','future','pending','draft','private') ORDER BY post_date DESC LIMIT 500");
	foreach ($choices as $post) {
		if (current_user_can('edit_post', (int) $post['ID'])) $posts[$post['ID']] = sprintf('%s (#%d)', $post['post_title'], $post['ID']);
	}
	echo '<p>' . esc_html(sprintf(__('Review up to %d independent shows. Choose existing artists and venues. No shows or posts are created during review.', 'gigpress'), GIGPRESS_SCHEDULE_LIMIT)) . '</p>';
	gigpress_schedule_form($record);
	echo '<div class="gp-dates-panel">';
	gigpress_schedule_dates_form($form);
	echo '<div class="gp-dates-pair">';
	gigpress_schedule_field($form, 'clock', __('Time (optional)', 'gigpress'), 'time',
		__('Enter the advertised local time. Leave blank for an unspecified time.', 'gigpress'));
	gigpress_schedule_field($form, 'timezone', __('Show timezone', 'gigpress'), gigpress_tour_zone_choices(),
		__('Copy each venue’s default once or choose a shared timezone. You can change one performance in review.', 'gigpress'));
	gigpress_schedule_field($form, 'length', __('Length in days', 'gigpress'), 'number', __('Count the first and last day. Use 1 for a single day.', 'gigpress'));
	echo '</div></div><div class="gp-dates-panel"><h2>' . esc_html__('Shared details', 'gigpress') . '</h2><div class="gp-dates-pair">';
	gigpress_schedule_field($form, 'show_artist_id', __('Artist', 'gigpress'), $artists);
	gigpress_schedule_field($form, 'show_venue_id', __('Venue', 'gigpress'), gigpress_schedule_venues());
	gigpress_schedule_field($form, 'show_tour_id', __('Tour', 'gigpress'), $tours);
	gigpress_schedule_field($form, 'show_status', __('Status', 'gigpress'), gigpress_list_statuses());
	gigpress_schedule_field($form, 'show_related', __('Related post', 'gigpress'), $posts);
	$ages = array('Not sure' => __('Not sure', 'gigpress'));
	foreach (explode('|', get_option('gigpress_settings')['age_restrictions']) as $age) $ages[trim($age)] = trim($age);
	gigpress_schedule_field($form, 'show_ages', __('Admittance', 'gigpress'), $ages);
	echo '</div>';
	$details = array('show_price' => __('Price (include currency symbol)', 'gigpress'), 'show_tix_url' => __('Ticket URL', 'gigpress'),
		'show_tix_phone' => __('Ticket phone', 'gigpress'), 'show_external_url' => __('External URL', 'gigpress'));
	$open = array_filter(array_intersect_key($form['input'], $details + array('show_notes' => '')), 'strlen');
	echo '<details' . ($open ? ' open' : '') . '><summary>' . esc_html__('Tickets and other details', 'gigpress') . '</summary><div class="gp-dates-pair">';
	foreach ($details as $key => $label) gigpress_schedule_field($form, $key, $label);
	echo '</div>';
	gigpress_schedule_field($form, 'show_notes', __('Notes', 'gigpress'), 'textarea');
	echo '</details></div><div class="gp-bulk-actions">';
	gigpress_schedule_button('review', __('Review dates', 'gigpress'), $record, true);
	if ($record) gigpress_schedule_button('cancel', __('Cancel', 'gigpress'), $record);
	echo '</div>';
	gigpress_schedule_close();
}

function gigpress_schedule_edit_link(int $id): void {
	$url = add_query_arg(array('page' => 'gigpress/gigpress.php', 'gpaction' => 'edit', 'show_id' => $id), admin_url('admin.php'));
	echo '<a href="' . esc_url($url) . '">' . esc_html(sprintf(__('Edit show #%d', 'gigpress'), $id)) . '</a>';
}

function gigpress_schedule_change_form(array $result): void {
	$record = $result['record'];
	$index = $result['index'];
	$row = $record['rows'][$index];
	gigpress_schedule_form($record);
	echo '<div class="gp-dates-panel"><h2>' . esc_html(sprintf(__('Performance on %s', 'gigpress'), $row['date'])) . '</h2>';
	echo '<p class="gp-tour-clock">' . esc_html($row['label'] . ' · ' . ($row['description'] ?? $record['timezone'])) . '</p>';
	if ($row['problem'] !== '') echo '<p><strong>' . esc_html($row['problem']) . '</strong></p>';
	echo '<div class="gp-dates-pair">';
	gigpress_schedule_field($result, 'venue', __('Venue for this show', 'gigpress'), gigpress_schedule_venues());
	gigpress_schedule_field($result, 'timezone', __('Timezone for this show', 'gigpress'), gigpress_tour_zone_choices());
	gigpress_schedule_field($result, 'clock', __('Time for this show', 'gigpress'), 'time', __('Leave blank for an unspecified time.', 'gigpress'));
	echo '</div><div class="gp-bulk-actions">';
	gigpress_schedule_button('update_' . $index, __('Update review', 'gigpress'), $record, true);
	if (isset($record['overrides'][$row['key']])) gigpress_schedule_button('reset_' . $index, __('Use shared details', 'gigpress'), $record);
	gigpress_schedule_button('back', __('Back to review', 'gigpress'), $record);
	echo '</div></div>';
	gigpress_schedule_close();
}

function gigpress_schedule_rows(array $record): void {
	$editable = $record['stage'] === 'review' && !isset($record['parent']);
	echo '<ol class="gp-dates-rows">';
	foreach ($record['rows'] as $index => $row) {
		$range = $row['date'] === $row['end'] ? $row['date'] : $row['date'] . ' – ' . $row['end'];
		$time = gigpress_time_is_unspecified($row['time']) ? __('Time not specified', 'gigpress') : $row['time'];
		if (!empty($row['description'])) $time = $row['description'] . ($row['state'] === 'invalid' ? ' · ' . $time : '');
		$description = 'gp-dates-performance-' . $index;
		echo '<li data-state="' . esc_attr($row['state']) . '"><span class="gp-tour-clock" id="' . esc_attr($description) . '"><strong>' . esc_html($range) . '</strong><br />' . esc_html($time) . '<br />' . esc_html($row['label']);
		if ($editable && isset($record['overrides'][$row['key']])) echo '<br /><em>' . esc_html__('Individual details', 'gigpress') . '</em>';
		echo '</span><span>' . esc_html($row['problem'] ?: __('Ready', 'gigpress'));
		if (isset($row['match']) || isset($row['show_id'])) {
			echo '<br />';
			gigpress_schedule_edit_link($row['match'] ?? $row['show_id']);
		}
		echo '</span>';
		if ($editable) gigpress_schedule_button('change_' . $index, sprintf(__('Change #%d', 'gigpress'), $index + 1), $record, false, $description);
		echo '</li>';
	}
	echo '</ol>';
}

function gigpress_schedule_comparison(array $record): void {
	$counts = array_count_values(array_column($record['rows'], 'state'));
	$ready = $counts['ready'] ?? 0;
	$invalid = $counts['invalid'] ?? 0;
	$total = count($record['rows']);
	echo '<p class="gp-dates-counts">' . esc_html(sprintf(__('Total %1$d · Ready %2$d · Skipped %3$d · Needs correction %4$d', 'gigpress'),
		$total, $ready, $total - $ready - $invalid, $invalid)) . '</p>';
	echo '<p>' . esc_html(sprintf(__('WordPress site time is %1$s. Review each local time below. Confirm by %2$s. No shows have been saved.', 'gigpress'),
		$record['timezone'], wp_date('H:i:s', $record['expires']))) . '</p>';
	if (isset($record['parent'])) echo '<p>' . esc_html__('This review contains only the failed dates from the earlier result.', 'gigpress') . '</p>';
	if ($invalid) echo '<p class="gigpress-field-error">' . esc_html__('Correct the highlighted times before saving.', 'gigpress') . '</p>';
	if (!$ready && !$invalid) echo '<p>' . esc_html__('There are no new dates to save.', 'gigpress') . '</p>';
	$s = $record['shared'];
	$names = $record['names'];
	echo '<div class="gp-dates-panel"><h2>' . esc_html(sprintf('%s (#%d)', $names['artist'], $s['show_artist_id'])) . '</h2>';
	$details = array(
		__('Status', 'gigpress') => gigpress_list_statuses()[$s['show_status']],
		__('Tour', 'gigpress') => $s['show_tour_id'] ? sprintf('%s (#%d)', $names['tour'], $s['show_tour_id']) : '',
		__('Related post', 'gigpress') => $s['show_related'] ? sprintf('%s (#%d)', $names['post'], $s['show_related']) : '',
		__('Admittance', 'gigpress') => $s['show_ages'], __('Price', 'gigpress') => $s['show_price'],
		__('Ticket URL', 'gigpress') => $s['show_tix_url'], __('Ticket phone', 'gigpress') => $s['show_tix_phone'],
		__('External URL', 'gigpress') => $s['show_external_url'], __('Notes', 'gigpress') => $s['show_notes'],
	);
	echo '<dl class="gp-dates-details">';
	foreach ($details as $label => $value) {
		if ($value !== '') echo '<dt>' . esc_html($label) . '</dt><dd>' . esc_html($value) . '</dd>';
	}
	echo '</dl>';
	if ($total > 5) echo '<p><a href="#gp-dates-actions">' . esc_html__('Jump to review actions', 'gigpress') . '</a></p>';
	gigpress_schedule_form($record);
	gigpress_schedule_rows($record);
	echo '<div id="gp-dates-actions" tabindex="-1" class="gp-bulk-actions">';
	if ($ready && !$invalid) {
		echo '<p>' . esc_html__('These shows become public immediately when you confirm.', 'gigpress') . '</p>';
		gigpress_schedule_button('confirm', sprintf(_n('Create %d show', 'Create %d shows', $ready, 'gigpress'), $ready), $record, true);
	}
	if (!isset($record['parent'])) gigpress_schedule_button('correct', __('Edit schedule', 'gigpress'), $record);
	gigpress_schedule_button('cancel', __('Cancel', 'gigpress'), $record);
	echo '</div>';
	gigpress_schedule_close();
	echo '</div>';
}

function gigpress_schedule_totals(array $record): string {
	$counts = array_count_values(array_column($record['rows'], 'state'));
	$saved = $counts['saved'] ?? 0;
	$failed = $counts['failed'] ?? 0;
	return sprintf(__('Saved %1$d · Skipped %2$d · Failed %3$d', 'gigpress'), $saved, count($record['rows']) - $saved - $failed, $failed);
}

function gigpress_schedule_result(array $record): void {
	echo '<p class="gp-dates-counts">' . esc_html(gigpress_schedule_totals($record)) . '</p>';
	echo '<p>' . esc_html(sprintf(__('Each saved performance is independent. Only you can open this result. It expires on %s.', 'gigpress'),
		wp_date('Y-m-d H:i:s', $record['expires']))) . '</p>';
	echo '<div class="gp-dates-panel"><h2>' . esc_html($record['names']['artist']) . '</h2>';
	gigpress_schedule_rows($record);
	echo '</div>';
	if (gigpress_schedule_failures($record)) {
		echo '<p>' . esc_html__('Review only the failed dates before trying again. Saved and skipped shows will stay unchanged.', 'gigpress') . '</p>';
		gigpress_schedule_form($record);
		echo '<div class="gp-bulk-actions">';
		gigpress_schedule_button('retry', __('Review failed dates', 'gigpress'), $record, true);
		echo '</div>';
		gigpress_schedule_close();
	} elseif (isset($record['retried'])) {
		echo '<p>' . esc_html__('These failures were retried. See the newer result in Schedule history.', 'gigpress') . '</p>';
	}
}

function gigpress_schedule_history_screen(): void {
	echo '<p>' . esc_html__('Your results for this site stay available for 24 hours. Open a result to edit a saved show or review failed dates.', 'gigpress') . '</p>';
	$history = gigpress_schedule_history();
	if (!$history) echo '<p>' . esc_html__('You have no recent schedules.', 'gigpress') . '</p>';
	foreach ($history as $item) {
		echo '<div class="gp-dates-panel"><h2>' . esc_html($item['artist'] . ' · ' . $item['date']) . '</h2>';
		echo '<p>' . esc_html($item['counts']) . '</p>';
		echo '<p>' . esc_html(sprintf(__('Created %1$s · Expires %2$s', 'gigpress'), wp_date('Y-m-d H:i:s', $item['created']),
			wp_date('Y-m-d H:i:s', $item['expires']))) . '</p>';
		gigpress_schedule_form($item);
		gigpress_schedule_button('view', __('View results', 'gigpress'), $item);
		gigpress_schedule_close();
		echo '</div>';
	}
}

function gigpress_schedule_screen(): array|WP_Error {
	global $wpdb;
	if (!gigpress_can_publish_shows()) {
		echo '<p>' . esc_html__('Creating multiple dates publishes them immediately. You need GigPress access and permission to publish posts.', 'gigpress') . '</p>';
		return gigpress_schedule_invalid();
	}
	$previous = $wpdb->suppress_errors(true);
	$buffer = ob_get_level();
	ob_start();
	try {
		$result = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' ? gigpress_schedule_submit(wp_unslash($_POST))
			: array('kind' => ($_GET['gp_schedule'] ?? '') === 'history' ? 'history' : 'entry');
		$kind = is_wp_error($result) ? 'error' : $result['kind'];
		$headings = array('history' => __('Schedule history', 'gigpress'), 'report' => __('Schedule results', 'gigpress'), 'entry' => __('Multiple dates', 'gigpress'), 'review' => __('Review dates', 'gigpress'), 'change' => __('Change performance', 'gigpress'), 'error' => __('Multiple dates', 'gigpress'));
		echo '<div class="wrap gigpress gigpress-entry gp-dates"><h1>' . esc_html($headings[$kind]) . '</h1>';
		echo '<p class="gp-schedule-links"><a href="' . esc_url(admin_url('admin.php?page=gigpress/gigpress.php')) . '">' . esc_html__('Add a show', 'gigpress')
			. '</a><a href="' . esc_url(admin_url('admin.php?page=gigpress-shows')) . '">' . esc_html__('Shows', 'gigpress') . '</a>';
		if ($kind !== 'entry') echo '<a href="' . esc_url(gigpress_schedule_url()) . '">' . esc_html__('Multiple dates', 'gigpress') . '</a>';
		if ($kind !== 'history') echo '<a href="' . esc_url(gigpress_schedule_url('history')) . '">' . esc_html__('Schedule history', 'gigpress') . '</a>';
		echo '</p>';
		if (is_wp_error($result)) {
			echo '<div class="notice notice-error inline" role="alert"><p>' . esc_html($result->get_error_message()) . '</p></div>';
		} else {
			if (!empty($result['cancelled'])) echo '<div class="notice notice-info inline"><p>' . esc_html__('Schedule cancelled. No shows were saved.', 'gigpress') . '</p></div>';
			if (!empty($result['errors'])) {
				echo '<div class="notice notice-error inline" role="alert"><p>' . esc_html__('Check these fields and try again.', 'gigpress') . '</p><ul>';
				foreach ($result['errors'] as $key => $message) echo '<li><a href="#gp-dates-' . esc_attr($key) . '">' . esc_html($message) . '</a></li>';
				echo '</ul></div>';
			}
			if ($kind === 'history') gigpress_schedule_history_screen();
			if ($kind === 'entry') gigpress_schedule_entry($result);
			if ($kind === 'change') gigpress_schedule_change_form($result);
			if ($kind === 'review') gigpress_schedule_comparison($result['record']);
			if ($kind === 'report') gigpress_schedule_result($result['record']);
		}
		echo '</div>';
		ob_end_flush();
		return $result;
	} catch (Throwable $error) {
		while (ob_get_level() > $buffer) ob_end_clean();
		$message = __('The schedule could not be verified. Check Schedule history before trying again.', 'gigpress');
		echo '<div class="notice notice-error inline" role="alert"><p>' . esc_html($message) . '</p></div>';
		echo '<a href="' . esc_url(gigpress_schedule_url('history')) . '">' . esc_html__('Schedule history', 'gigpress') . '</a>';
		return new WP_Error('storage', $message);
	} finally { $wpdb->suppress_errors($previous); }
}
