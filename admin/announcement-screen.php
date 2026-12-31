<?php
/** Native Shows forms. All tokens in POST bodies, all selected IDs and proposed changes on the server. */
function gigpress_announcement_timing(array $record, array $input, ?WP_Error $error): void {
	$zones = gigpress_announcement_zones();
	$clock = $record['clock'] ?? array();
	$read = static fn($key, $fallback) => is_string($input[$key] ?? null) ? $input[$key] : $fallback;
	$date = $read('gp_announce_date', $clock['date'] ?? '');
	$time = $read('gp_announce_time', $clock['time'] ?? '');
	$zone = $read('gp_announce_zone', $clock['zone'] ?? array_key_first($zones));
	$overlap = $error && $error->get_error_code() === 'overlap';
	?>
	<p><?php echo esc_html(sprintf(_n('%d show selected', '%d shows selected', count($record['ids']), 'gigpress'), count($record['ids']))); ?></p>
	<p><?php esc_html_e('Choose one announcement time for the whole selection. Each performance keeps its own date, time and timezone.', 'gigpress'); ?></p>
	<div class="gp-bulk-fields">
		<div class="gp-announce-time">
			<label><?php esc_html_e('Announcement date', 'gigpress'); ?>
				<input type="date" name="gp_announce_date" required value="<?php echo esc_attr($date); ?>" />
			</label>
			<label><?php esc_html_e('Announcement time', 'gigpress'); ?>
				<input type="time" name="gp_announce_time" required value="<?php echo esc_attr($time); ?>" />
			</label>
			<label><?php esc_html_e('Announcement timezone', 'gigpress'); ?>
				<select name="gp_announce_zone" required>
					<?php if (!isset($zones[$zone])) : ?><option value=""><?php esc_html_e('Choose a timezone', 'gigpress'); ?></option><?php endif; ?>
					<?php foreach ($zones as $name => $label) : ?>
						<option value="<?php echo esc_attr($name); ?>" <?php selected($zone, $name); ?>><?php echo esc_html($label); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
		</div>
		<?php if ($overlap) : ?>
			<fieldset class="gp-announce-occurrences">
				<legend><?php esc_html_e('Choose an occurrence', 'gigpress'); ?></legend>
				<?php foreach ($error->get_error_data() as $candidate) : ?>
					<label><input type="radio" name="gp_occurrence" required value="<?php echo esc_attr($candidate['at']); ?>" />
						<?php echo esc_html(gigpress_announcement_label($candidate)); ?></label>
				<?php endforeach; ?>
			</fieldset>
		<?php endif; ?>
	</div>
	<div class="gp-bulk-actions">
		<?php gigpress_bulk_button($record, 'review', isset($record['group']) ? __('Review postponement', 'gigpress') : __('Review announcement', 'gigpress'), true); ?>
		<?php gigpress_bulk_button($record, 'cancel', __('Discard', 'gigpress')); ?>
	</div>
	<?php
}

function gigpress_announcement_links(array $state): void {
	echo '<p><a href="' . esc_url(gigpress_list_url($state, array('gp_announcements' => 1))) . '">' . esc_html__('Pending announcements', 'gigpress') . '</a> · '
		. '<a href="' . esc_url(gigpress_list_url($state)) . '">' . esc_html__('Return to Shows', 'gigpress') . '</a></p>';
}

function gigpress_announcement_directory(array $state): void {
	global $wpdb;
	if (!gigpress_announcement_allowed()) return;
	$previous = $wpdb->suppress_errors(true);
	try {
		$groups = gigpress_announcement_pending();
		$first = array_map(static fn($group) => $group['ids'][0], $groups);
		$data = gigpress_bulk_snapshot($first, array());
	} catch (Throwable $error) {
		$groups = null;
	} finally { $wpdb->suppress_errors($previous); }
	?>
	<div class="wrap gigpress gp-bulk gp-announcements">
		<h1><?php esc_html_e('Pending announcements', 'gigpress'); ?></h1>
		<p><a href="<?php echo esc_url(gigpress_list_url($state)); ?>"><?php esc_html_e('Return to Shows', 'gigpress'); ?></a></p>
		<?php if ($groups === null) : ?>
			<p role="alert"><?php esc_html_e('Pending announcements could not be verified. Reload the page before making changes.', 'gigpress'); ?></p>
		<?php elseif (!$groups) : ?>
			<p role="status"><?php esc_html_e('No announcements are pending. Select drafts in Shows to schedule an announcement.', 'gigpress'); ?></p>
		<?php else : ?>
			<p><?php esc_html_e('Review the dates in each announcement. You can make changes until its deadline.', 'gigpress'); ?></p>
		<?php endif; ?>
		<?php foreach ($groups ?? array() as $index => $group) :
			$count = count($group['ids']);
			$record = array('channel' => 'announce', 'token' => $group['revision']);
			$first = gigpress_publication_details($group['ids'][0], $data);
			?>
			<form class="gp-bulk-row" action="<?php echo esc_url(gigpress_list_url($state)); ?>" method="post">
				<h2 id="gp-deadline-<?php echo (int) $index; ?>"><?php echo esc_html(gigpress_announcement_label($group['clock'])); ?></h2>
				<p><?php echo esc_html(sprintf(_n('%d scheduled show', '%d scheduled shows', $count, 'gigpress'), $count) . ' · ' . $first['label']); ?></p>
				<input type="hidden" name="gp_announce" value="<?php echo esc_attr($group['revision']); ?>" />
				<?php gigpress_bulk_button($record, 'inspect', __('View announcement', 'gigpress'), false, 'gp-deadline-' . $index); ?>
				<input type="hidden" name="gp_complete" value="1" />
			</form>
		<?php endforeach; ?>
	</div>
	<?php
}

function gigpress_announcement_pending_screen(array $record): void {
	$count = count($record['members']);
	echo '<p>' . esc_html(sprintf(_n('%d scheduled show', '%d scheduled shows', $count, 'gigpress'), $count)) . '</p>';
	echo '<div class="gp-bulk-actions">';
	gigpress_bulk_button($record, 'postpone', __('Postpone announcement', 'gigpress'));
	gigpress_bulk_button($record, 'withdraw', __('Cancel announcement', 'gigpress'));
	echo '</div>';
	echo '<p>' . esc_html__('Review changes to a show here. For other changes, cancel the announcement, edit the drafts and schedule them again.', 'gigpress') . '</p>';
	foreach ($record['rows'] as $id => $row) {
		echo '<div class="gp-bulk-row">';
		gigpress_announcement_performance($row);
		gigpress_bulk_button($record, 'change-' . $id, sprintf(__('Change show #%d', 'gigpress'), $id));
		echo '</div>';
	}
}

function gigpress_announcement_screen(array $page): void {
	if (!gigpress_announcement_allowed()) return;
	$record = $page['record'];
	$stage = $record['stage'];
	$mode = $record['mode'] ?? 'schedule';
	$state = gigpress_bulk_return_state($record['state']);
	if ($stage === 'report') unset($state['gp_selection'], $state['gp_review'], $state['gp_origin']);
	if ($stage === 'pending') $record['token'] = $record['group']['revision'];
	$title = match ($stage) {
		'pending' => __('Scheduled announcement', 'gigpress'),
		'report' => match ($mode) {
			'withdraw' => __('Announcement cancelled', 'gigpress'),
			'postpone' => __('Announcement postponed', 'gigpress'),
			'change' => __('Scheduled show updated', 'gigpress'),
			default => __('Announcement scheduled', 'gigpress'),
		},
		'review' => match ($mode) {
			'withdraw' => __('Cancel announcement', 'gigpress'),
			'postpone' => __('Review postponement', 'gigpress'),
			'change' => __('Review scheduled show changes', 'gigpress'),
			default => __('Review announcement', 'gigpress'),
		},
		default => match ($mode) {
			'postpone' => __('Postpone announcement', 'gigpress'),
			'change' => __('Change scheduled show', 'gigpress'),
			default => __('Schedule announcement', 'gigpress'),
		},
	};
	?>
	<div class="wrap gigpress gp-bulk gp-announcements">
		<h1><?php echo esc_html($title); ?></h1>
		<?php if (isset($page['error'])) : ?>
			<div class="notice notice-error inline" role="alert"><p><?php echo esc_html($page['error']->get_error_message()); ?></p></div>
		<?php endif; ?>
		<?php if ($stage === 'report') :
			$count = count($record['members']);
			$message = $mode === 'withdraw' ? sprintf(_n('%d show remains a private draft.', '%d shows remain private drafts.', $count, 'gigpress'), $count)
				: sprintf(_n('%d scheduled show', '%d scheduled shows', $count, 'gigpress'), $count) . ' · ' . gigpress_announcement_label($record['clock']);
			?>
			<p class="gp-announce-deadline" role="status"><?php echo esc_html($message); ?></p>
		<?php else : ?>
			<?php if (isset($record['group'])) : ?>
				<p class="gp-announce-deadline"><strong><?php esc_html_e('Current announcement', 'gigpress'); ?></strong>
					<?php echo esc_html(gigpress_announcement_label($record['group']['clock'])); ?></p>
			<?php endif; ?>
			<form action="<?php echo esc_url(gigpress_list_url($state)); ?>" method="post" novalidate>
				<input type="hidden" name="gp_announce" value="<?php echo esc_attr($record['token']); ?>" />
				<?php
				if ($stage === 'pending') gigpress_announcement_pending_screen($record);
				elseif ($stage === 'review') gigpress_announcement_review_screen($record);
				elseif ($mode === 'change') {
					gigpress_announcement_performance($record['rows'][$record['target']]);
					gigpress_bulk_editor($record, $page['input'] ?? array());
				} else gigpress_announcement_timing($record, $page['input'] ?? array(), $page['error'] ?? null);
				?>
				<input type="hidden" name="gp_complete" value="1" />
			</form>
		<?php endif; ?>
		<?php gigpress_announcement_links($state); ?>
	</div>
	<?php
}

function gigpress_announcement_performance(array $row): void {
	echo '<h2>' . esc_html($row['label']) . '</h2>';
	if (isset($row['dates'])) echo '<p>' . esc_html($row['dates'] . ' · ' . $row['performance']) . '</p>';
	if (!empty($row['clock'])) echo '<p>' . nl2br(esc_html($row['clock'])) . '</p>';
}

function gigpress_announcement_review_screen(array $record): void {
	$mode = $record['mode'];
	$count = count($record['members']);
	$rows = $record['rows'];
	if ($mode === 'change') {
		$id = $record['target'];
		$rows = array($id => $rows[$id]) + $rows;
		$summary = sprintf(_n('Changing show #%1$d · %2$d scheduled show', 'Changing show #%1$d · %2$d scheduled shows', $count, 'gigpress'), $id, $count);
	} else {
		$summary = sprintf(__('Selected %1$d · Included %2$d · Skipped %3$d', 'gigpress'), count($record['ids']), $count, count($record['ids']) - $count);
	}
	?>
	<p><strong><?php echo esc_html($summary); ?></strong></p>
	<?php if ($mode === 'schedule' || $mode === 'postpone') : ?>
		<p class="gp-announce-deadline"><strong><?php echo esc_html($mode === 'schedule' ? __('Announcement', 'gigpress') : __('New announcement', 'gigpress')); ?></strong>
			<?php echo esc_html(gigpress_announcement_label($record['clock'])); ?></p>
		<p><?php esc_html_e('The included shows will appear together on fresh requests. Linked posts stay unchanged. Caches and calendar apps may refresh later.', 'gigpress'); ?></p>
	<?php elseif ($mode === 'withdraw') : ?>
		<p><?php esc_html_e('The dates will stay private as drafts. This keeps performance statuses unchanged and sends no calendar cancellation.', 'gigpress'); ?></p>
	<?php else : ?>
		<p><?php esc_html_e('Only the changes shown below will be saved. All dates keep the same announcement time.', 'gigpress'); ?></p>
	<?php endif; ?>
	<?php if ($count) : ?>
		<p><?php echo esc_html(sprintf(__('Confirm before %s. If a reviewed show changes, start a new review.', 'gigpress'),
			wp_date('Y-m-d H:i:s T', min($record['expires'], $record['group']['clock']['at'] ?? $record['clock']['at'])))); ?></p>
	<?php else : ?>
		<p role="status"><?php esc_html_e('No selected drafts are eligible. Return to Shows to choose other dates.', 'gigpress'); ?></p>
	<?php endif; ?>
	<?php if (count($record['rows']) > 5) : ?><a href="#gp-announce-actions"><?php esc_html_e('Skip to actions', 'gigpress'); ?></a><?php endif; ?>
	<?php foreach ($rows as $id => $row) : ?>
		<div class="gp-bulk-row">
			<?php gigpress_announcement_performance($row); ?>
			<?php if (!empty($row['sale']) && in_array($mode, array('schedule', 'postpone'), true)) : ?>
				<p><?php echo esc_html(gigpress_sale_conflict($row['sale']['window'], $row['sale']['performance'], $record['clock']['at'])
					?: __('Ticket sale times will stay fixed.', 'gigpress')); ?></p>
			<?php endif; ?>
			<?php if ($mode === 'schedule') : ?>
				<strong><?php echo esc_html($row['status'] === 'pending' ? __('Included', 'gigpress') : gigpress_publish_outcome($row)); ?></strong>
			<?php elseif (($record['target'] ?? 0) === $id) : ?>
				<?php if (!empty($record['comparison']['sale_warning'])) : ?><p><?php echo esc_html($record['comparison']['sale_warning']); ?></p><?php endif; ?>
				<?php foreach ($record['comparison']['values'] as $field => $values) : ?>
					<div class="gp-bulk-difference">
						<strong><?php echo esc_html(gigpress_bulk_review_labels()[$field]); ?></strong>
						<?php gigpress_bulk_difference($record['comparison'], $field, $values, true); ?>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>
	<div class="gp-bulk-actions" id="gp-announce-actions" tabindex="-1">
		<?php
		$submit = match ($mode) {
			'withdraw' => __('Confirm cancellation', 'gigpress'),
			'postpone' => __('Confirm postponement', 'gigpress'),
			'change' => __('Confirm changes', 'gigpress'),
			default => sprintf(_n('Schedule %d show', 'Schedule %d shows', $count, 'gigpress'), $count),
		};
		if ($count) gigpress_bulk_button($record, 'confirm', $submit, true);
		if ($mode !== 'withdraw') gigpress_bulk_button($record, 'correct', $mode === 'change' ? __('Edit changes', 'gigpress') : __('Edit announcement time', 'gigpress'));
		gigpress_bulk_button($record, 'cancel', $mode === 'withdraw' ? __('Keep announcement', 'gigpress') : __('Discard', 'gigpress'));
		?>
	</div>
	<?php
}
