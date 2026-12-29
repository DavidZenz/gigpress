<?php
/** Standalone authoring page. No options.php submission or permission to edit site settings. */
require_once __DIR__ . '/../lib/listing-preview.php';
require_once __DIR__ . '/listing-presets.php';

function gigpress_listing_allowed(): bool {
	$cap = get_option('gigpress_settings')['user_level'] ?? '';
	return is_string($cap) && $cap !== '' && current_user_can($cap);
}

/** Counts and copy are derived from the same validated snapshot for both submission modes. */
function gigpress_listing_result($input): array|WP_Error {
	$result = gigpress_listing_preview_data($input);
	if (is_wp_error($result)) return $result;
	$total = $result['total'];
	$shown = $result['displayed'];
	$result['reviewed'] = wp_create_nonce(gigpress_listing_review_action($result['settings']));
	$result['summary'] = sprintf(_n('%s matching show', '%s matching shows', $total, 'gigpress'), number_format_i18n($total))
		. ' · ' . sprintf(__('%s displayed', 'gigpress'), number_format_i18n($shown));
	if ($result['settings']['limit'] !== '') {
		$limit = number_format_i18n((int) $result['settings']['limit']);
		$result['summary'] .= ' · ' . ($result['settings']['group_artists'] === 'yes'
			? sprintf(__('%s per artist', 'gigpress'), $limit)
			: sprintf(__('Total limit of %s', 'gigpress'), $limit));
	}
	$result['note'] = $shown === 0
		? __('No shows match yet. You can still copy this shortcode or change the filters.', 'gigpress')
		: ($shown > count($result['sample'])
			? sprintf(__('First %s shows in listing order', 'gigpress'), number_format_i18n(count($result['sample'])))
			: __('All displayed shows in listing order', 'gigpress'));
	return $result;
}

/** A missing end marker can indicate a truncated submission, which must not widen a listing. */
function gigpress_listing_request(array $post): array|WP_Error {
	$nonce = $post['gp_listing_nonce'] ?? null;
	if (!gigpress_listing_allowed() || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
		|| !is_string($nonce) || !wp_verify_nonce($nonce, 'gigpress-listing-preview')) {
		return new WP_Error('denied', __('Your preview could not be verified. Reload the page and try again.', 'gigpress'));
	}
	$input = $post['gp_listing'] ?? null;
	if (($post['gp_listing_complete'] ?? '') !== 'yes' || !is_array($input) || array_diff_key(gigpress_listing_defaults(), $input)) {
		return new WP_Error('incomplete', __('The form was incomplete. Review your selection and update the preview.', 'gigpress'));
	}
	return gigpress_listing_result($input);
}

function gigpress_listing_preview(): void {
	$result = gigpress_listing_request(wp_unslash($_POST));
	if (is_wp_error($result)) {
		$status = match ($result->get_error_code()) {
			'denied' => 403, 'preview_failed' => 503, default => 400,
		};
		wp_send_json_error(array('message' => $result->get_error_message()), $status);
	}
	wp_send_json_success($result);
}

/** Each native search keeps checked choices available, even when their names no longer match. */
function gigpress_listing_filter(string $key, array $labels, array $items, $value, $find, bool $shows = false): void {
	[$title, $all, $search] = $labels;
	$find = is_string($find) ? $find : '';
	$selected = is_array($value) ? $value : (is_scalar($value) ? explode(',', (string) $value) : array());
	$selected = array_filter(array_map('gigpress_public_id', $selected));
	$names = array();
	foreach ($items as $item) {
		$name = gigpress_calendar_plain_text($item->{$key . '_name'});
		if ($key === 'venue' && $item->venue_city !== '') $name .= ' — ' . gigpress_calendar_plain_text($item->venue_city);
		$names[(int) $item->{$key . '_id'}] = $name;
	}
	foreach (array_diff($selected, array_keys($names)) as $missing) {
		$names[$missing] = sprintf(__('Unavailable (#%d)', 'gigpress'), $missing);
	}
	$id = ($shows ? 'gp-list-' : 'gp-listing-') . $key;
	$searchName = $shows ? 'gp_find_' . $key : 'gp_find[' . $key . ']';
	$fieldName = $shows ? $key . '_id[]' : 'gp_listing[' . $key . '][]';
	$matches = 0;
	?>
	<fieldset class="gp-listing-filter"<?php if ($shows) echo ' data-limit="' . (int) GIGPRESS_ICAL_FILTER_LIMIT . '"'; ?>>
		<legend><?php echo esc_html($title); ?></legend>
		<label class="screen-reader-text" for="<?php echo esc_attr($id . '-search'); ?>"><?php echo esc_html($search); ?></label>
		<input type="search" id="<?php echo esc_attr($id . '-search'); ?>" name="<?php echo esc_attr($searchName); ?>"
			placeholder="<?php echo esc_attr($search); ?>" value="<?php echo esc_attr($find); ?>" autocomplete="off" aria-controls="<?php echo esc_attr($id); ?>">
		<div id="<?php echo esc_attr($id); ?>" class="gp-listing-options">
			<?php foreach ($names as $item_id => $name) {
				$checked = in_array($item_id, $selected, true);
				$match = $find === '' || stripos(remove_accents($name), remove_accents($find)) !== false;
				if ($match) $matches++;
				?>
				<label for="<?php echo esc_attr($id . '-' . $item_id); ?>" <?php if (!$match && !$checked) echo 'hidden'; ?>>
					<input type="checkbox" id="<?php echo esc_attr($id . '-' . $item_id); ?>" name="<?php echo esc_attr($fieldName); ?>" value="<?php echo (int) $item_id; ?>" <?php checked($checked); ?>>
					<span><?php echo esc_html($name); ?></span>
				</label>
			<?php } ?>
			<span class="gp-listing-none description" role="status" <?php if ($matches) echo 'hidden'; ?>><?php esc_html_e('No matches', 'gigpress'); ?></span>
		</div>
		<div class="gp-listing-selected description" data-remove="<?php esc_attr_e('Remove %s', 'gigpress'); ?>" data-all="<?php echo esc_attr($all); ?>"><?php echo esc_html($selected ? implode(', ', array_intersect_key($names, array_flip($selected))) : $all); ?></div>
	</fieldset>
	<?php
}

function gigpress_listing_filters_form(array $input, array $find): void {
	$groups = array(
		'artist' => array(__('Artists', 'gigpress'), __('All artists', 'gigpress'), __('Search artists', 'gigpress'), fetch_gigpress_artists(true)),
		'tour' => array(__('Tours', 'gigpress'), __('All tours', 'gigpress'), __('Search tours', 'gigpress'), fetch_gigpress_tours(true)),
		'venue' => array(__('Venues', 'gigpress'), __('All venues', 'gigpress'), __('Search venues', 'gigpress'), fetch_gigpress_venues(true)),
	);
	?>
	<section class="gp-listing-panel">
		<h2><?php esc_html_e('Choose shows', 'gigpress'); ?></h2>
		<p class="description"><?php printf(esc_html__('Choose up to %d items per group. Shows can match any item in a group and must match every group you use. Leave a group empty to include all.', 'gigpress'), GIGPRESS_ICAL_FILTER_LIMIT); ?></p>
		<div class="gp-listing-filters">
			<?php foreach ($groups as $key => [$title, $all, $search, $items]) {
				gigpress_listing_filter($key, [$title, $all, $search], $items ?: array(), $input[$key] ?? null, $find[$key] ?? '');
			} ?>
		</div>
		<button class="button gp-listing-find" type="submit"><?php esc_html_e('Search names', 'gigpress'); ?></button>
	</section>
	<?php
}

/** A generated ID stays with this form across previews. Only enabled forms publish it. */
function gigpress_listing_visitor_controls(array $input): void {
	$enabled = gigpress_visitor_fields($input['visitor_filters'] ?? '') ?? array();
	$id = $input['filter_id'] ?? '';
	if (!$enabled && $id === '') $id = 'shows-' . substr(str_replace('-', '', wp_generate_uuid4()), 0, 12);
	$labels = array('artist' => __('Artist', 'gigpress'), 'tour' => __('Tour', 'gigpress'),
		'venue' => __('Venue', 'gigpress'), 'date' => __('Date', 'gigpress'));
	?>
	<fieldset class="gp-listing-visitors">
		<legend><?php esc_html_e('Visitor filters', 'gigpress'); ?></legend>
		<p class="description"><?php esc_html_e('Visitors can narrow this listing. When enabled, only the filters you check appear. Date uses the menu settings below and defaults to monthly.', 'gigpress'); ?></p>
		<input type="hidden" name="gp_listing[visitor_filters]" value="">
		<div class="gp-listing-choices">
			<?php foreach ($labels as $field => $label) { ?>
				<label><input type="checkbox" name="gp_listing[visitor_filters][]" value="<?php echo esc_attr($field); ?>"
					<?php checked(in_array($field, $enabled, true)); ?>> <?php echo esc_html($label); ?></label>
			<?php } ?>
		</div>
		<div id="gp-listing-key">
			<label for="gp-listing-filter_id"><?php esc_html_e('Filter ID', 'gigpress'); ?></label>
			<input id="gp-listing-filter_id" type="text" name="gp_listing[filter_id]" maxlength="40"
				aria-describedby="gp-listing-key-help" value="<?php echo esc_attr(is_string($id) ? $id : ''); ?>">
			<p class="description" id="gp-listing-key-help"><?php esc_html_e('Use a different ID for each listing on the page. Keep it unchanged after publishing so shared links still work.', 'gigpress'); ?></p>
		</div>
	</fieldset>
	<?php
}

function gigpress_listing_display(array $input): void {
	$defaults = gigpress_listing_defaults();
	$selects = array(
		'scope' => __('Dates', 'gigpress'),
		'sort' => __('Show order', 'gigpress'),
		'group_artists' => __('Grouping', 'gigpress'),
		'artist_order' => __('Artist order', 'gigpress'),
		'show_menu' => __('Date menu', 'gigpress'),
		'menu_sort' => __('Menu order', 'gigpress'),
		'show_menu_count' => __('Show counts in menu', 'gigpress'),
	);
	$choices = gigpress_listing_choices();
	?>
	<section class="gp-listing-panel">
		<h2><?php esc_html_e('Display options', 'gigpress'); ?></h2>
		<?php gigpress_listing_visitor_controls($input); ?>
		<div class="gp-listing-fields">
			<?php foreach ($selects as $key => $label) {
				$id = 'gp-listing-' . $key;
				$value = $input[$key] ?? $defaults[$key];
				if ($key === 'show_menu' && $value === 'off' && in_array('date', gigpress_visitor_fields($input['visitor_filters'] ?? '') ?? array(), true)) {
					$value = 'monthly';
				}
				?>
				<div data-option="<?php echo esc_attr($key); ?>">
					<label for="<?php echo esc_attr($id); ?>"><?php echo esc_html($label); ?></label>
					<select name="gp_listing[<?php echo esc_attr($key); ?>]" id="<?php echo esc_attr($id); ?>">
						<?php foreach ($choices[$key] as $option => $text) { ?>
							<option value="<?php echo esc_attr($option); ?>" <?php selected($value === $option); ?>><?php echo esc_html($text); ?></option>
						<?php } ?>
					</select>
				</div>
				<?php if ($key === 'artist_order') { ?>
					<div>
						<label for="gp-listing-limit">
							<span id="gp-listing-per-artist" <?php if (($input['group_artists'] ?? 'yes') === 'no') echo 'hidden'; ?>><?php esc_html_e('Limit per artist', 'gigpress'); ?></span>
							<span id="gp-listing-total" <?php if (($input['group_artists'] ?? 'yes') !== 'no') echo 'hidden'; ?>><?php esc_html_e('Total limit', 'gigpress'); ?></span>
						</label>
						<input type="text" inputmode="numeric" name="gp_listing[limit]" id="gp-listing-limit"
							value="<?php echo esc_attr(is_scalar($input['limit'] ?? null) ? $input['limit'] : ''); ?>" placeholder="<?php esc_attr_e('Unlimited', 'gigpress'); ?>">
					</div>
				<?php } ?>
			<?php } ?>
			<div data-option="menu_title">
				<label for="gp-listing-menu_title"><?php esc_html_e('Date menu label', 'gigpress'); ?></label>
				<input type="text" name="gp_listing[menu_title]" id="gp-listing-menu_title" maxlength="100"
					value="<?php echo esc_attr(is_string($input['menu_title'] ?? null) ? $input['menu_title'] : ''); ?>" placeholder="<?php esc_attr_e('Default', 'gigpress'); ?>">
			</div>
		</div>
		<p class="description"><?php esc_html_e('Automatic order shows upcoming and today’s shows oldest first, and past or all dates newest first. A visitor choosing a month or year sees every match for that period.', 'gigpress'); ?></p>
	</section>
	<?php
}

function gigpress_listing_output(array|WP_Error $result): void {
	$error = is_wp_error($result);
	$preview = $error ? array() : $result;
	?>
	<section class="gp-listing-panel" id="gp-listing-preview" tabindex="-1">
		<h2><?php esc_html_e('Preview', 'gigpress'); ?></h2>
		<div id="gp-listing-status" role="status" aria-atomic="true">
			<strong id="gp-listing-summary"><?php echo esc_html($preview['summary'] ?? ''); ?></strong>
			<p class="description" id="gp-listing-note"><?php echo esc_html($error ? $result->get_error_message() : $preview['note']); ?></p>
		</div>
		<button class="button" type="submit" form="gp-listing-form" id="gp-listing-retry" <?php if (!$error) echo 'hidden'; ?>><?php esc_html_e('Retry preview', 'gigpress'); ?></button>
		<ol id="gp-listing-sample">
			<?php foreach ($preview['sample'] ?? array() as $row) { ?>
				<li data-show-id="<?php echo (int) $row['id']; ?>">
					<strong><?php echo esc_html($row['artist']); ?></strong>
					<?php if ($row['status'] !== '') { ?><span class="gp-listing-badge"><?php echo esc_html($row['status']); ?></span><?php } ?>
					<span><?php echo esc_html($row['date']); ?></span>
					<span><?php echo esc_html($row['venue']); ?></span>
				</li>
			<?php } ?>
		</ol>
		<div id="gp-listing-output" <?php if ($error) echo 'hidden'; ?>>
			<label for="gp-listing-shortcode"><?php esc_html_e('WordPress shortcode', 'gigpress'); ?></label>
			<textarea id="gp-listing-shortcode" class="code" rows="5" spellcheck="false" readonly><?php echo esc_textarea($preview['shortcode'] ?? ''); ?></textarea>
			<button class="button button-primary" type="button" id="gp-listing-copy" hidden><?php esc_html_e('Copy shortcode', 'gigpress'); ?></button>
			<span id="gp-listing-copied" role="status"></span>
		</div>
	</section>
	<?php
}

function gigpress_listing_builder(): void {
	if (!gigpress_listing_allowed()) wp_die(esc_html__('You cannot manage shows on this site.', 'gigpress'), '', array('response' => 403));
	$url = admin_url('admin.php?page=gigpress-listing-builder');
	$post = wp_unslash($_POST);
	$input = is_array($post['gp_listing'] ?? null) ? $post['gp_listing'] : array();
	$find = is_array($post['gp_find'] ?? null) ? $post['gp_find'] : array();
	$preset = isset($post['gp_listing_preset_action']) ? gigpress_listing_preset_action($post) : array();
	$selected = $preset['id'] ?? $post['gp_listing_preset_id'] ?? '';
	$name = $post['gp_listing_name'] ?? '';
	if (isset($preset['settings'])) {
		$input = $preset['settings'];
		$find = array();
		$result = gigpress_listing_result($input);
	} elseif (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
		$result = $preset['preview'] ?? gigpress_listing_request($post);
	} else {
		$result = gigpress_listing_result(array());
	}
	if (isset($preset['message'])) $name = '';
	?>
	<div class="wrap" id="gp-listing-builder">
		<h1><?php esc_html_e('Listing Builder', 'gigpress'); ?></h1>
		<?php if (isset($preset['error']) || isset($preset['message'])) { ?>
			<div class="notice inline <?php echo isset($preset['error']) ? 'notice-error' : 'notice-success'; ?>" role="status">
				<p><?php echo esc_html($preset['error'] ?? $preset['message']); ?></p>
			</div>
		<?php } ?>
		<p><?php esc_html_e('Choose the shows to display, then paste the shortcode into a Shortcode block on a page or post.', 'gigpress'); ?></p>
		<a class="gp-listing-jump" href="#gp-listing-preview"><?php esc_html_e('Jump to preview and shortcode', 'gigpress'); ?></a>
		<div class="gp-listing-layout">
			<form method="post" id="gp-listing-form" action="<?php echo esc_url($url); ?>">
				<?php wp_nonce_field('gigpress-listing-preview', 'gp_listing_nonce', false); ?>
				<?php gigpress_listing_filters_form($input, $find); ?>
				<?php gigpress_listing_display($input); ?>
				<input type="hidden" name="gp_listing_complete" value="yes">
				<div class="gp-listing-actions">
					<button class="button" type="submit" id="gp-listing-update" formaction="<?php echo esc_url($url . '#gp-listing-preview'); ?>"><?php esc_html_e('Update preview', 'gigpress'); ?></button>
					<a href="<?php echo esc_url($url); ?>"><?php esc_html_e('Reset listing', 'gigpress'); ?></a>
				</div>
				<p class="description gp-listing-native"><?php esc_html_e('After changing the form, choose Update preview before copying the displayed shortcode. A grouped limit applies to each artist. One list uses a single total limit.', 'gigpress'); ?></p>
			</form>
			<div class="gp-listing-results">
				<?php gigpress_listing_output($result); ?>
				<?php gigpress_listing_preset_controls($result, is_string($selected) ? $selected : '', is_string($name) ? $name : ''); ?>
			</div>
		</div>
	</div>
	<?php
}
