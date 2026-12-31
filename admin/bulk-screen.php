<?php
/** Each submit button signs only its own command. No editable row IDs or proposed values on confirmation. */
function gigpress_bulk_button(array $record, string $command, string $label, bool $primary = false, string $description = ''): void {
	$nonce = wp_create_nonce(gigpress_bulk_action($command, $record['token'], $record['channel'] ?? 'edit'));
	echo '<button type="submit" class="button' . ($primary ? ' button-primary' : '') . '" name="gp_command['
		. esc_attr($command) . ']" value="' . esc_attr($nonce) . '"'
		. ($description ? ' aria-describedby="' . esc_attr($description) . '"' : '') . '>' . esc_html($label) . '</button>';
}

function gigpress_bulk_choices(): array {
	$choices = array('show_status' => gigpress_list_statuses(), 'show_venue_id' => array(), 'show_tour_id' => array());
	$venues = gigpress_permanent_rows('SELECT venue_id, venue_name, venue_city FROM ' . GIGPRESS_VENUES . ' ORDER BY venue_name, venue_city, venue_id');
	foreach ($venues as $row) {
		$choices['show_venue_id'][$row['venue_id']] = sprintf('%s, %s (#%d)', $row['venue_name'], $row['venue_city'], $row['venue_id']);
	}
	$tours = gigpress_permanent_rows('SELECT tour_id, tour_name FROM ' . GIGPRESS_TOURS . " WHERE tour_status = 'active' ORDER BY tour_name, tour_id");
	foreach ($tours as $row) $choices['show_tour_id'][$row['tour_id']] = sprintf('%s (#%d)', $row['tour_name'], $row['tour_id']);
	$choices['show_timezone'] = array('venue' => __('Copy each destination venue’s default', 'gigpress'),
		'site' => sprintf(__('WordPress site time (%s)', 'gigpress'), wp_timezone_string())) + gigpress_timezone_choices();
	return $choices;
}

function gigpress_bulk_editor(array $record, array $input): void {
	global $wpdb;
	$previous = $wpdb->suppress_errors(true);
	try { $choices = gigpress_bulk_choices(); }
	catch (Throwable $error) {
		echo '<p role="alert">' . esc_html__('Venues or tours could not be loaded. Return to Shows and try again.', 'gigpress') . '</p>';
		gigpress_bulk_button($record, 'cancel', __('Cancel', 'gigpress'));
		return;
	} finally { $wpdb->suppress_errors($previous); }
	?>
	<p><?php echo esc_html(($record['channel'] ?? '') === 'announce'
		? __('Choose Set to change a value for this show. Clear removes a value. All other performances stay unchanged.', 'gigpress')
		: __('Choose Set and enter a value to replace it on each selected show. Clear removes a value. Keep unchanged ignores the value beside it.', 'gigpress')); ?></p>
	<div class="gp-bulk-fields">
	<?php foreach (gigpress_bulk_fields() as $field => $label) :
		$value = $record['patch'][$field] ?? null;
		if ($field === 'show_timezone' && $value === '') $value = 'site';
		$mode = $value === null ? 'keep' : (($value === '' || ($field === 'show_tour_id' && $value === '0')) ? 'clear' : 'set');
		if (is_string($input['gp_modes'][$field] ?? null)) $mode = $input['gp_modes'][$field];
		if (is_string($input['gp_values'][$field] ?? null)) $value = $input['gp_values'][$field];
		?>
		<fieldset>
			<legend><?php echo esc_html($label); ?></legend>
			<?php if ($field === 'show_timezone') : ?>
				<p class="description"><?php esc_html_e('Changing venues keeps each show’s timezone. Set a timezone to change the calendar instant while keeping the advertised local time.', 'gigpress'); ?></p>
			<?php endif; ?>
			<div class="gp-bulk-inputs">
				<label><span class="screen-reader-text"><?php echo esc_html(sprintf(__('%s action', 'gigpress'), $label)); ?></span>
					<select name="gp_modes[<?php echo esc_attr($field); ?>]">
						<?php foreach (gigpress_bulk_modes($field) as $key => $text) : ?>
							<option value="<?php echo esc_attr($key); ?>" <?php selected($mode, $key); ?>><?php echo esc_html($text); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label><span class="screen-reader-text"><?php echo esc_html(sprintf(__('New value for %s', 'gigpress'), $label)); ?></span>
				<?php if (isset($choices[$field])) : ?>
					<select name="gp_values[<?php echo esc_attr($field); ?>]">
						<option value=""><?php esc_html_e('Choose a value', 'gigpress'); ?></option>
						<?php foreach ($choices[$field] as $key => $text) : ?>
							<option value="<?php echo esc_attr($key); ?>" <?php selected($value, $key); ?>><?php echo esc_html($text); ?></option>
						<?php endforeach; ?>
					</select>
				<?php else : ?>
					<input type="text" name="gp_values[<?php echo esc_attr($field); ?>]" value="<?php echo esc_attr($value ?? ''); ?>" maxlength="255" />
				<?php endif; ?>
				</label>
			</div>
		</fieldset>
	<?php endforeach; ?>
	<?php if (gigpress_can_publish_shows()) gigpress_bulk_sale_editor($record, $input); ?>
	</div>
	<div class="gp-bulk-actions">
		<?php gigpress_bulk_button($record, 'review', __('Review changes', 'gigpress'), true); ?>
		<?php gigpress_bulk_button($record, 'cancel', __('Cancel', 'gigpress')); ?>
	</div>
	<?php
}

function gigpress_bulk_difference(array $row, string $field, array $values, bool $review): void {
	$changed = array_key_exists($field, $row['original']);
	$before = $review ? __('Current value — %s', 'gigpress') : __('Before — %s', 'gigpress');
	$after = $review ? __('New value — %s', 'gigpress') : __('Applied — %s', 'gigpress');
	if (!$review && $row['status'] !== 'changed') $after = __('Proposed — %s', 'gigpress');
	if ($changed && ($row['undo'] ?? '') === 'restored') {
		$before = __('Bulk edit — %s', 'gigpress');
		$after = __('Restored — %s', 'gigpress');
		$values = array_reverse($values);
	}
	echo '<span>' . esc_html(sprintf($before, $values[0])) . '</span>';
	if ($changed) echo '<strong class="gp-bulk-new">' . esc_html(sprintf($after, $values[1])) . '</strong>';
	else echo '<span>' . esc_html__('No change', 'gigpress') . '</span>';
}

function gigpress_bulk_rows(array $record): void {
	$fields = gigpress_bulk_review_labels();
	$statuses = array('pending' => __('Will change', 'gigpress'), 'changed' => __('Changed', 'gigpress'),
		'failed' => __('Failed', 'gigpress'), 'unchanged' => __('Unchanged', 'gigpress'), 'conflict' => __('Conflict', 'gigpress'));
	foreach ($record['rows'] as $row) : ?>
		<section class="gp-bulk-row">
			<h2><?php echo esc_html($row['label']); ?></h2>
			<p><strong><?php echo esc_html(($row['undo'] ?? '') === 'restored' ? __('Restored', 'gigpress') : $statuses[$row['status']]); ?></strong>
				<?php
				echo esc_html(match ($row['reason'] ?? '') {
					'missing' => __('This show is no longer available for editing.', 'gigpress'),
					'clock' => $row['problem'],
					'stale_clock' => __('The timezone, clock or ticket availability changed. Review the show again.', 'gigpress'),
					'stale' => __('The show or one of its details changed. Review it again from Shows.', 'gigpress'),
					'destination' => __('The proposed venue or tour changed or is no longer available.', 'gigpress'),
					'write' => __('The database could not verify this change. The show was left as it was.', 'gigpress'),
					default => '',
				});
				?>
			</p>
			<?php if (isset($row['undo']) && $row['undo'] !== 'restored') : ?>
				<p><strong><?php echo esc_html(match ($row['undo']) {
					'conflict' => __('Undo skipped. This show changed or its original details are no longer available.', 'gigpress'),
					'failed' => __('Undo failed. You can try restoring this show again.', 'gigpress'),
				}); ?></strong></p>
			<?php endif; ?>
			<?php if (!empty($row['sale_warning'])) : ?><p><?php echo esc_html($row['sale_warning']); ?></p><?php endif; ?>
			<?php foreach ($row['values'] ?? array() as $field => $values) : ?>
				<div class="gp-bulk-difference<?php if ($field === 'show_timezone') echo ' gp-tour-clock'; ?>">
					<strong><?php echo esc_html($fields[$field]); ?></strong>
					<?php gigpress_bulk_difference($row, $field, $values, $record['stage'] === 'review'); ?>
				</div>
			<?php endforeach; ?>
		</section>
	<?php endforeach;
}

function gigpress_bulk_preview(array $record): void {
	$counts = array_count_values(array_column($record['rows'], 'status'));
	?>
	<p><?php echo esc_html(sprintf(__('Will change %1$d · Unchanged %2$d · Conflicts %3$d', 'gigpress'),
		$counts['pending'] ?? 0, $counts['unchanged'] ?? 0, $counts['conflict'] ?? 0)); ?></p>
	<?php if (isset($record['parent'])) : ?>
		<p><?php esc_html_e('This retry includes only shows that failed. Previous successes are excluded.', 'gigpress'); ?></p>
	<?php endif; ?>
	<p><?php echo esc_html(sprintf(__('Confirm within 15 minutes, by %s. Shows that have changed since this review will be skipped.', 'gigpress'), wp_date('Y-m-d H:i:s T', $record['expires']))); ?></p>
	<?php gigpress_bulk_rows($record); ?>
	<div class="gp-bulk-actions">
		<?php gigpress_bulk_button($record, 'confirm', __('Confirm changes', 'gigpress'), true); ?>
		<?php if (!isset($record['parent'])) gigpress_bulk_button($record, 'correct', __('Edit choices', 'gigpress')); ?>
		<?php gigpress_bulk_button($record, 'cancel', __('Cancel', 'gigpress')); ?>
	</div>
	<?php
}

function gigpress_bulk_summary(array $counts, array $undo, bool $move = false): string {
	$summary = $move ? sprintf(__('Moved %1$d · Skipped %2$d · Failed %3$d', 'gigpress'),
		$counts['changed'] ?? 0, $counts['conflict'] ?? 0, $counts['failed'] ?? 0)
		: sprintf(__('Changed %1$d · Unchanged %2$d · Conflicts %3$d · Failed %4$d', 'gigpress'),
		$counts['changed'] ?? 0, $counts['unchanged'] ?? 0, $counts['conflict'] ?? 0, $counts['failed'] ?? 0);
	if ($undo) $summary .= ' — ' . sprintf(__('Restored %1$d · Undo skipped %2$d · Undo failed %3$d', 'gigpress'),
		$undo['restored'] ?? 0, $undo['conflict'] ?? 0, $undo['failed'] ?? 0);
	return $summary;
}

/** Recovery is independent of the two-hour selection. Keep the filters if that selection has gone. */
function gigpress_bulk_return_state(array $state): array {
	if (isset($state['gp_selection']) && !get_transient(gigpress_list_selection_key($state['gp_selection']))) {
		if (isset($state['gp_review'])) $state['gp-page'] = $state['gp_origin'] ?? 1;
		unset($state['gp_selection'], $state['gp_origin'], $state['gp_review']);
	}
	return $state;
}

function gigpress_bulk_history_screen(array $state, string $channel = 'edit'): void {
	global $wpdb;
	$previous = $wpdb->suppress_errors(true);
	try { $history = gigpress_bulk_history_records($channel); }
	catch (Throwable $error) { $history = null; }
	finally { $wpdb->suppress_errors($previous); }
	[$title, $intro, $empty, $field] = match ($channel) {
		'publish' => array(__('Publication history', 'gigpress'),
			__('Only you can see your publication results from the last 24 hours. Open a result to review failed drafts.', 'gigpress'),
			__('You have no recent publication results.', 'gigpress'), 'gp_publish'),
		'move' => array(__('Rescheduling history', 'gigpress'),
			__('Only you can see your moves from the last 24 hours. Open a result to review or undo it.', 'gigpress'),
			__('You have no recent moves.', 'gigpress'), 'gp_move'),
		default => array(__('Bulk edit history', 'gigpress'),
			__('Only you can see your bulk edits from the last 24 hours. Open a result to review failures or undo changes.', 'gigpress'),
			__('You have no recent bulk edits.', 'gigpress'), 'gp_bulk'),
	};
	?>
	<div class="wrap gigpress gp-bulk<?php if ($channel === 'move') echo ' gp-move'; ?>">
		<h1><?php echo esc_html($title); ?></h1>
		<p><?php echo esc_html($intro); ?></p>
		<a href="<?php echo esc_url(gigpress_list_url(gigpress_bulk_return_state($state))); ?>"><?php esc_html_e('Back to Shows', 'gigpress'); ?></a>
		<?php if ($history === null) : ?>
			<p role="alert"><?php esc_html_e('Your history could not be loaded. Try again.', 'gigpress'); ?></p>
		<?php elseif (!$history) : ?>
			<p><?php echo esc_html($empty); ?></p>
		<?php endif; ?>
		<?php foreach ($history ?? array() as $item) : ?>
			<form class="gp-bulk-row" action="<?php echo esc_url(gigpress_list_url($state)); ?>" method="post">
				<?php $description = wp_unique_id('gp-history-'); ?>
				<div id="<?php echo esc_attr($description); ?>">
					<h2><?php echo esc_html(wp_date('Y-m-d H:i:s T', $item['created'])); ?></h2>
					<p><?php echo esc_html($item['first']); ?></p>
					<p><?php echo esc_html($item['fields']); ?></p>
					<p><?php echo esc_html($channel === 'publish' ? gigpress_publish_summary($item['counts']) : gigpress_bulk_summary($item['counts'], $item['undo'], $channel === 'move')); ?></p>
				</div>
				<input type="hidden" name="<?php echo esc_attr($field); ?>" value="<?php echo esc_attr($item['token']); ?>" />
				<?php gigpress_bulk_button($item, 'view', __('View results', 'gigpress'), false, $description); ?>
				<input type="hidden" name="gp_complete" value="1" />
			</form>
		<?php endforeach; ?>
	</div>
	<?php
}

function gigpress_bulk_results(array $record): void {
	$state = gigpress_bulk_return_state($record['state']);
	$eligible = gigpress_bulk_restorable($record);
	?>
	<p role="status"><?php echo esc_html(gigpress_bulk_summary(array_count_values(array_column($record['rows'], 'status')),
		array_count_values(array_column($record['rows'], 'undo')))); ?></p>
	<p><?php echo esc_html(sprintf(__('This result expires on %s.', 'gigpress'), wp_date('Y-m-d H:i:s T', $record['expires']))); ?></p>
	<?php if ($eligible) : ?>
		<p><?php esc_html_e('Undo restores only the verified changes below. Shows edited since then will be skipped.', 'gigpress'); ?></p>
	<?php endif; ?>
	<?php gigpress_bulk_rows($record); ?>
	<div class="gp-bulk-actions">
		<?php if (gigpress_bulk_failures($record)) gigpress_bulk_button($record, 'retry', __('Review failed shows', 'gigpress'), true); ?>
		<?php if (isset($record['retried'])) : ?><span><?php esc_html_e('Failed shows were reviewed again. See the later result in your history.', 'gigpress'); ?></span><?php endif; ?>
		<?php if ($eligible) gigpress_bulk_button($record, 'undo', isset($record['undo_attempts']) ? __('Retry failed Undo', 'gigpress') : __('Undo changes', 'gigpress')); ?>
		<a class="button" href="<?php echo esc_url(gigpress_list_url($state)); ?>"><?php esc_html_e('Back to Shows', 'gigpress'); ?></a>
		<a href="<?php echo esc_url(gigpress_list_url($state, array('gp_bulk_history' => '1'))); ?>"><?php esc_html_e('Bulk edit history', 'gigpress'); ?></a>
	</div>
	<?php
}

function gigpress_bulk_screen(array $page): void {
	$record = $page['record'];
	$title = match ($record['stage']) {
		'draft' => __('Edit selected shows', 'gigpress'),
		'review' => __('Review changes', 'gigpress'),
		'report' => __('Bulk edit results', 'gigpress'),
	};
	?>
	<div class="wrap gigpress gp-bulk">
		<h1><?php echo esc_html($title); ?></h1>
		<?php if (isset($page['error'])) : ?>
			<div class="notice notice-error inline" role="alert"><p><?php echo esc_html($page['error']->get_error_message()); ?></p></div>
		<?php endif; ?>
		<p><strong><?php echo esc_html(sprintf(_n('%s selected show', '%s selected shows', count($record['ids']), 'gigpress'), number_format_i18n(count($record['ids'])))); ?></strong></p>
		<form action="<?php echo esc_url(gigpress_list_url($record['state'])); ?>" method="post">
			<input type="hidden" name="gp_bulk" value="<?php echo esc_attr($record['token']); ?>" />
			<?php
			if ($record['stage'] === 'report') gigpress_bulk_results($record);
			elseif ($record['stage'] === 'draft') gigpress_bulk_editor($record, $page['input'] ?? array());
			else gigpress_bulk_preview($record);
			?>
			<input type="hidden" name="gp_complete" value="1" />
		</form>
	</div>
	<?php
}

function gigpress_bulk_sale_editor(array $record, array $input): void {
	$intent = $record['patch']['tickets'] ?? array();
	$posted = is_array($input['gp_tickets'] ?? null) ? $input['gp_tickets'] : array();
	$read = static fn($key, $default) => is_string($posted[$key] ?? null) ? $posted[$key] : $default;
	$zones = array('venue' => __('Same local time at each venue', 'gigpress')) + gigpress_announcement_zones();
	$folds = array('ask' => __('Flag repeated hours for review', 'gigpress'),
		'first' => __('Use the first occurrence', 'gigpress'), 'last' => __('Use the second occurrence', 'gigpress'));
	?>
	<fieldset>
		<legend><?php esc_html_e('Ticket schedule', 'gigpress'); ?></legend>
		<p class="description"><?php esc_html_e('Choose local time at each venue or one timezone for a simultaneous opening. A venue without a timezone uses the show’s clock. Kept times retain their exact instants.', 'gigpress'); ?></p>
		<div class="gp-announce-time">
			<label><?php esc_html_e('Timezone for new times', 'gigpress'); ?>
				<select name="gp_tickets[zone]"><?php gigpress_entry_options($zones, $read('zone', $intent['zone'] ?? 'venue')); ?></select>
			</label>
			<label><?php esc_html_e('Repeated hours', 'gigpress'); ?>
				<select name="gp_tickets[fold]"><?php gigpress_entry_options($folds, $read('fold', $intent['fold'] ?? 'ask')); ?></select>
			</label>
		</div>
		<p class="description"><?php esc_html_e('Clear the presale close to switch automatically at general opening. To remove the presale, clear both presale times and its URL. Clearing every time makes remaining general tickets available immediately when eligible.', 'gigpress'); ?></p>
	</fieldset>
	<?php foreach (gigpress_bulk_sale_labels() as $key => $label) :
		$default = isset($intent[$key]) ? ($intent[$key] === '' ? 'clear' : 'set') : 'keep';
		$mode = $read($key . '_mode', $default);
		?>
		<fieldset><legend><?php echo esc_html($label); ?></legend>
			<div class="gp-bulk-inputs">
				<label><span class="screen-reader-text"><?php echo esc_html(sprintf(__('%s action', 'gigpress'), $label)); ?></span>
					<select name="gp_tickets[<?php echo esc_attr($key); ?>_mode]">
						<?php gigpress_entry_options(gigpress_bulk_modes('tickets'), $mode); ?>
					</select>
				</label>
				<label><span class="screen-reader-text"><?php echo esc_html(sprintf(__('New value for %s', 'gigpress'), $label)); ?></span>
					<input type="<?php echo $key === 'url' ? 'text' : 'datetime-local'; ?>" name="gp_tickets[<?php echo esc_attr($key); ?>]"
						value="<?php echo esc_attr($read($key, $intent[$key] ?? '')); ?>" maxlength="255" />
				</label>
			</div>
		</fieldset>
	<?php endforeach;
}
