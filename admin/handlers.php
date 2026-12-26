<?php
require_once __DIR__ . '/tour-conversion.php';
require_once __DIR__ . '/permanent-delete.php';

function gigpress_require_database_ready() {
	$result = function_exists('gigpress_db_bootstrap') ? gigpress_db_bootstrap() : array('status' => 'blocked', 'code' => 'bootstrap_unavailable');
	if (!is_array($result) || ($result['status'] ?? 'blocked') !== 'ready') {
		$code = is_array($result) && !empty($result['code']) ? $result['code'] : 'unsafe_metadata';
		echo '<div id="message" class="error fade"><p>' . esc_html(sprintf(__('GigPress data upgrade is paused (%s). Resolve the database condition before changing show data.', 'gigpress'), $code)) . '</p></div>';
		return false;
	}
	if (!gigpress_calendar_initialize()) {
		echo '<div class="notice notice-error"><p>' . esc_html__('Calendar identities could not be preserved. No show data was changed. Resolve the database condition and retry.', 'gigpress') . '</p></div>';
		return false;
	}
	return true;
}

function gigpress_entity_has_show_dependencies($column, $id) {
	global $wpdb;
	if (!in_array($column, array('show_artist_id', 'show_venue_id'), true)) return false;
	return (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . GIGPRESS_SHOWS . ' WHERE ' . $column . ' = %d', absint($id))) > 0;
}

function gigpress_block_dependent_entity_deletion($label) {
	echo '<div id="message" class="error fade"><p>' . esc_html(sprintf(__('%s cannot be deleted because active or trashed shows still reference it.', 'gigpress'), $label)) . '</p></div>';
	return false;
}

// HANDLER: ADD A SHOW
// ===================


/* Show-only request handling; other entity handlers keep their established contracts. */
function gigpress_show_raw_state() {
	$raw = array();
	foreach ($_POST as $key => $value) {
		if (is_scalar($value)) $raw[$key] = wp_unslash((string) $value);
	}
	return $raw;
}

function gigpress_show_calendar_date($value) {
	if (!is_string($value) || !preg_match('/\A([0-9]{4})-([0-9]{2})-([0-9]{2})\z/', $value, $parts)) return false;
	return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]) ? $value : false;
}

function gigpress_show_received_date($raw, $end = false) {
	$key = $end ? 'show_end_date' : 'show_date';
	$prefix = $end ? 'exp_' : 'gp_';
	if (($raw['replace_' . $key] ?? '') === '1') return $raw[$key . '_picker'] ?? '';
	if (array_key_exists($key, $raw) || array_key_exists($key, $_POST)) return $raw[$key] ?? '';
	$year = $raw[$prefix . 'yy'] ?? '';
	$month = $raw[$prefix . 'mm'] ?? '';
	$day = $raw[$prefix . 'dd'] ?? '';
	if (!preg_match('/\A[0-9]{4}\z/', $year) || !preg_match('/\A[0-9]{1,2}\z/', $month) || !preg_match('/\A[0-9]{1,2}\z/', $day)) {
		return $year . '-' . $month . '-' . $day;
	}
	return sprintf('%s-%02d-%02d', $year, (int) $month, (int) $day);
}

function gigpress_show_completed_ids($raw) {
	$created = array();
	foreach (array('artist' => 'show_artist_id', 'venue' => 'show_venue_id', 'tour' => 'show_tour_id', 'post' => 'show_related') as $kind => $field) {
		$id = $raw['created_' . $kind . '_id'] ?? '';
		if (preg_match('/\A[1-9][0-9]*\z/', $id) && $id === ($raw[$field] ?? '')) $created[$kind] = (int) $id;
	}
	return $created;
}

function gigpress_show_normalized_required_fields($raw) {
	$normalized = array();
	foreach (array('artist_name', 'venue_name', 'venue_city', 'tour_name') as $field) {
		$normalized[$field] = sanitize_text_field(trim($raw[$field] ?? ''));
	}
	return $normalized;
}

/** Older callers do not submit seconds; retain them on an otherwise unchanged edit. */
function gigpress_show_received_time(array $raw): string {
	global $wpdb;
	$hour = $raw['gp_hh'] ?? 'na';
	if ($hour === 'na') return '00:00:01';
	$minute = ($raw['gp_min'] ?? 'na') === 'na' ? 0 : (int) $raw['gp_min'];
	$second = $raw['gp_sec'] ?? '00';
	if (!array_key_exists('gp_sec', $raw) && ($raw['gpaction'] ?? '') === 'update' && preg_match('/\A[1-9][0-9]{0,17}\z/', $raw['show_id'] ?? '')) {
		$stored = $wpdb->get_var($wpdb->prepare('SELECT show_time FROM ' . GIGPRESS_SHOWS . ' WHERE show_id = %d', $raw['show_id']));
		if (is_string($stored) && !gigpress_time_is_unspecified($stored) && substr($stored, 0, 5) === sprintf('%02d:%02d', (int) $hour, $minute)) $second = substr($stored, 6, 2);
	}
	return sprintf('%02d:%02d:%02d', (int) $hour, $minute, (int) $second);
}

function gigpress_show_validate($raw, $mode, $normalized = null) {
	global $wpdb;
	if ($normalized === null) $normalized = gigpress_show_normalized_required_fields($raw);
	$errors = array();
	$fields = array('gpaction', 'show_id', 'show_date', 'show_end_date', 'show_date_picker', 'show_end_date_picker', 'replace_show_date', 'replace_show_end_date',
		'gp_yy', 'gp_mm', 'gp_dd', 'exp_yy', 'exp_mm', 'exp_dd', 'gp_hh', 'gp_min', 'gp_sec', 'show_multi',
		'show_artist_id', 'artist_name', 'artist_url', 'show_venue_id', 'venue_name', 'venue_address', 'venue_city', 'venue_state', 'venue_postal_code',
		'venue_country', 'venue_url', 'venue_phone', 'show_tour_id', 'tour_name', 'show_related', 'show_related_title', 'show_related_date',
		'show_price', 'show_tix_url', 'show_tix_phone', 'show_external_url', 'show_ages', 'show_notes', 'show_status',
		'created_artist_id', 'created_venue_id', 'created_tour_id', 'created_post_id');
	foreach ($fields as $field) {
		if (array_key_exists($field, $_POST) && !is_scalar($_POST[$field])) $errors[$field] = __('Enter a single value for this field.', 'gigpress');
	}
	if (isset($raw['gpaction']) && $raw['gpaction'] !== $mode) $errors['gpaction'] = __('This form action is invalid. Open Add a show or Edit from the show list and retry.', 'gigpress');
	foreach (array('show_multi', 'replace_show_date', 'replace_show_end_date') as $field) {
		if (isset($raw[$field]) && !in_array($raw[$field], array('', '0', '1'), true)) $errors[$field] = __('Choose whether this option is checked.', 'gigpress');
	}
	if (!gigpress_show_calendar_date(gigpress_show_received_date($raw))) $errors['show_date'] = __('Enter a valid date in YYYY-MM-DD format.', 'gigpress');
	if (($raw['show_multi'] ?? '') === '1' && !gigpress_show_calendar_date(gigpress_show_received_date($raw, true))) $errors['show_end_date'] = __('Enter a valid end date in YYYY-MM-DD format.', 'gigpress');
	if (($raw['show_multi'] ?? '') === '1' && !isset($errors['show_date']) && !isset($errors['show_end_date'])
		&& gigpress_show_calendar_date(gigpress_show_received_date($raw)) && gigpress_show_calendar_date(gigpress_show_received_date($raw, true))
		&& gigpress_show_received_date($raw, true) < gigpress_show_received_date($raw)) {
		$errors['show_end_date'] = __('Enter an end date on or after the start date.', 'gigpress');
	}
	$hour = $raw['gp_hh'] ?? 'na';
	$minute = $raw['gp_min'] ?? 'na';
	if ($hour !== 'na' && !preg_match('/\A(?:[01]?[0-9]|2[0-3])\z/', $hour)) $errors['gp_hh'] = __('Select an hour from 00 to 23, or Not specified.', 'gigpress');
	if ($minute !== 'na' && !preg_match('/\A[0-5]?[0-9]\z/', $minute)) $errors['gp_min'] = __('Select a minute from 00 to 59.', 'gigpress');
	if (isset($raw['gp_sec']) && !preg_match('/\A[0-5]?[0-9]\z/', $raw['gp_sec'])) $errors['gp_sec'] = __('Enter seconds from 00 to 59.', 'gigpress');
	if ($hour !== 'na' && !array_intersect(array_keys($errors), array('show_date', 'show_end_date', 'gp_hh', 'gp_min', 'gp_sec'))) {
		try {
			$time = gigpress_show_received_time($raw);
			if (gigpress_time_is_unspecified($time)) $errors['gp_sec'] = __('00:00:01 is reserved for an unspecified time. Choose another second or Not specified.', 'gigpress');
			gigpress_event_datetime(gigpress_show_received_date($raw), $time);
			if (($raw['show_multi'] ?? '') === '1') gigpress_event_datetime(gigpress_show_received_date($raw, true), $time);
		} catch (InvalidArgumentException $error) {
			$errors['gp_hh'] = __('This clock time does not exist on the selected dates in the site timezone. Choose another time.', 'gigpress');
		}
	}
	if (!in_array($raw['show_status'] ?? 'active', array('active', 'soldout', 'cancelled'), true)) $errors['show_status'] = __('Select an available show status.', 'gigpress');
	if (isset($raw['show_related_date']) && !in_array($raw['show_related_date'], array('now', 'show'), true)) $errors['show_related_date'] = __('Select when to publish the related post.', 'gigpress');
	if (isset($raw['venue_country'])) {
		global $gp_countries;
		if (!array_key_exists($raw['venue_country'], $gp_countries)) $errors['venue_country'] = __('Select a country from the list.', 'gigpress');
	}
	foreach (array('artist' => array('show_artist_id', GIGPRESS_ARTISTS, 'artist_id'), 'venue' => array('show_venue_id', GIGPRESS_VENUES, 'venue_id'),
		'tour' => array('show_tour_id', GIGPRESS_TOURS, 'tour_id'), 'post' => array('show_related', $wpdb->posts, 'ID')) as $kind => $spec) {
		list($field, $table, $column) = $spec;
		$value = $raw[$field] ?? ($kind === 'tour' || $kind === 'post' ? '0' : '');
		if ($value === 'new') {
			if ($kind === 'post') {
				$postType = get_post_type_object('post');
				if (!$postType || !current_user_can($postType->cap->create_posts)) $errors[$field] = __('Your account cannot create WordPress posts. Choose an editable existing post or None.', 'gigpress');
			}
			$required = $kind === 'venue' ? array('venue_name', 'venue_city') : ($kind === 'post' ? array() : array($kind . '_name'));
			foreach ($required as $requiredField) if ($normalized[$requiredField] === '') $errors[$requiredField] = __('Enter a value for this required field.', 'gigpress');
		} elseif (($kind === 'tour' || $kind === 'post') && $value === '0') {
			continue;
		} elseif (!preg_match('/\A[1-9][0-9]*\z/', $value) || strlen($value) > 18 || !$wpdb->get_var($wpdb->prepare('SELECT ' . $column . ' FROM ' . $table . ' WHERE ' . $column . ' = %d', $value))) {
			$errors[$field] = __('Select an existing entry or choose Add a new entry.', 'gigpress');
		} elseif ($kind === 'post' && !current_user_can('edit_post', (int) $value)) {
			$errors[$field] = __('Choose a WordPress post your account can edit, or choose None.', 'gigpress');
		}
	}
	if ($mode === 'update' && (!preg_match('/\A[1-9][0-9]*\z/', $raw['show_id'] ?? '') || strlen($raw['show_id'] ?? '') > 18)) $errors['show_id'] = __('The show identity is invalid. Open it again from the show list.', 'gigpress');
	return $errors;
}

function gigpress_prepare_show_fields($context = 'new', $raw = null, $normalized = null) {
	global $wpdb;
	if ($raw === null) $raw = gigpress_show_raw_state();
	if ($normalized === null) $normalized = gigpress_show_normalized_required_fields($raw);
	$mode = $context === 'edit' ? 'update' : 'add';
	$prepared = array('fields' => array(), 'field_errors' => gigpress_show_validate($raw, $mode, $normalized), 'system_errors' => array(),
		'created_ids' => gigpress_show_completed_ids($raw), 'raw_state' => $raw);
	if ($prepared['field_errors']) return $prepared;
	$gpo = get_option('gigpress_settings');
	$date = gigpress_show_received_date($raw);
	$hour = $raw['gp_hh'] ?? 'na';
	$minute = $raw['gp_min'] ?? 'na';
	$show = array('show_date' => $date, 'show_time' => gigpress_show_received_time($raw),
		'show_multi' => ($raw['show_multi'] ?? '') === '1' ? 1 : 0,
		'show_expire' => ($raw['show_multi'] ?? '') === '1' ? gigpress_show_received_date($raw, true) : $date,
		'show_status' => $raw['show_status'] ?? 'active');
	foreach (array('show_price', 'show_tix_phone', 'show_ages') as $field) $show[$field] = sanitize_text_field(trim($raw[$field] ?? ''));
	foreach (array('show_tix_url', 'show_external_url', 'show_notes') as $field) $show[$field] = wp_kses_post(trim($raw[$field] ?? ''));

	/* Validate the whole form before the first creation, then stop at the first failed substep. */
	foreach (array('artist' => 'show_artist_id', 'venue' => 'show_venue_id', 'tour' => 'show_tour_id', 'post' => 'show_related') as $kind => $field) {
		$value = $raw[$field] ?? '0';
		if ($value !== 'new') {
			$show[$field] = (int) $value;
			continue;
		}
		if ($kind === 'artist') {
			$name = $normalized['artist_name'];
			$data = array('artist_name' => $name, 'artist_alpha' => preg_replace('/^the /iu', '', strtolower($name)), 'artist_url' => wp_kses_post(trim($raw['artist_url'] ?? '')));
			$write = $wpdb->insert(GIGPRESS_ARTISTS, $data);
			$id = $write === false ? 0 : (int) $wpdb->insert_id;
		} elseif ($kind === 'venue') {
			$data = array();
			foreach (array('venue_name', 'venue_address', 'venue_city', 'venue_state', 'venue_postal_code', 'venue_country', 'venue_url', 'venue_phone') as $key) {
				$data[$key] = $normalized[$key] ?? ($key === 'venue_url' ? wp_kses_post(trim($raw[$key] ?? '')) : sanitize_text_field(trim($raw[$key] ?? '')));
			}
			$write = $wpdb->insert(GIGPRESS_VENUES, $data);
			$id = $write === false ? 0 : (int) $wpdb->insert_id;
		} elseif ($kind === 'tour') {
			$write = $wpdb->insert(GIGPRESS_TOURS, array('tour_name' => $normalized['tour_name']));
			$id = $write === false ? 0 : (int) $wpdb->insert_id;
		} else {
			$postType = get_post_type_object('post');
			if (!$postType || !current_user_can($postType->cap->create_posts)) {
				$prepared['field_errors']['show_related'] = __('Your account cannot create WordPress posts.', 'gigpress');
				return $prepared;
			}
			$postStatus = current_user_can($postType->cap->publish_posts) ? 'publish' : 'draft';
			$artist = $wpdb->get_var($wpdb->prepare('SELECT artist_name FROM ' . GIGPRESS_ARTISTS . ' WHERE artist_id = %d', $show['show_artist_id']));
			$venue = $wpdb->get_row($wpdb->prepare('SELECT venue_name, venue_city FROM ' . GIGPRESS_VENUES . ' WHERE venue_id = %d', $show['show_venue_id']), ARRAY_A);
			$title = strip_tags(trim($raw['show_related_title'] ?? $gpo['default_title']));
			$title = str_replace(array('%date%', '%long_date%', '%artist%', '%venue%', '%city%'), array(mysql2date($gpo['date_format'], $date), mysql2date($gpo['date_format_long'], $date), $artist, $venue['venue_name'], $venue['venue_city']), $title);
			$write = wp_insert_post(wp_slash(array('post_title' => $title, 'post_category' => array($gpo['related_category']),
				'post_date' => ($raw['show_related_date'] ?? $gpo['related_date']) === 'show' ? $date . ' ' . $show['show_time'] : '',
				'post_status' => $postStatus, 'post_content' => '')), true);
			$id = is_wp_error($write) ? 0 : (int) $write;
		}
		if ($id === 0) {
			$labels = array('artist' => __('artist', 'gigpress'), 'venue' => __('venue', 'gigpress'), 'tour' => __('tour', 'gigpress'), 'post' => __('related post', 'gigpress'));
			$prepared['system_errors'][] = sprintf(__('The new %s could not be created. Keep these values and retry. Entries already created are selected below.', 'gigpress'), $labels[$kind]);
			$prepared['fields'] = $show;
			return $prepared;
		}
		$show[$field] = $id;
		$prepared['created_ids'][$kind] = $id;
		$prepared['raw_state'][$field] = (string) $id;
		$prepared['raw_state']['created_' . $kind . '_id'] = (string) $id;
	}
	$prepared['fields'] = $show;
	return $prepared;
}

function gigpress_show_save($mode) {
	return gigpress_with_data_lock(function () use ($mode) { return gigpress_show_save_operation($mode); }, function () use ($mode) {
		$raw = gigpress_show_raw_state();
		return array('status' => 'blocked', 'mode' => $mode, 'raw_state' => $raw, 'field_errors' => array(),
			'system_errors' => array(__('Another GigPress data change is in progress. Keep these values and retry.', 'gigpress')), 'created_ids' => gigpress_show_completed_ids($raw));
	});
}

function gigpress_show_save_operation($mode) {
	global $wpdb;
	$raw = gigpress_show_raw_state();
	$outcome = array('status' => 'invalid', 'mode' => $mode, 'raw_state' => $raw, 'field_errors' => array(), 'system_errors' => array(), 'created_ids' => gigpress_show_completed_ids($raw));
	$gpo = get_option('gigpress_settings');
	if (!current_user_can($gpo['user_level'])) {
		$outcome['status'] = 'blocked';
		$outcome['system_errors'][] = __('You do not have permission to save shows. Ask a site administrator for access.', 'gigpress');
		return $outcome;
	}
	check_admin_referer('gigpress-action');
	/* Reuse the readiness guard without its legacy output: this form renders its own actionable outcome. */
	ob_start();
	$ready = gigpress_require_database_ready();
	ob_end_clean();
	if (!$ready) {
		$outcome['status'] = 'blocked';
		$outcome['system_errors'][] = __('Show data is unavailable while its upgrade is paused. Keep these values and retry after your site administrator resolves the database condition.', 'gigpress');
		return $outcome;
	}
	$normalized = gigpress_show_normalized_required_fields($raw);
	$outcome['field_errors'] = gigpress_show_validate($raw, $mode, $normalized);
	$id = 0;
	if ($mode === 'update' && !isset($outcome['field_errors']['show_id'])) {
		$id = (int) ($raw['show_id'] ?? 0);
		$existing = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . GIGPRESS_SHOWS . ' WHERE show_id = %d', $id), ARRAY_A);
		if (!$existing) {
			$outcome['status'] = 'failed';
			$outcome['system_errors'][] = __('This show is no longer available. Return to the show list and open the show you want to edit.', 'gigpress');
			return $outcome;
		}
		$outcome['show_id'] = $id;
	}
	if ($outcome['field_errors']) return $outcome;
	$prepared = gigpress_prepare_show_fields($mode === 'add' ? 'new' : 'edit', $raw, $normalized);
	foreach (array('raw_state', 'field_errors', 'system_errors', 'created_ids') as $key) $outcome[$key] = $prepared[$key];
	if ($prepared['field_errors'] || $prepared['system_errors']) {
		$outcome['status'] = $prepared['field_errors'] ? 'invalid' : 'failed';
		return $outcome;
	}
	$show = $prepared['fields'];
	$write = $mode === 'add' ? $wpdb->insert(GIGPRESS_SHOWS, $show)
		: $wpdb->update(GIGPRESS_SHOWS, $show, array('show_id' => $id), null, array('%d'));
	if ($mode === 'add') $id = $write === false ? 0 : (int) $wpdb->insert_id;
	$saved = $id > 0 ? $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . GIGPRESS_SHOWS . ' WHERE show_id = %d', $id), ARRAY_A) : null;
	$matches = $saved !== null;
	foreach ($show as $field => $value) if (!$saved || (string) $saved[$field] !== (string) $value) $matches = false;
	if ($write === false || !$matches) {
		$outcome['status'] = 'failed';
		$outcome['system_errors'][] = __('The show could not be saved. Keep these values and try saving again. Entries already created are selected below.', 'gigpress');
		return $outcome;
	}
	$outcome['status'] = 'saved';
	$outcome['show_id'] = $id;
	$outcome['related_post_draft'] = ($raw['show_related'] ?? '') === 'new' && !empty($show['show_related']) && get_post_status($show['show_related']) === 'draft';
	if ($mode === 'add') {
		foreach (array('date','time','ages','artist_id','venue_id','tour_id') as $key) {
			$setting = array('artist_id' => 'artist', 'venue_id' => 'venue', 'tour_id' => 'tour')[$key] ?? $key;
			$gpo['default_' . $setting] = $show['show_' . $key];
		}
		if (($raw['show_venue_id'] ?? '') === 'new') $gpo['default_country'] = $raw['venue_country'];
		if (($raw['show_related'] ?? '') === 'new') {
			$gpo['default_title'] = strip_tags(trim($raw['show_related_title'] ?? $gpo['default_title']));
			$gpo['related_date'] = $raw['show_related_date'] ?? $gpo['related_date'];
		}
		update_option('gigpress_settings', $gpo);
	}
	/* Preserve output for established handler callers, while returning machine-readable success. */
	gigpress_show_outcome_notice($outcome);
	$_POST = array();
	return $outcome;
}

function gigpress_show_outcome_notice($outcome) {
	if ($outcome['status'] === 'saved') {
		echo '<div id="message" class="notice notice-success" role="status" tabindex="-1"><p>' . esc_html($outcome['mode'] === 'add'
			? __('Your show was successfully added. Add another show below.', 'gigpress') : __('Your show was successfully updated.', 'gigpress')) . ' ';
		echo '<a href="' . esc_url(admin_url('admin.php?page=gigpress/gigpress.php&gpaction=edit&show_id=' . $outcome['show_id'])) . '">' . esc_html__('Edit saved show', 'gigpress') . '</a> | ';
		echo '<a href="' . esc_url(admin_url('admin.php?page=gigpress-shows')) . '">' . esc_html__('View list', 'gigpress') . '</a></p></div>';
		if (!empty($outcome['related_post_draft'])) echo '<div class="notice notice-info"><p>' . esc_html__('The related post was saved as a draft. An authorized publisher can review and publish it in Posts.', 'gigpress') . '</p></div>';
		return;
	}
	echo '<div id="gigpress-errors" class="notice notice-error" role="alert" tabindex="-1"><p>' . esc_html__('The show has not been saved. Correct the fields below or retry after the problem is resolved.', 'gigpress') . '</p>';
	if ($outcome['field_errors']) {
		echo '<ul>';
		$targets = array('gpaction' => 'show_form', 'show_id' => 'show_form', 'gp_yy' => 'show_date', 'gp_mm' => 'show_date', 'gp_dd' => 'show_date',
			'exp_yy' => 'show_end_date', 'exp_mm' => 'show_end_date', 'exp_dd' => 'show_end_date', 'created_artist_id' => 'show_artist_id',
			'created_venue_id' => 'show_venue_id', 'created_tour_id' => 'show_tour_id', 'created_post_id' => 'show_related');
		foreach ($outcome['field_errors'] as $field => $error) echo '<li><a href="#' . esc_attr($targets[$field] ?? $field) . '">' . esc_html($error) . '</a></li>';
		echo '</ul>';
	}
	foreach ($outcome['system_errors'] as $error) echo '<p>' . esc_html($error) . '</p>';
	echo '<p><a href="' . esc_url(admin_url('admin.php?page=gigpress-shows')) . '">' . esc_html__('View list', 'gigpress') . '</a></p></div>';
}

function gigpress_add_show() { return gigpress_show_save('add'); }
function gigpress_update_show() { return gigpress_show_save('update'); }


function gigpress_prepare_venue_fields() {

	$venue = array(
		'venue_name' => gigpress_db_in($_POST['venue_name']),
		'venue_address' => gigpress_db_in($_POST['venue_address'] ?? null),
		'venue_city' => gigpress_db_in($_POST['venue_city']),		
		'venue_state' => gigpress_db_in($_POST['venue_state'] ?? null),
		'venue_postal_code' => gigpress_db_in($_POST['venue_postal_code'] ?? null),
		'venue_country' => gigpress_db_in($_POST['venue_country']),
		'venue_url' => gigpress_db_in($_POST['venue_url'] ?? null, FALSE),
		'venue_phone' => gigpress_db_in($_POST['venue_phone'] ?? null)
	);
	return $venue;

}


function gigpress_error_checking($context) {
	
	$errors = array();
	
	switch($context) {
		case 'show':
			return gigpress_show_validate(gigpress_show_raw_state(), ($_POST['gpaction'] ?? 'add') === 'update' ? 'update' : 'add');
		case 'artist':
			if(empty($_POST['artist_name']))
				$errors['artist_name'] = __("You must enter an artist name.", "gigpress");
			break;
		case 'tour':
			if(empty($_POST['tour_name']))
				$errors['tour_name'] = __("You must enter a tour name.", "gigpress");
			break;	
		case 'venue':
			if(empty($_POST['venue_name']))
				$errors['venue_name'] = __("You must enter a venue name.", "gigpress");
			if(empty($_POST['venue_city']))
				$errors['venue_city'] = __("You must enter a city.", "gigpress");
			break;
	}

	return $errors;
}


// HANDLER: DELETE A SHOW
// ======================


/* List state is shared by the renderer and the owned confirmation return path. */
function gigpress_list_positive_id($value) {
	return (is_int($value) || is_string($value)) && preg_match('/\A[1-9][0-9]*\z/', (string) $value)
		&& strlen((string) $value) <= 18 ? (int) $value : false;
}

function gigpress_list_state($request, $persist = false, &$invalid = array()) {
	$user = get_current_user_id();
	$defaults = array('scope' => get_user_meta($user, 'gigpress_scope', true), 'limit' => get_user_meta($user, 'gigpress_limit', true),
		'artist_id' => -1, 'tour_id' => -1, 'venue_id' => -1, 'sort' => 'asc', 'gp-page' => 1);
	if (!in_array($defaults['scope'], array('upcoming', 'past', 'all'), true)) $defaults['scope'] = 'upcoming';
	$sizes = array(10, 25, 50, 100, 150, 200, 250, 300);
	if (!gigpress_list_positive_id($defaults['limit']) || !in_array((int) $defaults['limit'], $sizes, true)) $defaults['limit'] = 25;
	$defaults['limit'] = (int) $defaults['limit'];
	$state = $defaults;
	foreach ($defaults as $key => $default) {
		if (!array_key_exists($key, $request)) continue;
		$value = $request[$key];
		$valid = false;
		if ($key === 'scope') $valid = is_string($value) && in_array($value, array('upcoming', 'past', 'all'), true);
		elseif ($key === 'sort') $valid = is_string($value) && in_array($value, array('asc', 'desc'), true);
		elseif (in_array($key, array('artist_id', 'venue_id', 'tour_id'), true)) {
			$valid = $value === -1 || $value === '-1' || gigpress_list_positive_id($value) !== false;
			if ($valid) $value = (int) $value;
		} else {
			$valid = gigpress_list_positive_id($value) !== false;
			if ($valid) $value = (int) $value;
			if ($key === 'limit') $valid = $valid && in_array($value, $sizes, true);
		}
		if ($valid) $state[$key] = $value;
		else $invalid[] = $key;
	}
	if (($request['reset_filters'] ?? null) === '1') {
		foreach (array('artist_id', 'tour_id', 'venue_id') as $key) $state[$key] = -1;
		$state['gp-page'] = 1;
	}
	if (($request['reset_filters'] ?? null) !== '1' && array_key_exists('view_show_id', $request)) {
		$id = gigpress_list_positive_id($request['view_show_id']);
		if ($id) {
			$state['view_show_id'] = $id; $state['scope'] = 'all'; $state['gp-page'] = 1;
			foreach (array('artist_id', 'tour_id', 'venue_id') as $key) $state[$key] = -1;
		} else $invalid[] = 'view_show_id';
	}
	if ($persist && !isset($state['view_show_id'])) foreach (array('scope' => 'gigpress_scope', 'limit' => 'gigpress_limit') as $key => $meta) update_user_meta($user, $meta, $state[$key]);
	return $state;
}

function gigpress_list_url($state, $extra = array()) {
	return add_query_arg(array_merge(array('page' => 'gigpress-shows'), $state, $extra), admin_url('admin.php'));
}

function gigpress_list_state_fields($state) {
	foreach ($state as $key => $value) echo '<input type="hidden" name="' . esc_attr($key) . '" value="' . esc_attr($value) . '" />';
}

function gigpress_list_query(&$state) {
	global $wpdb;
	$from = ' FROM ' . GIGPRESS_SHOWS . ' s JOIN ' . GIGPRESS_ARTISTS . ' a ON s.show_artist_id = a.artist_id JOIN ' . GIGPRESS_VENUES . ' v ON s.show_venue_id = v.venue_id LEFT JOIN ' . GIGPRESS_TOURS . ' t ON s.show_tour_id = t.tour_id';
	$where = " WHERE s.show_status != 'deleted'";
	if (isset($state['view_show_id'])) $where .= $wpdb->prepare(' AND s.show_id = %d', $state['view_show_id']);
	if ($state['scope'] !== 'all') $where .= $wpdb->prepare(' AND s.show_expire ' . ($state['scope'] === 'past' ? '<' : '>=') . ' %s', GIGPRESS_NOW);
	foreach (array('artist_id' => 'show_artist_id', 'venue_id' => 'show_venue_id', 'tour_id' => 'show_tour_id') as $key => $column)
		if ($state[$key] !== -1) $where .= $wpdb->prepare(' AND s.' . $column . ' = %d', $state[$key]);
	$count = (int) $wpdb->get_var('SELECT COUNT(*)' . $from . $where);
	$pages = max(1, (int) ceil($count / $state['limit']));
	$state['gp-page'] = min($pages, max(1, $state['gp-page']));
	$offset = ($state['gp-page'] - 1) * $state['limit'];
	$sort = $state['sort'] === 'desc' ? 'DESC' : 'ASC';
	$rows = $wpdb->get_results('SELECT *' . $from . $where . ' ORDER BY s.show_date ' . $sort . ', s.show_expire ' . $sort . ', s.show_time ' . $sort . ', s.show_id ' . $sort . $wpdb->prepare(' LIMIT %d OFFSET %d', $state['limit'], $offset));
	return array('rows' => $rows, 'count' => $count, 'total_pages' => $pages, 'offset' => $offset, 'records_per_page' => $state['limit']);
}

function gigpress_trash_selection($request, $preview = false) {
	if ($preview && array_key_exists('trash_single_id', $request)) {
		$id = gigpress_list_positive_id($request['trash_single_id']);
		return $id === false ? false : array($id);
	}
	$values = $request['show_id'] ?? array();
	if (!is_array($values) || array_keys($values) !== range(0, count($values) - 1)) return $values === array() ? array() : false;
	$ids = array();
	foreach ($values as $value) {
		$id = gigpress_list_positive_id($value);
		if ($id === false) return false;
		if (!in_array($id, $ids, true)) $ids[] = $id;
	}
	return $ids;
}

function gigpress_trash_row($id) {
	global $wpdb;
	return $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . GIGPRESS_SHOWS . ' WHERE show_id = %d', $id), ARRAY_A);
}

// Keep one non-autoloaded record per trashed show. A later trash gets a different review token.
function gigpress_save_show_undo(int $id, string $status, string $token): bool {
	$key = gigpress_show_undo_key($id);
	$undo = array('owner' => get_current_user_id(), 'token' => $token, 'status' => $status);
	return update_option($key, $undo, false) && get_option($key) === $undo;
}

function gigpress_trash_identity($id, $row) {
	global $wpdb;
	if (!$row) return sprintf(__('Show #%d (no longer available)', 'gigpress'), $id);
	$artist = $wpdb->get_var($wpdb->prepare('SELECT artist_name FROM ' . GIGPRESS_ARTISTS . ' WHERE artist_id = %d', $row['show_artist_id']));
	$venue = $wpdb->get_var($wpdb->prepare('SELECT venue_name FROM ' . GIGPRESS_VENUES . ' WHERE venue_id = %d', $row['show_venue_id']));
	return sprintf(__('Show #%1$d — %2$s — %3$s — %4$s', 'gigpress'), $id, $row['show_date'], $artist, $venue);
}

function gigpress_trash_blocked($state, $message) {
	echo '<div class="notice notice-error" role="alert"><p>' . esc_html($message) . ' <a href="' . esc_url(gigpress_list_url($state)) . '">' . esc_html__('View list and reselect shows', 'gigpress') . '</a></p></div>';
	return array('status' => 'blocked', 'state' => $state, 'changed_ids' => array());
}

function gigpress_trash_preview_markup($intent, $token) {
	echo '<div class="wrap gigpress"><h2>' . esc_html__('Review shows to move to trash', 'gigpress') . '</h2><p>' . esc_html(sprintf(__('%d selected show(s). Confirm to move these shows to trash, or Cancel to keep them.', 'gigpress'), count($intent['ids']))) . '</p><ul>';
	foreach ($intent['ids'] as $id) echo '<li>' . esc_html($intent['identities'][$id]) . '</li>';
	echo '</ul><form method="post" action="' . esc_url(gigpress_list_url($intent['state'])) . '"><input type="hidden" name="gpaction" value="delete" /><input type="hidden" name="trash_token" value="' . esc_attr($token) . '" />';
	gigpress_list_state_fields($intent['state']);
	foreach ($intent['ids'] as $id) echo '<input type="hidden" name="show_id[]" value="' . esc_attr($id) . '" />';
	wp_nonce_field('gigpress-trash-confirm-' . $token);
	wp_nonce_field('gigpress-trash-cancel-' . $token, 'trash_cancel_nonce', false);
	echo '<button type="submit" name="trash_stage" value="confirm" class="button button-primary">' . esc_html__('Confirm', 'gigpress') . '</button> <button type="submit" name="trash_stage" value="cancel" class="button">' . esc_html__('Cancel', 'gigpress') . '</button></form></div>';
}

function gigpress_delete_show() {
	return gigpress_with_data_lock('gigpress_trash_show_operation', 'gigpress_data_busy_notice');
}

function gigpress_trash_show_operation() {
	global $wpdb, $gpo;
	$post = wp_unslash($_POST);
	$state = gigpress_list_state($post);
	$stage = $post['trash_stage'] ?? null;
	if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || ($post['gpaction'] ?? null) !== 'delete'
		|| !in_array($stage, array('preview', 'confirm', 'cancel'), true)) return gigpress_trash_blocked($state, __('Open the show list and review your selection before confirming trash.', 'gigpress'));
	if (!current_user_can($gpo['user_level'] ?? 'activate_plugins')) return gigpress_trash_blocked($state, __('Your account cannot change shows. Ask a site administrator for access.', 'gigpress'));
	$token = $post['trash_token'] ?? '';
	if (!is_string($token) || ($stage !== 'preview' && !preg_match('/\A[A-Za-z0-9]{40}\z/', $token))) return gigpress_trash_blocked($state, __('This confirmation is invalid or expired. Review the shows again.', 'gigpress'));
	$nonce = $stage === 'cancel' ? ($post['trash_cancel_nonce'] ?? ($post['_wpnonce'] ?? '')) : ($post['_wpnonce'] ?? '');
	$action = $stage === 'preview' ? 'gigpress-action' : 'gigpress-trash-' . $stage . '-' . $token;
	if (!is_string($nonce) || !wp_verify_nonce($nonce, $action)) return gigpress_trash_blocked($state, __('The security check failed. Review the shows again and retry.', 'gigpress'));
	if (!gigpress_require_database_ready()) return gigpress_trash_blocked($state, __('Show changes are paused. Ask a site administrator to resolve the database condition, then retry from the list.', 'gigpress'));
	$ids = gigpress_trash_selection($post, $stage === 'preview');
	if ($ids === false || !$ids) return gigpress_trash_blocked($state, __('Select shows using the list checkboxes or a row Trash button, then retry.', 'gigpress'));
	if ($stage === 'preview') {
		gigpress_list_query($state);
		$intent = array('owner' => get_current_user_id(), 'expires' => time() + 900, 'ids' => $ids, 'state' => $state, 'rows' => array(), 'identities' => array());
		foreach ($ids as $id) {
			$intent['rows'][$id] = gigpress_trash_row($id);
			$intent['identities'][$id] = gigpress_trash_identity($id, $intent['rows'][$id]);
		}
		$token = wp_generate_password(40, false, false);
		if (!set_transient(gigpress_trash_intent_key($token), $intent, 900)) return gigpress_trash_blocked($state, __('The confirmation could not be saved. Reselect the shows and retry.', 'gigpress'));
		gigpress_trash_preview_markup($intent, $token);
		return array('status' => 'preview', 'ids' => $ids, 'state' => $state, 'changed_ids' => array());
	}
	$key = gigpress_trash_intent_key($token);
	$intent = get_transient($key);
	if (!is_array($intent) || ($intent['owner'] ?? null) !== get_current_user_id() || ($intent['expires'] ?? 0) <= time() || ($intent['ids'] ?? null) !== $ids)
		return gigpress_trash_blocked($state, __('This confirmation is invalid, expired or already used. Review the shows again.', 'gigpress'));
	$state = $intent['state'];
	// Unique option acquisition serializes consumption even with an external transient cache.
	$claim = 'gigpress_trash_claim_' . $token;
	if (!add_option($claim, time(), '', false)) return gigpress_trash_blocked($state, __('This confirmation is already being processed. Return to the list.', 'gigpress'));
	try {
		if (get_transient($key) !== $intent || !delete_transient($key)) return gigpress_trash_blocked($state, __('This confirmation is already used. Review the shows again.', 'gigpress'));
		if ($stage === 'cancel') {
			gigpress_list_query($state);
			echo '<div class="notice notice-info" role="status"><p>' . esc_html__('Canceled. No shows were changed.', 'gigpress') . ' <a href="' . esc_url(gigpress_list_url($state)) . '">' . esc_html__('View list', 'gigpress') . '</a></p></div>';
			return array('status' => 'canceled', 'state' => $state, 'changed_ids' => array());
		}
		$changed = array(); $results = array();
		foreach ($ids as $id) {
			$row = gigpress_trash_row($id);
			if (!$row) { $result = 'missing'; $reason = __('This show no longer exists. Return to the list to reselect.', 'gigpress'); }
			elseif ($row['show_status'] === 'deleted') { $result = 'already_trashed'; $reason = __('This show is already in trash; it was not changed.', 'gigpress'); }
			elseif (!in_array($row['show_status'], array('active', 'soldout', 'cancelled'), true)) { $result = 'stale'; $reason = __('This show cannot be moved to trash in its current status. Open it and review the details.', 'gigpress'); }
			elseif ($row !== $intent['rows'][$id]) { $result = 'stale'; $reason = __('This show changed since review. Open it and review the current details before retrying.', 'gigpress'); }
			elseif (!gigpress_save_show_undo($id, $row['show_status'], $token)) { $result = 'failed'; $reason = __('The original show status could not be saved. The show was left unchanged.', 'gigpress'); }
			else {
				$write = $wpdb->update(GIGPRESS_SHOWS, array('show_status' => 'deleted'), $row, array('%s'));
				if ($write !== 1) delete_option(gigpress_show_undo_key($id));
				$expected = $row; $expected['show_status'] = 'deleted';
				if ($write === 1 && gigpress_trash_row($id) === $expected) { $result = 'changed'; $reason = __('Moved to trash.', 'gigpress'); $changed[] = $id; }
				elseif ($write === 0) { $result = 'stale'; $reason = __('This show did not match the reviewed state when the change was attempted. Review it again before retrying.', 'gigpress'); }
				else { $result = 'failed'; $reason = __('The change could not be verified. Return to the list, check this show and retry.', 'gigpress'); }
			}
			$results[] = array('show_id' => $id, 'result' => $result, 'reason' => $reason, 'identity' => $intent['identities'][$id]);
		}
		// Recount after writes so every result/Undo link returns to an existing page.
		gigpress_list_query($state);
		foreach ($results as &$item) {
			$available = gigpress_trash_row($item['show_id']);
			$editable = $available && $available['show_status'] !== 'deleted';
			$item['url'] = gigpress_list_url($state, $editable ? array('page' => 'gigpress/gigpress.php', 'gpaction' => 'edit', 'show_id' => $item['show_id']) : array());
			$item['link_text'] = $editable ? __('Edit show and review details', 'gigpress') : __('View list and reselect shows', 'gigpress');
		}
		unset($item);
		echo '<div class="notice ' . (count($changed) === count($ids) ? 'notice-success' : 'notice-warning') . '" role="status"><p>' . esc_html(sprintf(__('%1$d shows moved to trash; %2$d could not be changed.', 'gigpress'), count($changed), count($ids) - count($changed))) . ' ';
		if ($changed) echo '<a href="' . esc_url(wp_nonce_url(gigpress_list_url($state, array('gpaction' => 'undo', 'show_id' => implode(',', $changed), 'undo_token' => $token)), 'gigpress-action')) . '">' . esc_html__('Undo', 'gigpress') . '</a> ';
		echo '<a href="' . esc_url(gigpress_list_url($state)) . '">' . esc_html__('View list', 'gigpress') . '</a></p><ul>';
		foreach ($results as $item) echo '<li>' . esc_html($item['identity'] . ': ' . $item['reason']) . ' <a href="' . esc_url($item['url']) . '">' . esc_html($item['link_text']) . '</a></li>';
		echo '</ul></div>';
		return array('status' => 'completed', 'state' => $state, 'changed_ids' => $changed, 'results' => $results);
	} finally { delete_option($claim); }
}


// HANDLER: ADD A VENUE
// ===================


function gigpress_add_venue() {

	global $wpdb, $gpo;	
	$errors = array();
	$wpdb->show_errors();
	
	check_admin_referer('gigpress-action');
	if (!gigpress_require_database_ready()) return false;
	
	$errors = gigpress_error_checking('venue');
	
	if($errors) {
		echo('<div id="message" class="error fade">');
		foreach($errors as $error)
			echo("<p>".$error."</p>");
		echo("</div>");
		
		return $errors;
		
	} else {
	
		// Looks like we're all here, so let's add to the DB
		$venue = gigpress_prepare_venue_fields();
		$format = array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s');
		$addvenue = $wpdb->insert(GIGPRESS_VENUES, $venue, $format);
		
		$gpo['default_country'] = $venue['venue_country'];
		update_option('gigpress_settings', $gpo);
		
		// Was the query successful?
		if($addvenue != FALSE) { ?>
			<div id="message" class="updated fade"><p><?php echo wptexturize($venue['venue_name']) .' '. __("was successfully added to the database.", "gigpress"); ?></p></div>
	<?php } elseif($addvenue === FALSE) { ?>
			<div id="message" class="error fade"><p><?php _e("Something ain't right - try again?", "gigpress"); ?></p></div>
	<?php }
		unset($venue);
	}
}


// HANDLER: UPDATE A VENUE
// ======================


function gigpress_update_venue() {

	global $wpdb;
	
	$wpdb->show_errors();
	
	check_admin_referer('gigpress-action');
	if (!gigpress_require_database_ready()) return false;
			
	$errors = gigpress_error_checking('venue');
	
	if($errors) {
		echo('<div id="message" class="error fade">');
		foreach($errors as $error)
			echo("<p>".$error."</p>");
		echo("</div>");
		$errors['editing'] = TRUE;
		return $errors;

	} else {
	
		// Looks like we're all here, so let's add to the DB
		$venue = gigpress_prepare_venue_fields();
		$format = array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s');
		$where = array('venue_id' => absint($_POST['venue_id']));
		$where_format = array('%d');
		$updatevenue = $wpdb->update(GIGPRESS_VENUES, $venue, $where, $format, $where_format);
		
		// Was the query successful?
		if($updatevenue != FALSE) { ?>
			<div id="message" class="updated fade"><p><?php echo wptexturize($venue['venue_name']) .' '. __("was successfully updated.", "gigpress"); ?></p></div>
	<?php } elseif($updatevenue === FALSE) { ?>
			<div id="message" class="error fade"><p><?php _e("Something ain't right - try again?", "gigpress"); ?></p></div>
	<?php }
		unset($venue,$where);
	}
}

// HANDLER: DELETE A VENUE
// ======================


function gigpress_delete_venue() {
	return gigpress_permanent_delete('venue');
}


// HANDLER: ADD A TOUR
// ===================


function gigpress_add_tour() {

	global $wpdb;	
	
	$wpdb->show_errors();
	
	check_admin_referer('gigpress-action');
	if (!gigpress_require_database_ready()) return false;
	
	$errors = gigpress_error_checking('tour');
	
	if($errors) {
		echo('<div id="message" class="error fade">');
		foreach($errors as $error)
			echo("<p>".$error."</p>");
		echo("</div>");
		
		return $errors;
		
	} else {
	
		// Looks like we're all here, so let's add to the DB
		
		$tour = array('tour_name' => gigpress_db_in($_POST['tour_name']));
		$addtour = $wpdb->insert(GIGPRESS_TOURS, $tour, array('%s','%d'));
		
		// Was the query successful?
		if($addtour != FALSE) { ?>
			<div id="message" class="updated fade"><p><?php echo wptexturize($tour['tour_name']) .' '. __("was successfully added to the database.", "gigpress"); ?></p></div>
	<?php } elseif($addtour === FALSE) { ?>
			<div id="message" class="error fade"><p><?php _e("Something ain't right - try again?", "gigpress"); ?></p></div>
	<?php }
		unset($tour);
	}
}


// HANDLER: UPDATE A TOUR
// ======================


function gigpress_update_tour() {

	global $wpdb;
	
	$wpdb->show_errors();
	
	check_admin_referer('gigpress-action');
	if (!gigpress_require_database_ready()) return false;
			
	$errors = gigpress_error_checking('tour');
	
	if($errors) {
		echo('<div id="message" class="error fade">');
		foreach($errors as $error)
			echo("<p>".$error."</p>");
		echo("</div>");
		$errors['editing'] = TRUE;
		return $errors;

	} else {
			
		// Looks like we're all here, so let's update the DB
		$tour = array( 'tour_name' => gigpress_db_in($_POST['tour_name']) );
		$where = array('tour_id' => absint($_POST['tour_id']));	
		$updatetour = $wpdb->update(GIGPRESS_TOURS, $tour, $where, array('%s'), array('%d'));
		
		// Was the query successful?
		if($updatetour != FALSE) { ?>
			<div id="message" class="updated fade"><p><?php _e("Tour name successfully changed to", "gigpress"); echo ': ' . wptexturize($tour['tour_name']); ?></p></div>
	<?php } elseif($updatetour === FALSE) { ?>
			<div id="message" class="error fade"><p><?php _e("Something ain't right - try again?", "gigpress"); ?></p></div>
	<?php }
		unset($tour, $where);
	}
}


// HANDLER: DELETE A TOUR
// ======================


function gigpress_delete_tour() {
	return gigpress_with_data_lock('gigpress_trash_tour_operation', 'gigpress_data_busy_notice');
}

function gigpress_trash_tour_operation() {

	global $wpdb;
	$tour_id = absint($_GET['tour_id']);
	$undo = wp_nonce_url(admin_url('admin.php?page=gigpress-tours&amp;gpaction=undo&amp;tour_id='.$tour_id), 'gigpress-action');
	
	$wpdb->show_errors();
	
	// Check the nonce
	check_admin_referer('gigpress-action');
	if (!gigpress_require_database_ready()) return false;
	$show_ids = array_map('absint', (array) $wpdb->get_col($wpdb->prepare('SELECT show_id FROM ' . GIGPRESS_SHOWS . ' WHERE show_tour_id = %d', $tour_id)));
	$restore_map = get_option('gigpress_tour_restore_map', array());
	$restore_map = is_array($restore_map) ? $restore_map : array();
	if (!isset($restore_map[$tour_id]) || !is_array($restore_map[$tour_id])) $restore_map[$tour_id] = array();
	$map_changed = false;
	foreach ($show_ids as $show_id) {
		if ($show_id > 0 && (!isset($restore_map[$tour_id][$show_id]) || (int) $restore_map[$tour_id][$show_id] !== $tour_id)) {
			$restore_map[$tour_id][$show_id] = $tour_id;
			$map_changed = true;
		}
	}
	if ($map_changed) {
		update_option('gigpress_tour_restore_map', $restore_map);
		$stored_map = get_option('gigpress_tour_restore_map', array());
		if (!is_array($stored_map) || $stored_map !== $restore_map) {
			echo '<div id="message" class="error fade"><p>' . esc_html(__('We could not safely record the shows needed for this tour undo.', 'gigpress')) . '</p></div>';
			return false;
		}
	}
	
	// Delete the tour
	$where = array('tour_id' => $tour_id);
	$trashtour = $wpdb->update(GIGPRESS_TOURS, array('tour_status' => 'deleted'), $where, array('%s'), array('%s'));
	unset($where);
		
	if($trashtour != FALSE) {
		// Detach only this tour's recorded shows; other pending undo markers stay intact.
		$where = array('show_tour_id' => $tour_id);
		$restore = $wpdb->update(GIGPRESS_SHOWS, array('show_tour_id' => 0, 'show_tour_restore' => 1), $where, array('%d','%d'), array('%d'));
		unset($where);
		?>
		
		<div id="message" class="updated fade"><p><?php _e("Tour successfully deleted.", "gigpress"); ?> <small>(<a href="<?php echo $undo; ?>"><?php _e("Undo", "gigpress"); ?></a>)</small></p></div>
		
	<?php } elseif($trashtour === FALSE) { ?>
		
		<div id="message" class="error fade"><p><?php _e("We ran into some trouble deleting the tour. Sorry.", "gigpress"); ?></p></div>				
	<?php }
}



// HANDLER: ADD AN ARTIST
// ===================


function gigpress_add_artist() {

	global $wpdb;	
	
	$wpdb->show_errors();

	check_admin_referer('gigpress-action');
	if (!gigpress_require_database_ready()) return false;
	
	$errors = gigpress_error_checking('artist');
	
	if($errors) {
		echo('<div id="message" class="error fade">');
		foreach($errors as $error)
			echo("<p>".$error."</p>");
		echo("</div>");
		
		return $errors;
		
	} else {
		
		$alpha = preg_replace("/^the /uix", "", strtolower($_POST['artist_name']));
		$artist = array(
			'artist_name' => gigpress_db_in($_POST['artist_name']),
			'artist_alpha' => gigpress_db_in($alpha),
			'artist_url' => gigpress_db_in($_POST['artist_url'], FALSE)
		);
		$format = array('%s', '%s', '%s');
		$addartist = $wpdb->insert(GIGPRESS_ARTISTS, $artist, $format);
		
		// Was the query successful?
		if($addartist != FALSE) { ?>
			<div id="message" class="updated fade"><p><?php echo wptexturize($artist['artist_name']) .' '. __("was successfully added to the database.", "gigpress"); ?></p></div>
	<?php } elseif($addartist === FALSE) { ?>
			<div id="message" class="error fade"><p><?php _e("Something ain't right - try again?", "gigpress"); ?></p></div>
	<?php }
		unset($artist);
	}
}


// HANDLER: UPDATE AN ARTIST
// ======================


function gigpress_update_artist() {

	global $wpdb;
	
	$wpdb->show_errors();
	
	check_admin_referer('gigpress-action');
	if (!gigpress_require_database_ready()) return false;
			
	$errors = gigpress_error_checking('artist');
	
	if($errors) {
		echo('<div id="message" class="error fade">');
		foreach($errors as $error)
			echo("<p>".$error."</p>");
		echo("</div>");
		$errors['editing'] = TRUE;
		return $errors;

	} else {

		$alpha = preg_replace("/^the /uix", "", strtolower($_POST['artist_name']));
		$artist = array(
			'artist_name' => gigpress_db_in($_POST['artist_name']),
			'artist_alpha' => gigpress_db_in($alpha),
			'artist_url' => gigpress_db_in($_POST['artist_url'], FALSE)
		);
		$format = array('%s', '%s', '%s');
		$where = array('artist_id' => absint($_POST['artist_id']));
		$updateartist = $wpdb->update(GIGPRESS_ARTISTS, $artist, $where, $format, array('%d'));
		
		// Was the query successful?
		if($updateartist != FALSE) { ?>
			<div id="message" class="updated fade"><p><?php echo wptexturize($artist['artist_name']) .' '. __("successfully updated.", "gigpress"); ?></p></div>
	<?php } elseif($updateartist === FALSE) { ?>
			<div id="message" class="error fade"><p><?php _e("Something ain't right - try again?", "gigpress"); ?></p></div>
	<?php }
		unset($artist, $where);
	}
}


// HANDLER: DELETE AN ARTIST
// ======================


function gigpress_delete_artist() {
	return gigpress_permanent_delete('artist');
}



// HANDLER: UNDO DELETING SOMETHING
// ======================

function gigpress_tour_restore_should_fail($point) {
	return (bool) apply_filters('gigpress_tour_restore_failure_point', false, $point);
}

function gigpress_undo($type) {
	return gigpress_with_data_lock(function () use ($type) { return gigpress_undo_operation($type); }, 'gigpress_data_busy_notice');
}

function gigpress_undo_operation($type) {

	global $wpdb;
	$wpdb->show_errors();
	
	check_admin_referer('gigpress-action');
	if (!gigpress_require_database_ready()) return false;
	
	if ($type === 'show') {
		global $gpo;
		$state = gigpress_list_state(wp_unslash($_GET));
		if (!current_user_can($gpo['user_level'] ?? 'activate_plugins')) return gigpress_trash_blocked($state, __('Your account cannot restore shows. Ask a site administrator for access.', 'gigpress'));
		$value = $_REQUEST['show_id'] ?? '';
		$ids = is_string($value) ? gigpress_trash_selection(array('show_id' => explode(',', $value))) : false;
		if (!$ids) return gigpress_trash_blocked($state, __('The restore selection is invalid. Return to the list and retry.', 'gigpress'));
		$token = $_REQUEST['undo_token'] ?? '';
		if (!is_string($token) || !preg_match('/\A[A-Za-z0-9]{40}\z/', $token)) return gigpress_trash_blocked($state, __('This Undo link cannot verify the original show status. No shows were restored.', 'gigpress'));
		$restored = 0; $skipped = 0;
		foreach ($ids as $id) {
			$row = gigpress_trash_row($id);
			if (!$row || $row['show_status'] !== 'deleted') { $skipped++; continue; }
			$key = gigpress_show_undo_key($id);
			$undo = get_option($key);
			if (!is_array($undo) || ($undo['owner'] ?? null) !== get_current_user_id() || ($undo['token'] ?? null) !== $token
				|| !in_array($undo['status'] ?? null, array('active', 'soldout', 'cancelled'), true)) { $skipped++; continue; }
			$write = $wpdb->update(GIGPRESS_SHOWS, array('show_status' => $undo['status']), array('show_id' => $id, 'show_status' => 'deleted'), array('%s'), array('%d', '%s'));
			$expected = $row; $expected['show_status'] = $undo['status'];
			if ($write === 1 && gigpress_trash_row($id) === $expected) {
				delete_option($key);
				$restored++;
			}
			else $skipped++;
		}
		gigpress_list_query($state);
		echo '<div class="notice notice-info" role="status"><p>' . esc_html(sprintf(__('%1$d shows restored; %2$d were already restored, missing or could not be changed.', 'gigpress'), $restored, $skipped)) . ' <a href="' . esc_url(gigpress_list_url($state)) . '">' . esc_html__('View list', 'gigpress') . '</a></p></div>';
		return array('status' => 'restored', 'restored' => $restored, 'skipped' => $skipped, 'state' => $state);
	}
	
	if($type == "tour") {
		$tour_id = absint($_GET['tour_id']);
		$restore_map = get_option('gigpress_tour_restore_map', array());
		$restore_map = is_array($restore_map) ? $restore_map : array();
		$owned_shows = isset($restore_map[$tour_id]) && is_array($restore_map[$tour_id]) ? $restore_map[$tour_id] : array();
		$pending_shows = $owned_shows;
		$restored = 0;
		$skipped = 0;

		// Restore the tour before touching its detached shows. A failed tour update
		// leaves the complete ownership record available for a safe retry.
		$where = array('tour_id' => $tour_id);
		$undo = gigpress_tour_restore_should_fail('before_tour_restore') ? false : $wpdb->update(GIGPRESS_TOURS, array('tour_status' => 'active'), $where, array('%s'), array('%d'));
		unset($where);
		$tour_restored = $undo !== false && $wpdb->get_var($wpdb->prepare('SELECT tour_status FROM ' . GIGPRESS_TOURS . ' WHERE tour_id = %d', $tour_id)) === 'active';
		if (!$tour_restored) { ?>
			<div id="message" class="error fade"><p><?php _e("We ran into some trouble restoring the tour. The affected shows remain queued for retry.", "gigpress"); ?></p></div>
		<?php return false;
		}

		foreach ($owned_shows as $show_id => $source_tour_id) {
			$show_id = absint($show_id);
			if ($show_id <= 0 || (int) $source_tour_id !== $tour_id) {
				$skipped++;
				continue;
			}
			$restore = gigpress_tour_restore_should_fail('before_show_restore') ? false : $wpdb->update(
				GIGPRESS_SHOWS,
				array('show_tour_id' => $tour_id, 'show_tour_restore' => 0),
				array('show_id' => $show_id, 'show_tour_id' => 0, 'show_tour_restore' => 1),
				array('%d', '%d'),
				array('%d', '%d', '%d')
			);
			$current = $wpdb->get_row($wpdb->prepare('SELECT show_tour_id, show_tour_restore FROM ' . GIGPRESS_SHOWS . ' WHERE show_id = %d', $show_id), ARRAY_A);
			if ($restore !== false && $current && (int) $current['show_tour_id'] === $tour_id && (int) $current['show_tour_restore'] === 0) {
				unset($pending_shows[$show_id]);
				$restored++;
			} elseif (!$current || (int) $current['show_tour_id'] !== 0 || (int) $current['show_tour_restore'] !== 1) {
				// Deleted and deliberately reassigned rows can no longer be restored by this undo.
				unset($pending_shows[$show_id]);
				$skipped++;
			} else {
				// The row remains detached, so keep its recovery mapping for another attempt.
				$skipped++;
			}
		}
		if ($pending_shows) $restore_map[$tour_id] = $pending_shows;
		else unset($restore_map[$tour_id]);
		if ($restore_map) {
			update_option('gigpress_tour_restore_map', $restore_map);
			$map_stored = get_option('gigpress_tour_restore_map', array());
		} else {
			delete_option('gigpress_tour_restore_map');
			$map_stored = get_option('gigpress_tour_restore_map', false);
		}
		if (($restore_map && (!is_array($map_stored) || $map_stored !== $restore_map)) || (!$restore_map && $map_stored !== false)) { ?>
			<div id="message" class="error fade"><p><?php _e("The tour was restored, but its show recovery map could not be updated safely. Please retry.", "gigpress"); ?></p></div>
		<?php return false;
		}

		if($tour_restored) { ?>
			<div id="message" class="updated fade"><p><?php _e("Tour successfully restored from the database.", "gigpress"); echo ' ' . sprintf(__('%d show(s) restored; %d skipped.', 'gigpress'), $restored, $skipped); ?></p></div>
		<?php }
	}
}


// HANDLER: IMPORT FROM CSV
// ========================

function gigpress_import() {
	require_once __DIR__ . '/csv.php';
	return gigpress_csv_import_request();
}


function gigpress_empty_trash() {
	return gigpress_permanent_delete('trash');
}


// MAP TOURS TO ARTISTS
// (useful for some migrations from 1.4.x to 2.0)
// ==============================================

function gigpress_map_tours_to_artists() {
	return array('status' => 'rejected', 'reason' => 'conversion_requires_confirmed_intent');

}
