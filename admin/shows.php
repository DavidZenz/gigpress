<?php

/** Post navigation keeps unchecked rows meaningful without relying on scripts or putting IDs in URLs. */
function gigpress_shows_load() {
	if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || (!isset($_POST['gp_list']) && !isset($_POST['gp_bulk']) && !isset($_POST['gp_move']) && !isset($_POST['gp_publish']) && !isset($_POST['gp_announce']))) return;
	require_once __DIR__ . '/handlers.php';
	global $gigpress_show_submission;
	$post = wp_unslash($_POST);
	if (array_key_exists('trash_single_id', $post)) $post['gp_action'] = 'trash';
	$gigpress_show_submission = (isset($post['gp_bulk']) || isset($post['gp_move']) || isset($post['gp_publish']) || isset($post['gp_announce'])) ? gigpress_bulk_submit($post)
		: gigpress_list_submit(gigpress_list_state(wp_unslash($_GET)), $post);
	if (!is_wp_error($gigpress_show_submission) && $gigpress_show_submission['kind'] === 'draft-preview') {
		if (headers_sent()) {
			$gigpress_show_submission = new WP_Error('headers', __('A private preview could not be opened. Reload Shows and try again.', 'gigpress'));
			return;
		}
		nocache_headers();
		header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
		header('X-Robots-Tag: noindex, nofollow, noarchive');
		header('Referrer-Policy: no-referrer');
		wp_enqueue_style('gigpress-css', plugins_url('css/gigpress.css', dirname(__DIR__) . '/gigpress.php'));
	}
	if (!is_wp_error($gigpress_show_submission) && $gigpress_show_submission['kind'] === 'navigate') {
		wp_safe_redirect(gigpress_list_url($gigpress_show_submission['state']), 303);
		exit;
	}
}

function gigpress_list_confirm_change(array $change): void {
	$state = $change['state'];
	?>
	<div class="wrap gigpress gp-admin-shows">
		<h1><?php esc_html_e('Clear the selection and change filters?', 'gigpress'); ?></h1>
		<p><?php echo esc_html(sprintf(_n('This will clear %s selected show. No shows will be changed.',
			'This will clear %s selected shows. No shows will be changed.', $change['count'], 'gigpress'), number_format_i18n($change['count']))); ?></p>
		<form method="post" action="<?php echo esc_url(gigpress_list_url($state)); ?>">
			<input type="hidden" name="gp_list" value="1" />
			<?php
			gigpress_list_state_fields($change['target']);
			wp_nonce_field($change['page_action'], 'gp_page_nonce', false);
			wp_nonce_field($change['change_action'], 'gp_change_nonce', false);
			?>
			<input type="hidden" name="gp_complete" value="1" />
			<button class="button button-primary" name="gp_action" value="confirm-filter"><?php esc_html_e('Clear selection and apply', 'gigpress'); ?></button>
			<a class="button" href="<?php echo esc_url(gigpress_list_url($state)); ?>"><?php esc_html_e('Cancel', 'gigpress'); ?></a>
		</form>
	</div>
	<?php
}

/** Native buttons make paging submit the current checks, including from the bottom of a long list. */
function gigpress_shows_pagination(int $current, int $pages): string {
	if ($pages <= 1) return '';
	$numbers = array_unique(array_merge(array(1), range(max(1, $current - 1), min($pages, $current + 1)), array($pages)));
	$html = '<nav class="gp-list-pages" aria-label="' . esc_attr__('Show pages', 'gigpress') . '">';
	$previous = 0;
	foreach ($numbers as $number) {
		if ($number > $previous + 1) $html .= '<span aria-hidden="true">…</span>';
		$label = esc_attr(sprintf(__('Page %d', 'gigpress'), $number));
		if ($number === $current) $html .= '<span class="page-numbers current" aria-current="page">' . (int) $number . '</span>';
		else $html .= '<button class="button page-numbers" name="gp_action" value="page-' . (int) $number . '" aria-label="' . $label . '">' . (int) $number . '</button>';
		$previous = $number;
	}
	return $html . '</nav>';
}

function gigpress_show_scopes(array $state): void {
	global $wpdb;
	?>
	<ul class="subsubsub" aria-label="<?php esc_attr_e('All shows by date', 'gigpress'); ?>">
		<?php foreach (array('all' => __('All', 'gigpress'), 'upcoming' => __('Upcoming', 'gigpress'), 'past' => __('Past', 'gigpress')) as $scope => $label) {
			$where = "show_status != 'deleted'";
			if ($scope !== 'all') $where .= $wpdb->prepare(' AND show_expire ' . ($scope === 'past' ? '<' : '>=') . ' %s', GIGPRESS_NOW);
			$count = (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . GIGPRESS_SHOWS . ' WHERE ' . $where);
			echo '<li><button name="gp_action" value="scope-' . esc_attr($scope) . '" class="button-link"'
				. ($state['scope'] === $scope ? ' aria-current="page"' : '') . '>' . esc_html($label)
				. ' <span class="count">(' . esc_html(number_format_i18n($count)) . ')</span></button></li>';
		} ?>
	</ul>
	<?php
}

function gigpress_admin_shows() {
	require_once __DIR__ . '/handlers.php';
	global $wpdb, $gigpress_show_submission;
	if (is_array($gigpress_show_submission) && $gigpress_show_submission['kind'] === 'draft-preview') {
		gigpress_draft_preview_screen($gigpress_show_submission);
		return array('status' => 'preview');
	}
	if (is_array($gigpress_show_submission) && $gigpress_show_submission['kind'] === 'bulk') {
		if (($gigpress_show_submission['record']['channel'] ?? '') === 'move') gigpress_move_screen($gigpress_show_submission);
		elseif (($gigpress_show_submission['record']['channel'] ?? '') === 'publish') gigpress_publish_screen($gigpress_show_submission['record']);
		elseif (($gigpress_show_submission['record']['channel'] ?? '') === 'announce') gigpress_announcement_screen($gigpress_show_submission);
		else gigpress_bulk_screen($gigpress_show_submission);
		return $gigpress_show_submission;
	}
	if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && ($_GET['gp_announcements'] ?? '') === '1' && gigpress_announcement_allowed()) {
		gigpress_announcement_directory(gigpress_list_state(wp_unslash($_GET)));
		return array('status' => 'announcements');
	}
	$history = match (true) {
		($_GET['gp_publish_history'] ?? '') === '1' && gigpress_can_publish_shows() => 'publish',
		($_GET['gp_move_history'] ?? '') === '1' => 'move',
		($_GET['gp_bulk_history'] ?? '') === '1' => 'edit',
		default => '',
	};
	if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && $history && gigpress_listing_allowed()) {
		gigpress_bulk_history_screen(gigpress_list_state(wp_unslash($_GET)), $history);
		return array('status' => 'history');
	}
	$state = gigpress_list_state(wp_unslash($_GET), true);
	ob_start();
	$outcome = null;
	if (isset($gigpress_show_submission)) {
		if (is_wp_error($gigpress_show_submission)) {
			echo '<div class="notice notice-error inline" role="alert"><p>' . esc_html($gigpress_show_submission->get_error_message()) . '</p></div>';
		} elseif ($gigpress_show_submission['kind'] === 'warning') {
			gigpress_list_confirm_change($gigpress_show_submission);
			echo ob_get_clean();
			return $gigpress_show_submission;
		} elseif ($gigpress_show_submission['kind'] === 'trash') {
			$outcome = gigpress_delete_show($gigpress_show_submission);
		}
	} elseif (($_REQUEST['gpaction'] ?? null) === 'permanent-delete' || ($_GET['gpaction'] ?? null) === 'trash') {
		$outcome = gigpress_empty_trash();
	} elseif (($_REQUEST['gpaction'] ?? null) === 'delete') {
		$outcome = gigpress_delete_show();
	} elseif (($_GET['gpaction'] ?? null) === 'undo') {
		gigpress_undo('show');
	} elseif (($_POST['gpaction'] ?? null) === 'update') {
		gigpress_update_show();
	}
	if (($outcome['status'] ?? '') === 'preview') { echo ob_get_clean(); return $outcome; }
	if (isset($outcome['state'])) $state = $outcome['state'];
	$feedback = ob_get_clean();
	$data = gigpress_list_page($state);
	$pagination = array('output' => gigpress_shows_pagination($state['gp-page'], $data['total_pages']),
		'offset' => $data['offset'], 'records_per_page' => $state['limit'], 'total_pages' => $data['total_pages']);
	$review = isset($state['gp_review']);
	$selected = array_fill_keys($data['selected'], true);
	$resetUrl = gigpress_list_url(gigpress_list_reset($state), array('reset_filters' => '1'));
	?>
	<div class="wrap gigpress gp-admin-shows">
		<h1><?php echo esc_html($review ? __('Selected shows', 'gigpress') : __('Shows', 'gigpress')); ?></h1>
		<?php echo $feedback; ?>
		<p><a href="<?php echo esc_url(gigpress_list_url($state, array('gp_bulk_history' => '1'))); ?>"><?php esc_html_e('Bulk edit history', 'gigpress'); ?></a>
			· <a href="<?php echo esc_url(gigpress_list_url($state, array('gp_move_history' => '1'))); ?>"><?php esc_html_e('Rescheduling history', 'gigpress'); ?></a>
			<?php if (gigpress_can_publish_shows()) : ?>
				· <a href="<?php echo esc_url(gigpress_list_url($state, array('gp_publish_history' => '1'))); ?>"><?php esc_html_e('Publication history', 'gigpress'); ?></a>
				· <a href="<?php echo esc_url(gigpress_list_url($state, array('gp_announcements' => '1'))); ?>"><?php esc_html_e('Pending announcements', 'gigpress'); ?></a>
			<?php endif; ?>
		</p>
		<?php if (isset($state['view_show_id'])) : ?><div class="notice notice-info inline"><p><?php echo esc_html(sprintf(__('Showing show #%d.', 'gigpress'), $state['view_show_id'])); ?></p></div><?php endif; ?>
		<?php if (isset($data['problem'])) : ?>
			<div class="notice notice-warning inline" role="alert"><p><?php
				echo esc_html(match ($data['problem']) {
					'unavailable' => __('A selected artist, tour or venue is unavailable. Remove it or reset the filters.', 'gigpress'),
					'database' => __('Shows could not be loaded. Please try again.', 'gigpress'),
					'expired' => __('This selection expired or is unavailable. Return to Shows to make a new selection.', 'gigpress'),
					default => gigpress_list_filter_problem($state),
				});
			?></p></div>
		<?php endif; ?>
		<?php if (in_array($data['problem'] ?? '', array('database', 'expired'), true)) : ?>
			<a class="button" href="<?php echo esc_url($resetUrl); ?>"><?php esc_html_e('Return to Shows', 'gigpress'); ?></a></div>
			<?php return array('status' => 'blocked', 'state' => $state, 'ids' => array()); ?>
		<?php endif; ?>
		<?php if ($data['removed']) : ?>
			<div class="notice notice-warning inline" role="status"><p><?php esc_html_e('Some selected shows no longer match or are in Trash. They have been excluded. Review your selection before continuing.', 'gigpress'); ?></p></div>
		<?php endif; ?>
		<form id="gp-shows-form" action="<?php echo esc_url(gigpress_list_url($state)); ?>" method="post">
			<input type="hidden" name="gp_list" value="1" />
			<?php wp_nonce_field('gigpress-action', '_wpnonce', false); wp_nonce_field(gigpress_list_page_action($state, $data), 'gp_page_nonce', false); ?>
			<?php if ($review) : ?>
				<button class="button" name="gp_action" value="back"><?php esc_html_e('Back to results', 'gigpress'); ?></button>
			<?php else : ?>
				<div class="gp-list-filters">
					<input type="hidden" name="scope" value="<?php echo esc_attr($state['scope']); ?>" />
					<?php gigpress_show_filters($state); ?>
				</div>
			<?php endif; ?>
			<div class="gp-results-bar">
				<?php if (!$review) gigpress_show_scopes($state); ?>
				<strong class="gp-match-count"><?php echo esc_html(sprintf(_n('%s matching show', '%s matching shows', $data['count'], 'gigpress'), number_format_i18n($data['count']))); ?></strong>
				<?php echo $pagination['output']; ?>
			</div>
			<div class="gp-selection-actions">
				<strong role="status" id="gp-selected-count" data-count="<?php echo (int) count($selected); ?>" data-format="<?php esc_attr_e('%s selected', 'gigpress'); ?>"><?php echo esc_html(sprintf(__('%s selected', 'gigpress'), count($selected))); ?></strong>
				<?php if ($data['rows']) : ?>
					<button class="button" name="gp_action" value="select-page"><?php esc_html_e('Select this page', 'gigpress'); ?></button>
					<button class="button" name="gp_action" value="clear-page"><?php esc_html_e('Clear this page', 'gigpress'); ?></button>
				<?php endif; ?>
				<?php if (!$review) : ?><button class="button" name="gp_action" value="review"><?php esc_html_e('Review selection', 'gigpress'); ?></button><?php endif; ?>
				<button class="button" name="gp_action" value="preview-drafts"><?php esc_html_e('Preview selected drafts', 'gigpress'); ?></button>
				<?php if (gigpress_can_publish_shows()) : ?>
					<button class="button" name="gp_action" value="publish-drafts"><?php esc_html_e('Publish selected drafts', 'gigpress'); ?></button>
					<button class="button" name="gp_action" value="schedule-announcement"><?php esc_html_e('Schedule announcement', 'gigpress'); ?></button>
				<?php endif; ?>
				<button class="button" name="gp_action" value="bulk"><?php esc_html_e('Edit selected shows', 'gigpress'); ?></button>
				<button class="button" name="gp_action" value="move"><?php esc_html_e('Reschedule selected shows', 'gigpress'); ?></button>
				<button class="button-link" name="gp_action" value="clear"><?php esc_html_e('Clear selection', 'gigpress'); ?></button>
			</div>
			<?php if ($data['rows']) : ?>
				<div class="description" id="gp-save-hint">
					<button class="button-link" name="gp_action" value="save"><?php esc_html_e('Save selection', 'gigpress'); ?></button>
					<?php esc_html_e('Save before opening Edit or Copy as draft. Paging and sorting save your checks automatically.', 'gigpress'); ?>
				</div>
			<?php endif; ?>
			<table class="widefat gp-shows-list" role="table">
				<?php foreach (array('thead' => 1, 'tfoot' => 2) as $section => $number) : ?>
				<<?php echo $section; ?>><tr>
					<th scope="col" class="column-cb check-column"><input id="cb-select-all-<?php echo $number; ?>" type="checkbox" class="hide-if-no-js" /><label class="screen-reader-text" for="cb-select-all-<?php echo $number; ?>"><?php esc_html_e('Select all shows on this page', 'gigpress'); ?></label></th>
					<?php foreach (array('Date', 'Artist', 'Venue', 'City', 'Country', 'Tour', 'Actions') as $heading) echo '<th scope="col">' . esc_html__($heading, 'gigpress') . '</th>'; ?>
				</tr></<?php echo $section; ?>>
				<?php endforeach; ?>
				<tbody>
				<?php foreach ((array) $data['rows'] as $show) :
					$showdata = gigpress_prepare($show, 'admin');
					$editable = gigpress_can_change_show((array) $show);
					if ($show->show_related && !current_user_can('edit_post', $show->show_related)) $showdata['related_edit'] = '';
					foreach (array('date', 'end_date', 'artist', 'venue', 'city', 'state', 'country', 'tour', 'time', 'price', 'admittance', 'ticket_link', 'external_link', 'ticket_phone', 'notes', 'related_edit') as $key) $showdata[$key] = wp_kses_post($showdata[$key]);
				?>
					<tr class="<?php echo esc_attr('gp-show-row gigpress-' . $showdata['status']); ?>" role="row">
						<th scope="row" class="check-column"><?php if ($editable) : ?><input id="gp-select-show-<?php echo esc_attr($show->show_id); ?>" type="checkbox" name="show_id[]" value="<?php echo esc_attr($show->show_id); ?>" <?php checked(isset($selected[$show->show_id])); ?> /><label class="screen-reader-text" for="gp-select-show-<?php echo esc_attr($show->show_id); ?>"><?php echo esc_html(sprintf(__('Select show #%d', 'gigpress'), $show->show_id)); ?></label><?php endif; ?></th>
						<td role="cell"><?php gigpress_list_mobile_label(__('Date', 'gigpress')); ?><span class="gigpress-date"><span class="gp-show-number">#<?php echo (int) $show->show_id; ?></span> <?php echo $showdata['date']; if ($showdata['end_date']) echo ' - ' . $showdata['end_date']; ?> <span class="gp-show-publication"><?php echo esc_html(gigpress_publication_label(gigpress_effective_publication((array) $show))); ?></span><?php if (in_array($show->show_status, array('cancelled', 'soldout'), true)) echo ' <span class="gp-show-status">' . esc_html($show->show_status === 'cancelled' ? __('Cancelled', 'gigpress') : __('Sold Out', 'gigpress')) . '</span>'; ?></span></td>
						<td role="cell"><?php gigpress_list_mobile_label(__('Artist', 'gigpress')); echo $showdata['artist']; ?></td><td role="cell"><?php gigpress_list_mobile_label(__('Venue', 'gigpress')); echo $showdata['venue']; ?></td>
						<td role="cell"><?php gigpress_list_mobile_label(__('City', 'gigpress')); echo $showdata['city']; if (!empty($showdata['state'])) echo ', ' . $showdata['state']; ?></td>
						<td role="cell"><?php gigpress_list_mobile_label(__('Country', 'gigpress')); echo $showdata['country']; ?></td><td role="cell"><?php gigpress_list_mobile_label(__('Tour', 'gigpress')); echo $showdata['tour']; ?></td>
						<td class="gp-centre gp-row-actions" role="cell">
							<?php gigpress_list_mobile_label(__('Actions', 'gigpress')); ?>
							<span class="gp-row-controls">
								<?php foreach (array('edit' => __('Edit', 'gigpress'), 'copy' => __('Copy as draft', 'gigpress')) as $action => $label) :
									if ($action === 'edit' && !$editable) continue;
									$url = gigpress_list_url($state, array('page' => 'gigpress/gigpress.php', 'gp_return' => '1',
										'gpaction' => $action, 'show_id' => $show->show_id));
									?>
									<a aria-label="<?php echo esc_attr(sprintf($action === 'copy' ? __('Copy as draft for show #%d', 'gigpress') : __('Edit show #%d', 'gigpress'), $show->show_id)); ?>"
										href="<?php echo esc_url($url); ?>"><?php echo esc_html($label); ?></a>
								<?php endforeach; ?>
								<?php if ($editable) : ?>
								<button type="submit" class="button-link" name="trash_single_id" value="<?php echo esc_attr($show->show_id); ?>"
									aria-label="<?php echo esc_attr(sprintf(__('Trash show #%d', 'gigpress'), $show->show_id)); ?>"><?php esc_html_e('Trash', 'gigpress'); ?></button>
								<?php elseif (gigpress_effective_publication((array) $show) === 'scheduled') : ?>
									<?php if (gigpress_announcement_allowed()) : ?>
										<a href="<?php echo esc_url(gigpress_list_url($state, array('gp_announcements' => '1'))); ?>"><?php esc_html_e('Manage announcement', 'gigpress'); ?></a>
									<?php else : ?><span><?php esc_html_e('Only publishers can change a scheduled show.', 'gigpress'); ?></span><?php endif; ?>
								<?php else : ?><span><?php esc_html_e('Only publishers can change a public show.', 'gigpress'); ?></span><?php endif; ?>
							</span>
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
				<?php if (!$data['rows']) : ?><tr><td colspan="8"><?php esc_html_e('No shows match these filters', 'gigpress'); ?>. <?php if (!$review) : ?><button class="button-link" name="gp_action" value="reset"><?php esc_html_e('Reset filters', 'gigpress'); ?></button><?php endif; ?></td></tr><?php endif; ?>
				</tbody>
			</table>
			<input type="hidden" name="gp_complete" value="1" />
			<div class="gp-results-bar"><div class="gp-list-actions">
				<button type="submit" class="button" name="gp_action" value="save"><?php esc_html_e('Save selection', 'gigpress'); ?></button>
				<button type="submit" class="button button-link-delete" name="gp_action" value="trash"><?php esc_html_e('Trash selected shows', 'gigpress'); ?></button>
				<?php
				$trashShows = (int) $wpdb->get_var("SELECT COUNT(*) FROM " . GIGPRESS_SHOWS . " WHERE show_status = 'deleted'");
				$trashTours = (int) $wpdb->get_var("SELECT COUNT(*) FROM " . GIGPRESS_TOURS . " WHERE tour_status = 'deleted'");
				if ($trashShows || $trashTours) {
					$items = array();
					if ($trashShows) $items[] = sprintf(_n('%s show', '%s shows', $trashShows, 'gigpress'), number_format_i18n($trashShows));
					if ($trashTours) $items[] = sprintf(_n('%s tour', '%s tours', $trashTours, 'gigpress'), number_format_i18n($trashTours));
					echo '<small>' . esc_html(sprintf(__('In Trash (%s)', 'gigpress'), wp_sprintf_l('%l', $items))) . '</small>';
				}
				?>
			</div><?php echo $pagination['output']; ?></div>
		</form>
		<?php if (($trashShows || $trashTours) && gigpress_can_publish_shows()) gigpress_permanent_preview_button('trash', 0, $state); ?>
	</div>
	<?php
	return array('status' => 'list', 'state' => $state, 'pagination' => $pagination, 'ids' => array_map(function ($show) { return (int) $show->show_id; }, (array) $data['rows']), 'action_outcome' => $outcome);
}

function gigpress_list_filter_problem(array $state): string {
	if (isset($state['gp_from'], $state['gp_through']) && $state['gp_from'] > $state['gp_through']) {
		return __('The Through date must be on or after the From date. Change a date or reset the filters.', 'gigpress');
	}
	foreach (GIGPRESS_LIST_GROUPS as $group) {
		if (substr_count((string) $state[$group . '_id'], ',') >= GIGPRESS_ICAL_FILTER_LIMIT) {
			return __('Choose up to 25 names per group. Only the first 26 choices in an oversized group are shown. Uncheck names or reset the filters.', 'gigpress');
		}
	}
	return __('Invalid list choices. Check the dates, status, publication and selections or reset the filters.', 'gigpress');
}

function gigpress_show_filters(array $state): void {
	$groups = array(
		'artist' => array(__('Artists', 'gigpress'), __('All artists', 'gigpress'), __('Search artists', 'gigpress'), fetch_gigpress_artists(public_only: false)),
		'tour' => array(__('Tours', 'gigpress'), __('All tours', 'gigpress'), __('Search tours', 'gigpress'), fetch_gigpress_tours(public_only: false)),
		'venue' => array(__('Venues', 'gigpress'), __('All venues', 'gigpress'), __('Search venues', 'gigpress'), fetch_gigpress_venues(public_only: false)),
	);
	$search = isset($state['view_show_id']) ? '#' . $state['view_show_id'] : ($state['gp_search'] ?? '');
	$statuses = explode(',', $state['gp_status'] ?? '');
	$expanded = false;
	foreach ($groups as $key => $_) {
		if ($state[$key . '_id'] !== -1 || isset($state['gp_find_' . $key])) $expanded = true;
	}
	?>
	<div class="gp-list-dates">
		<div class="gp-filter-field">
			<label for="gp-list-search"><?php esc_html_e('Search shows', 'gigpress'); ?></label>
			<input id="gp-list-search" type="search" aria-describedby="gp-search-help" name="gp_search" maxlength="200" value="<?php echo esc_attr($search); ?>"
				placeholder="<?php esc_attr_e('Artist, venue, city or tour', 'gigpress'); ?>" />
			<span class="description" id="gp-search-help"><?php esc_html_e('Enter #123 to find a show by number.', 'gigpress'); ?></span>
		</div>
		<div class="gp-list-range">
		<?php foreach (array('gp_from' => __('From', 'gigpress'), 'gp_through' => __('Through', 'gigpress')) as $key => $label) : ?>
			<div class="gp-filter-field">
				<label for="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label>
				<input type="date" id="<?php echo esc_attr($key); ?>" name="<?php echo esc_attr($key); ?>"
					value="<?php echo esc_attr($state[$key] ?? ''); ?>" aria-describedby="gp-date-help" />
			</div>
		<?php endforeach; ?>
			<span class="description" id="gp-date-help"><?php esc_html_e('Use either date or both. Includes shows that overlap the range.', 'gigpress'); ?></span>
		</div>
	</div>
	<fieldset class="gp-list-status">
		<legend><?php esc_html_e('Status', 'gigpress'); ?></legend>
		<?php foreach (gigpress_list_statuses() as $key => $label) : ?>
			<label for="gp-status-<?php echo esc_attr($key); ?>"><input type="checkbox" name="gp_status[]" value="<?php echo esc_attr($key); ?>"
				id="gp-status-<?php echo esc_attr($key); ?>" <?php checked(in_array($key, $statuses, true)); ?>> <?php echo esc_html($label); ?></label>
		<?php endforeach; ?>
		<span class="description"><?php esc_html_e('Leave unchecked for any status.', 'gigpress'); ?></span>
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
	<div class="gp-filter-controls">
	<?php
	gigpress_list_select('gp_visibility', __('Publication', 'gigpress'), array(
				'all' => __('All', 'gigpress'), 'draft' => __('Drafts', 'gigpress'),
				'scheduled' => __('Scheduled', 'gigpress'), 'published' => __('Published', 'gigpress'),
			), $state['gp_visibility'] ?? 'all');
			gigpress_list_select('sort', __('Sort order', 'gigpress'), array('asc' => __('Ascending', 'gigpress'), 'desc' => __('Descending', 'gigpress')), $state['sort']);
	gigpress_list_select('limit', __('Shows per page', 'gigpress'), array_combine(GIGPRESS_LIST_SIZES, GIGPRESS_LIST_SIZES), $state['limit']);
	?>
		<button class="button button-primary" name="gp_action" value="apply"><?php esc_html_e('Apply filters', 'gigpress'); ?></button>
		<button class="button" name="gp_action" value="reset"><?php esc_html_e('Reset filters', 'gigpress'); ?></button>
	</div>
	<?php
}

function gigpress_list_select($key, $label, $options, $value) {
	echo '<div class="gp-filter-field"><label for="gp-list-' . esc_attr($key) . '">' . esc_html($label) . '</label><select id="gp-list-' . esc_attr($key) . '" name="' . esc_attr($key) . '">';
	foreach ($options as $choice => $text) echo '<option value="' . esc_attr($choice) . '"' . selected((string) $value, (string) $choice, false) . '>' . esc_html($text) . '</option>';
	echo '</select></div>';
}

function gigpress_list_mobile_label($label) {
	echo '<span class="gp-mobile-label" aria-hidden="true">' . esc_html($label) . ':</span> ';
}
