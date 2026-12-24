<?php
/** Calendar previews and editor preferences for the Feeds section. */
require_once __DIR__ . '/calendar-presets.php';

/** Count the same eligible rows as the two feeds without rendering or priming events. */
function gigpress_calendar_counts(array $filters, bool $all_dates): array {
	global $wpdb;
	$params = array(GIGPRESS_NOW, GIGPRESS_NOW);
	$sql = "SELECT COUNT(CASE WHEN s.show_expire < %s THEN 1 END) AS past,
		COUNT(CASE WHEN s.show_expire >= %s THEN 1 END) AS upcoming
		FROM " . GIGPRESS_SHOWS . " AS s
		INNER JOIN " . GIGPRESS_ARTISTS . " AS a ON a.artist_id = s.show_artist_id
		INNER JOIN " . GIGPRESS_VENUES . " AS v ON v.venue_id = s.show_venue_id
		WHERE s.show_status != 'deleted'";
	$sql .= gigpress_ical_filter_sql('s', $filters, $params);
	$rows = gigpress_feed_rows($wpdb->prepare($sql, $params));
	if (!isset($rows[0]->past, $rows[0]->upcoming)) throw new RuntimeException('Calendar counts unavailable.');
	$limit = $all_dates ? gigpress_ical_past_limit() : gigpress_ical_upcoming_limit();
	$past = $all_dates ? (int) $rows[0]->past : 0;
	$upcoming = (int) $rows[0]->upcoming;
	if (!$all_dates) $upcoming = min($upcoming, $limit);
	elseif ($limit) $past = min($past, $limit);
	return array('total' => $past + $upcoming, 'past' => $past, 'upcoming' => $upcoming, 'limit' => $limit);
}

/** Checkbox arrays are private to the admin form. Reject nested or partial input. */
function gigpress_calendar_selection($input): array|WP_Error {
	$error = new WP_Error('invalid_filters', sprintf(__('Choose up to %d valid IDs per group.', 'gigpress'), GIGPRESS_ICAL_FILTER_LIMIT));
	if (!is_array($input)) return $error;
	unset($input['scope']);
	foreach ($input as $key => $value) {
		if (!in_array($key, array('artist', 'tour', 'venue'), true)) return $error;
		if ($value === '') {
			// Legacy settings bookmarks use empty scalar options for unrestricted groups.
			unset($input[$key]);
		} elseif (is_array($value)) {
			if (!$value || !array_is_list($value) || count($value) > GIGPRESS_ICAL_FILTER_LIMIT) return $error;
			foreach ($value as $member) {
				if ((!is_string($member) && !is_int($member)) || !gigpress_public_id($member)) return $error;
			}
			$input[$key] = implode(',', $value);
		}
	}
	return $input ? (gigpress_ical_filters($input) ?? $error) : array();
}

/** Sample the actual first page without priming event state or rendering the feed. */
function gigpress_calendar_sample(array $filters, bool $all_dates, array $counts): array {
	$size = min(3, $counts['total']);
	if (!$size) return array();
	$shows = $all_dates
		? gigpress_feed_rows(gigpress_ical_all_page_sql($counts['limit'], null, $filters, $size))
		: gigpress_ical_upcoming_rows(gigpress_ical_filter_values($filters), $size);
	$sample = array();
	foreach ($shows as $show) {
		$date = mysql2date(get_option('date_format'), $show->show_date);
		if ($show->show_time !== '00:00:01') $date .= ' ' . mysql2date(get_option('time_format'), $show->show_date . ' ' . $show->show_time);
		$line = implode(' · ', array($date, $show->artist_name, $show->venue_name, '#' . $show->show_id));
		$sample[] = $show->show_status === 'cancelled' ? sprintf(__('Cancelled — %s', 'gigpress'), $line) : $line;
	}
	return $sample;
}

/** Resolve one selection for both initial page rendering and live updates. */
function gigpress_calendar_preview_data($input): array|WP_Error {
	if (!is_array($input) || !in_array($input['scope'] ?? null, array('all', 'upcoming'), true)) {
		return new WP_Error('invalid_scope', __('Choose All dates or Upcoming shows.', 'gigpress'));
	}
	$all_dates = $input['scope'] === 'all';
	$filters = gigpress_calendar_selection($input);
	if (is_wp_error($filters)) return $filters;
	if (!$all_dates && $filters && max(array_map('count', $filters)) > 1) {
		return new WP_Error('single_only', __('Choose one artist, tour or venue per group for Upcoming shows, or switch to All dates.', 'gigpress'));
	}
	try {
		$label = $filters ? gigpress_ical_filter_label($filters) : '';
		if ($label === null) {
			return new WP_Error('unavailable', __('A selected artist, tour or venue is no longer available. Reset the filters and try again.', 'gigpress'));
		}
		$counts = gigpress_calendar_counts($filters, $all_dates);
		$sample = gigpress_calendar_sample($filters, $all_dates, $counts);
	} catch (Throwable $error) {
		return new WP_Error('preview_failed', __('The calendar preview is unavailable. Try again.', 'gigpress'));
	}

	$shortcode = '';
	if ($all_dates) {
		$url = $filters ? gigpress_ical_filtered_url($filters) : gigpress_ical_all_url();
		$title = gigpress_ical_all_title($label);
		$shortcode = '[gigpress_ical_all';
		foreach (gigpress_ical_filter_values($filters) as $key => $value) $shortcode .= sprintf(' %s="%s"', $key, $value);
		$shortcode .= ']';
	} else {
		$url = add_query_arg(array('feed' => 'gigpress-ical') + gigpress_ical_filter_values($filters), home_url('/'));
		$title = ($label !== '' ? $label : get_bloginfo('name')) . ' — ' . __('Upcoming shows', 'gigpress');
	}

	$total = $counts['total'];
	$summary = sprintf(_n('%s event', '%s events', $total, 'gigpress'), number_format_i18n($total));
	if ($all_dates) {
		/* translators: 1: past event count, 2: ongoing and upcoming event count. */
		$summary .= ' · ' . sprintf(__('%1$s past · %2$s ongoing or upcoming', 'gigpress'),
			number_format_i18n($counts['past']), number_format_i18n($counts['upcoming']));
		$note = $counts['limit']
			? sprintf(__('Past show limit: %s', 'gigpress'), number_format_i18n($counts['limit']))
			: __('All matching past shows included', 'gigpress');
	} else {
		$note = sprintf(__('Upcoming show limit: %s', 'gigpress'), number_format_i18n($counts['limit']));
	}
	$selection = array('scope' => $input['scope']) + gigpress_ical_filter_values($filters);
	return $counts + compact('title', 'summary', 'note', 'url', 'shortcode', 'sample', 'selection');
}

function gigpress_calendar_preview(): void {
	if (!current_user_can('manage_options')) wp_send_json_error(null, 403);
	check_ajax_referer('gigpress-calendar-preview', '_ajax_nonce');
	$preview = gigpress_calendar_preview_data(wp_unslash($_POST['gp_calendar'] ?? array()));
	if (is_wp_error($preview)) {
		wp_send_json_error(array('message' => $preview->get_error_message()), $preview->get_error_code() === 'preview_failed' ? 503 : 400);
	}
	wp_send_json_success($preview);
}

/** Keep the builder out of the surrounding options.php submission. */
function gigpress_calendar_builder(): void {
	$preset = array();
	$input = wp_unslash($_GET['gp_calendar'] ?? array('scope' => 'all'));
	if (isset($_POST['gp_preset_action'])) {
		$post = wp_unslash($_POST);
		$preset = gigpress_calendar_preset_action($post);
		$input = $preset['selection'] ?? $post['gp_preview'] ?? array();
	}
	$id = $preset['id'] ?? $_POST['gp_preset_id'] ?? '';
	$preset_id = is_string($id) ? $id : '';
	$filters = gigpress_calendar_selection($input);
	$result = gigpress_calendar_preview_data($input);
	$error = is_wp_error($result) ? $result->get_error_message() : '';
	$preview = $error ? array() : $result;
	$scope = ($input['scope'] ?? '') === 'upcoming' ? 'upcoming' : 'all';
	$reset = add_query_arg(array('page' => 'gigpress-settings', 'gp_calendar' => array('scope' => $scope)), admin_url('admin.php'));
	$selectors = array(
		'artist' => array(__('Artist', 'gigpress'), __('All artists', 'gigpress'), __('Search artists', 'gigpress'), fetch_gigpress_artists()),
		'tour' => array(__('Tour', 'gigpress'), __('All tours', 'gigpress'), __('Search tours', 'gigpress'), fetch_gigpress_tours()),
		'venue' => array(__('Venue', 'gigpress'), __('All venues', 'gigpress'), __('Search venues', 'gigpress'), fetch_gigpress_venues()),
	);
	?>
	<div id="gp-calendar-builder" role="group" aria-labelledby="gp-calendar-heading" tabindex="-1">
		<?php if (isset($preset['message']) || isset($preset['error'])) { ?>
			<p class="notice inline <?php echo isset($preset['error']) ? 'notice-error' : 'notice-success'; ?>" role="status"><?php echo esc_html($preset['message'] ?? $preset['error']); ?></p>
		<?php } ?>
		<fieldset class="gp-calendar-scope">
			<legend class="screen-reader-text"><?php esc_html_e('Calendar scope', 'gigpress'); ?></legend>
			<?php foreach (array('all' => __('All dates', 'gigpress'), 'upcoming' => __('Upcoming shows', 'gigpress')) as $value => $label) { ?>
				<label><input type="radio" form="gp-calendar-form" name="gp_calendar[scope]" value="<?php echo esc_attr($value); ?>" <?php checked($scope, $value); ?> /> <?php echo esc_html($label); ?></label>
			<?php } ?>
		</fieldset>
		<p class="description"><?php esc_html_e('Preview uses saved feed settings. Choosing filters here does not change them.', 'gigpress'); ?></p>

		<p class="description"><?php printf(esc_html__('Match any checked item within each group and every group you use. Choose up to %d per group for All dates or one per group for Upcoming shows.', 'gigpress'), GIGPRESS_ICAL_FILTER_LIMIT); ?></p>
		<div class="gp-calendar-filters">
			<?php foreach ($selectors as $key => [$label, $all, $search, $items]) {
				$id = 'gp-calendar-' . $key;
				$selected = is_wp_error($filters) ? array() : ($filters[$key] ?? array());
				if (is_wp_error($filters) && is_array($input[$key] ?? null)) {
					// Keep excess choices checked so native users can correct the list.
					$selected = array_filter(array_map('gigpress_public_id', $input[$key]));
				}
				$names = array();
				foreach ($items ?: array() as $item) {
					$name = $item->{$key . '_name'};
					if ($key === 'venue' && $item->venue_city !== '') $name .= ' — ' . $item->venue_city;
					$names[(int) $item->{$key . '_id'}] = $name;
				}
				// Keep stale IDs visible until the administrator explicitly removes them.
				foreach (array_diff($selected, array_keys($names)) as $missing) {
					$names[$missing] = sprintf(__('Unavailable (#%d)', 'gigpress'), $missing);
				}
				?>
				<fieldset class="gp-calendar-group">
					<legend><?php echo esc_html($label); ?></legend>
					<input type="search" form="gp-calendar-form" hidden aria-label="<?php echo esc_attr($search); ?>" placeholder="<?php echo esc_attr($search); ?>"
						aria-controls="<?php echo esc_attr($id); ?>" autocomplete="off" />
					<div id="<?php echo esc_attr($id); ?>" class="gp-calendar-options">
						<?php foreach ($names as $item_id => $name) { ?>
							<label><input type="checkbox" form="gp-calendar-form" name="gp_calendar[<?php echo esc_attr($key); ?>][]" value="<?php echo (int) $item_id; ?>"
								<?php checked(in_array($item_id, $selected, true)); ?> /><span><?php echo esc_html($name); ?></span></label>
						<?php } ?>
						<span class="description gp-calendar-empty" role="status" <?php if ($names) echo 'hidden'; ?>><?php esc_html_e('No matches', 'gigpress'); ?></span>
					</div>
					<p class="description gp-calendar-selected" data-all="<?php echo esc_attr($all); ?>"><?php echo esc_html($selected ? implode(', ', array_intersect_key($names, array_flip($selected))) : $all); ?></p>
				</fieldset>
			<?php } ?>
		</div>
		<div class="gp-calendar-actions">
			<button form="gp-calendar-form" type="submit" class="button" id="gp-calendar-update"><?php esc_html_e('Update preview', 'gigpress'); ?></button>
			<a href="<?php echo esc_url($reset . '#gp-calendar-builder'); ?>" id="gp-calendar-reset"><?php esc_html_e('Reset filters', 'gigpress'); ?></a>
		</div>

		<div class="gp-calendar-preview" role="status" aria-live="polite" aria-atomic="true">
			<strong id="gp-calendar-title"><?php echo esc_html($preview['title'] ?? ''); ?></strong>
			<span id="gp-calendar-summary"><?php echo esc_html($preview['summary'] ?? $error); ?></span>
			<div id="gp-calendar-sample" <?php if (empty($preview['sample'])) echo 'hidden'; ?>>
				<strong><?php esc_html_e('First matching shows', 'gigpress'); ?></strong>
				<ul><?php foreach ($preview['sample'] ?? array() as $line) { ?><li><?php echo esc_html($line); ?></li><?php } ?></ul>
			</div>
			<span id="gp-calendar-note" class="description"><?php echo esc_html($preview['note'] ?? ''); ?></span>
		</div>
		<div id="gp-calendar-outputs" <?php if ($error) echo 'hidden'; ?>>
			<?php
			gigpress_calendar_copy_field('gigpress-ical-all', __('Public calendar URL', 'gigpress'), __('Copy URL', 'gigpress'),
				__('Anyone with this URL can subscribe, even when subscription links are hidden.', 'gigpress'), $preview['url'] ?? '');
			gigpress_calendar_copy_field('gp-calendar-shortcode', __('WordPress shortcode', 'gigpress'), __('Copy shortcode', 'gigpress'),
				__('Paste this into a post or page to display a subscription link.', 'gigpress'), $preview['shortcode'] ?? '');
			?>
		</div>
		<noscript><p class="description"><?php esc_html_e('Choose Update preview after changing the filters, then save the displayed selection.', 'gigpress'); ?></p></noscript>
		<?php gigpress_calendar_preset_controls($preview, $preset_id); ?>
	</div>
	<?php
}

function gigpress_calendar_copy_field(string $id, string $label, string $action, string $help, string $value): void {
	$field = $id === 'gigpress-ical-all' ? 'gigpress-ical-all-url' : $id;
	?>
	<div class="gp-calendar-output" <?php if ($id === 'gp-calendar-shortcode' && $value === '') echo 'hidden'; ?>>
		<label for="<?php echo esc_attr($field); ?>"><?php echo esc_html($label); ?></label>
		<div class="gp-calendar-copy">
			<input type="text" class="regular-text code" form="gp-calendar-form" id="<?php echo esc_attr($field); ?>" value="<?php echo esc_attr($value); ?>"
				readonly aria-describedby="<?php echo esc_attr($field . '-help ' . $id . '-copy-status'); ?>" />
			<button type="button" hidden class="button" id="<?php echo esc_attr($id . '-copy'); ?>" aria-describedby="<?php echo esc_attr($id . '-copy-status'); ?>"><?php echo esc_html($action); ?></button>
		</div>
		<p class="description" id="<?php echo esc_attr($field . '-help'); ?>"><?php echo esc_html($help); ?></p>
		<p class="description gp-calendar-copy-status" id="<?php echo esc_attr($id . '-copy-status'); ?>" role="status" aria-live="polite"><?php esc_html_e('Select the text to copy it manually.', 'gigpress'); ?></p>
	</div>
	<?php
}
