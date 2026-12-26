<?php

function gigpress_admin_shows() {
	require_once __DIR__ . '/handlers.php';
	global $wpdb;
	$invalid = array();
	$state = gigpress_list_state(wp_unslash($_GET), true, $invalid);
	ob_start();
	$outcome = null;
	if (($_REQUEST['gpaction'] ?? null) === 'permanent-delete' || ($_GET['gpaction'] ?? null) === 'trash') {
		$outcome = gigpress_empty_trash();
		if (($outcome['status'] ?? '') === 'preview') { echo ob_get_clean(); return $outcome; }
		if (isset($outcome['state'])) $state = $outcome['state'];
	}
	if (($_REQUEST['gpaction'] ?? null) === 'delete') {
		$outcome = gigpress_delete_show();
		if (($outcome['status'] ?? '') === 'preview') { echo ob_get_clean(); return $outcome; }
		if (isset($outcome['state'])) $state = $outcome['state'];
	}
	if (($_GET['gpaction'] ?? null) === 'undo') gigpress_undo('show');
	if (($_POST['gpaction'] ?? null) === 'update') gigpress_update_show();
	$feedback = ob_get_clean();
	$data = gigpress_list_query($state);
	$pagination = array('output' => '', 'offset' => $data['offset'], 'records_per_page' => $state['limit'], 'total_pages' => $data['total_pages']);
	if ($data['total_pages'] > 1) {
		// The shared helper reads GET; supply the validated, clamped page during this call.
		$oldGet = $_GET;
		$oldUri = $_SERVER['REQUEST_URI'] ?? null;
		$_GET = $state;
		$cleanUrl = gigpress_list_url($state);
		$_SERVER['REQUEST_URI'] = wp_parse_url($cleanUrl, PHP_URL_PATH) . '?' . wp_parse_url($cleanUrl, PHP_URL_QUERY);
		$args = array_merge(array('page' => 'gigpress-shows'), $state);
		unset($args['gp-page']);
		try { $built = gigpress_admin_pagination($data['count'], $state['limit'], $args); }
		finally {
			$_GET = $oldGet;
			if ($oldUri === null) unset($_SERVER['REQUEST_URI']); else $_SERVER['REQUEST_URI'] = $oldUri;
		}
		$pagination['output'] = is_array($built) ? $built['output'] : '';
	}
	$reset = gigpress_list_reset($state);
	$resetUrl = gigpress_list_url($reset, array('reset_filters' => '1'));
	?>
	<div class="wrap gigpress gp-admin-shows">

		<h2><?php esc_html_e('Shows', 'gigpress'); ?></h2>
		<?php echo $feedback; ?>
		<?php if (isset($state['view_show_id'])) : ?><div class="notice notice-info"><p><?php echo esc_html(sprintf(__('Showing show #%d.', 'gigpress'), $state['view_show_id'])); ?> <a href="<?php echo esc_url($resetUrl); ?>"><?php esc_html_e('Reset filters to view all shows', 'gigpress'); ?></a></p></div><?php endif; ?>
		<?php if (isset($data['problem'])) : ?>
			<div class="notice notice-warning inline" role="alert"><p><?php
				echo esc_html(match ($data['problem']) {
					'unavailable' => __('A selected artist, tour or venue is unavailable. Remove it or reset the filters.', 'gigpress'),
					'database' => __('Shows could not be loaded. Please try again.', 'gigpress'),
					default => __('Invalid list choices. Check the dates, status and selections. Choose up to 25 names per group.', 'gigpress'),
				});
			?></p></div>
		<?php endif; ?>
		<ul class="subsubsub">
		<?php foreach (array('all' => __('All', 'gigpress'), 'upcoming' => __('Upcoming', 'gigpress'), 'past' => __('Past', 'gigpress')) as $scope => $label) {
			$where = "show_status != 'deleted'";
			if ($scope !== 'all') $where .= $wpdb->prepare(' AND show_expire ' . ($scope === 'past' ? '<' : '>=') . ' %s', GIGPRESS_NOW);
			$count = (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . GIGPRESS_SHOWS . ' WHERE ' . $where);
			$tabState = $state; unset($tabState['view_show_id']);
			echo '<li><a href="' . esc_url(gigpress_list_url($tabState, array('scope' => $scope))) . '"' . ($state['scope'] === $scope ? ' class="current" aria-current="page"' : '') . '>' . esc_html($label) . '</a> <span class="count">(' . esc_html($count) . ')</span>' . ($scope !== 'past' ? ' | ' : '') . '</li>';
		} ?>
		</ul>
		<div class="tablenav gp-list-toolbar">
			<form action="<?php echo esc_url(admin_url('admin.php')); ?>" method="get" class="gp-list-filters">
				<input type="hidden" name="page" value="gigpress-shows" />
				<input type="hidden" name="scope" value="<?php echo esc_attr($state['scope']); ?>" />
				<input type="hidden" name="gp-page" value="1" />
				<?php gigpress_show_filters($state); ?>
				<button type="submit" class="button"><?php esc_html_e('Filter', 'gigpress'); ?></button>
				<a class="button" href="<?php echo esc_url($resetUrl); ?>"><?php esc_html_e('Reset filters', 'gigpress'); ?></a>
			</form>
			<?php echo $pagination['output']; ?><div class="clear"></div>
		</div>
		<form action="<?php echo esc_url(gigpress_list_url($state)); ?>" method="post">
			<?php wp_nonce_field('gigpress-action'); gigpress_list_state_fields($state); ?>
			<input type="hidden" name="gpaction" value="delete" /><input type="hidden" name="trash_stage" value="preview" />
			<p class="gp-match-count"><?php echo esc_html(sprintf(_n('%s matching show', '%s matching shows', $data['count'], 'gigpress'), number_format_i18n($data['count']))); ?></p>
			<table class="widefat gp-shows-list" role="table">
				<?php foreach (array('thead' => 1, 'tfoot' => 2) as $section => $number) : ?>
				<<?php echo $section; ?>><tr>
					<th scope="col" class="column-cb check-column"><input id="cb-select-all-<?php echo $number; ?>" type="checkbox" /><label class="screen-reader-text" for="cb-select-all-<?php echo $number; ?>"><?php esc_html_e('Select all shows on this page', 'gigpress'); ?></label></th>
					<?php foreach (array('Date', 'Artist', 'Venue', 'City', 'Country', 'Tour', 'Actions') as $heading) echo '<th scope="col">' . esc_html__($heading, 'gigpress') . '</th>'; ?>
				</tr></<?php echo $section; ?>>
				<?php endforeach; ?>
				<tbody>
				<?php foreach ((array) $data['rows'] as $show) :
					$showdata = gigpress_prepare($show, 'admin');
					foreach (array('date', 'end_date', 'artist', 'venue', 'city', 'state', 'country', 'tour', 'time', 'price', 'admittance', 'ticket_link', 'external_link', 'ticket_phone', 'notes', 'related_edit') as $key) $showdata[$key] = wp_kses_post($showdata[$key]);
				?>
					<tr class="<?php echo esc_attr('gp-show-row gigpress-' . $showdata['status']); ?>" role="row">
						<th scope="row" class="check-column"><input id="gp-select-show-<?php echo esc_attr($show->show_id); ?>" type="checkbox" name="show_id[]" value="<?php echo esc_attr($show->show_id); ?>" /><label class="screen-reader-text" for="gp-select-show-<?php echo esc_attr($show->show_id); ?>"><?php echo esc_html(sprintf(__('Select show #%d', 'gigpress'), $show->show_id)); ?></label></th>
						<td role="cell"><?php gigpress_list_mobile_label(__('Date', 'gigpress')); ?><span class="gigpress-date"><?php echo $showdata['date']; if ($showdata['end_date']) echo ' - ' . $showdata['end_date']; ?><?php if (in_array($show->show_status, array('cancelled', 'soldout'), true)) echo ' <span class="gp-show-status">' . esc_html($show->show_status === 'cancelled' ? __('Cancelled', 'gigpress') : __('Sold Out', 'gigpress')) . '</span>'; ?></span></td>
						<td role="cell"><?php gigpress_list_mobile_label(__('Artist', 'gigpress')); echo $showdata['artist']; ?></td><td role="cell"><?php gigpress_list_mobile_label(__('Venue', 'gigpress')); echo $showdata['venue']; ?></td>
						<td role="cell"><?php gigpress_list_mobile_label(__('City', 'gigpress')); echo $showdata['city']; if (!empty($showdata['state'])) echo ', ' . $showdata['state']; ?></td>
						<td role="cell"><?php gigpress_list_mobile_label(__('Country', 'gigpress')); echo $showdata['country']; ?></td><td role="cell"><?php gigpress_list_mobile_label(__('Tour', 'gigpress')); echo $showdata['tour']; ?></td>
						<td class="gp-centre gp-row-actions" role="cell">
							<?php gigpress_list_mobile_label(__('Actions', 'gigpress')); foreach (array('edit' => __('Edit', 'gigpress'), 'copy' => __('Copy', 'gigpress')) as $action => $label) echo '<a aria-label="' . esc_attr(sprintf(__('%1$s show #%2$d', 'gigpress'), $label, $show->show_id)) . '" href="' . esc_url(gigpress_list_url($state, array('page' => 'gigpress/gigpress.php', 'gpaction' => $action, 'show_id' => $show->show_id))) . '">' . esc_html($label) . '</a> | '; ?>
							<button type="submit" class="button-link" name="trash_single_id" value="<?php echo esc_attr($show->show_id); ?>" aria-label="<?php echo esc_attr(sprintf(__('Trash show #%d', 'gigpress'), $show->show_id)); ?>"><?php esc_html_e('Trash', 'gigpress'); ?></button>
						</td>
					</tr>
					<tr class="<?php echo esc_attr('gp-show-details alternate gigpress-' . $showdata['status']); ?>" role="row"><td colspan="8" role="cell"><small>
						<?php
						if ($showdata['time']) echo $showdata['time'] . '. ';
						if ($showdata['price']) echo esc_html__('Price', 'gigpress') . ': ' . $showdata['price'] . '. ';
						foreach (array('admittance', 'ticket_link', 'external_link') as $key) if ($showdata[$key]) echo $showdata[$key] . '. ';
						if ($showdata['ticket_phone']) echo esc_html__('Box office', 'gigpress') . ': ' . $showdata['ticket_phone'] . '. ';
						echo $showdata['notes'] . ' ' . $showdata['related_edit']; ?>
					</small></td></tr>
				<?php endforeach; ?>
				<?php if (!$data['rows']) : ?><tr><td colspan="8"><?php esc_html_e('No shows match these filters', 'gigpress'); ?>. <a href="<?php echo esc_url($resetUrl); ?>"><?php esc_html_e('Reset filters', 'gigpress'); ?></a></td></tr><?php endif; ?>
				</tbody>
			</table>
			<div class="tablenav"><div class="alignleft">
				<button type="submit" class="button"><?php esc_html_e('Trash selected shows', 'gigpress'); ?></button>
				<?php
				$trashShows = (int) $wpdb->get_var("SELECT COUNT(*) FROM " . GIGPRESS_SHOWS . " WHERE show_status = 'deleted'");
				$trashTours = (int) $wpdb->get_var("SELECT COUNT(*) FROM " . GIGPRESS_TOURS . " WHERE tour_status = 'deleted'");
				if ($trashShows || $trashTours) echo '<small>' . esc_html(sprintf(__('You have %1$d shows and %2$d tours in your trash.', 'gigpress'), $trashShows, $trashTours)) . '</small>';
				?>
			</div><?php echo $pagination['output']; ?></div>
		</form>
		<?php if ($trashShows || $trashTours) gigpress_permanent_preview_button('trash', 0, $state); ?>
	</div>
	<?php
	return array('status' => 'list', 'state' => $state, 'pagination' => $pagination, 'ids' => array_map(function ($show) { return (int) $show->show_id; }, (array) $data['rows']), 'action_outcome' => $outcome);
}

function gigpress_show_filters(array $state): void {
	$groups = array(
		'artist' => array(__('Artists', 'gigpress'), __('All artists', 'gigpress'), __('Search artists', 'gigpress'), fetch_gigpress_artists()),
		'tour' => array(__('Tours', 'gigpress'), __('All tours', 'gigpress'), __('Search tours', 'gigpress'), fetch_gigpress_tours()),
		'venue' => array(__('Venues', 'gigpress'), __('All venues', 'gigpress'), __('Search venues', 'gigpress'), fetch_gigpress_venues()),
	);
	$statuses = explode(',', $state['gp_status'] ?? '');
	$expanded = false;
	foreach ($groups as $key => $_) {
		if ($state[$key . '_id'] !== -1 || isset($state['gp_find_' . $key])) $expanded = true;
	}
	?>
	<div class="gp-list-dates">
		<div class="gp-filter-field">
			<label for="gp-list-search"><?php esc_html_e('Search shows', 'gigpress'); ?></label>
			<input id="gp-list-search" type="search" name="gp_search" maxlength="200" value="<?php echo esc_attr($state['gp_search'] ?? ''); ?>"
				placeholder="<?php esc_attr_e('Artist, venue, city, tour or #123', 'gigpress'); ?>" />
		</div>
		<?php foreach (array('gp_from' => __('From', 'gigpress'), 'gp_through' => __('Through', 'gigpress')) as $key => $label) : ?>
			<div class="gp-filter-field">
				<label for="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label>
				<input type="date" id="<?php echo esc_attr($key); ?>" name="<?php echo esc_attr($key); ?>"
					value="<?php echo esc_attr($state[$key] ?? ''); ?>" aria-describedby="gp-date-help" />
			</div>
		<?php endforeach; ?>
	</div>
	<p class="description" id="gp-date-help"><?php esc_html_e('Use either date or both. Shows that overlap the range are included.', 'gigpress'); ?></p>
	<fieldset class="gp-list-status">
		<legend><?php esc_html_e('Status', 'gigpress'); ?></legend>
		<?php foreach (gigpress_list_statuses() as $key => $label) : ?>
			<label for="gp-status-<?php echo esc_attr($key); ?>"><input type="checkbox" name="gp_status[]" value="<?php echo esc_attr($key); ?>"
				id="gp-status-<?php echo esc_attr($key); ?>" <?php checked(in_array($key, $statuses, true)); ?>> <?php echo esc_html($label); ?></label>
		<?php endforeach; ?>
		<span class="description"><?php esc_html_e('Leave all unchecked for any status.', 'gigpress'); ?></span>
	</fieldset>
	<details class="gp-list-groups"<?php if ($expanded) echo ' open'; ?>>
		<summary><?php esc_html_e('Artists, tours and venues', 'gigpress'); ?></summary>
		<p class="description"><?php esc_html_e('Choose up to 25 names per group. Shows must match at least one choice in each group you use.', 'gigpress'); ?></p>
		<div class="gp-listing-filters">
			<?php foreach ($groups as $key => $group) {
				$items = array_pop($group);
				gigpress_listing_filter($key, $group, (array) $items, $state[$key . '_id'], $state['gp_find_' . $key] ?? '', true);
			} ?>
		</div>
	</details>
	<?php
	gigpress_list_select('sort', __('Sort order', 'gigpress'), array('asc' => __('Ascending', 'gigpress'), 'desc' => __('Descending', 'gigpress')), $state['sort']);
	gigpress_list_select('limit', __('Shows per page', 'gigpress'), array_combine(GIGPRESS_LIST_SIZES, GIGPRESS_LIST_SIZES), $state['limit']);
}

function gigpress_list_select($key, $label, $options, $value) {
	echo '<div class="gp-filter-field"><label for="gp-list-' . esc_attr($key) . '">' . esc_html($label) . '</label><select id="gp-list-' . esc_attr($key) . '" name="' . esc_attr($key) . '">';
	foreach ($options as $choice => $text) echo '<option value="' . esc_attr($choice) . '"' . selected((string) $value, (string) $choice, false) . '>' . esc_html($text) . '</option>';
	echo '</select></div>';
}

function gigpress_list_mobile_label($label) {
	echo '<span class="gp-mobile-label" aria-hidden="true">' . esc_html($label) . ':</span> ';
}
