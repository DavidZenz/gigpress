<?php
/** Native form controls keep review and confirmation usable without JavaScript. */
function gigpress_move_editor(array $record, array $input, ?WP_Error $error): void {
	$offset = $record['offset'] ?? 1;
	$direction = $input['gp_direction'] ?? ($offset < 0 ? 'earlier' : 'later');
	$days = $input['gp_days'] ?? (string) abs($offset);
	?>
	<p><?php echo esc_html(sprintf(__('Move the start and end by the same number of calendar days. Each show keeps its timezone and local time. Site time uses %s. Shows without a time stay untimed.', 'gigpress'), wp_timezone_string())); ?></p>
	<div class="gp-bulk-fields gp-bulk-inputs">
		<label><?php esc_html_e('Direction', 'gigpress'); ?>
			<select name="gp_direction"<?php if ($error?->get_error_code() === 'direction') : ?> aria-invalid="true" aria-describedby="gp-move-error"<?php endif; ?>>
				<option value="later" <?php selected($direction === 'later'); ?>><?php esc_html_e('Later', 'gigpress'); ?></option>
				<option value="earlier" <?php selected($direction === 'earlier'); ?>><?php esc_html_e('Earlier', 'gigpress'); ?></option>
			</select>
		</label>
		<label><?php esc_html_e('Number of days', 'gigpress'); ?>
			<input name="gp_days" type="text" inputmode="numeric" maxlength="7"
				value="<?php echo esc_attr(is_string($days) ? $days : ''); ?>"
				<?php if ($error?->get_error_code() === 'days') : ?>aria-invalid="true" aria-describedby="gp-move-error"<?php endif; ?> />
		</label>
	</div>
	<div class="gp-bulk-actions">
		<?php gigpress_bulk_button($record, 'review', __('Preview dates', 'gigpress'), true); ?>
		<?php gigpress_bulk_button($record, 'cancel', __('Cancel', 'gigpress')); ?>
	</div>
	<?php
}

function gigpress_move_reason(array $row): string {
	return match ($row['reason'] ?? '') {
		'missing' => __('This show is no longer available for editing.', 'gigpress'),
		'range' => __('The dates are outside the supported range or the end precedes the start.', 'gigpress'),
		'clock' => $row['problem'],
		'duplicate' => __('Another selected show has the same artist, venue, date and time.', 'gigpress'),
		'occupied' => sprintf(__('Show #%d matched this artist, venue, date and time.', 'gigpress'), $row['match']),
		'linked' => __('Another show in this group cannot move.', 'gigpress'),
		'stale_clock' => __('The timezone or clock changed. Review the dates again.', 'gigpress'),
		'stale' => __('This show or its details changed. Review it again from Shows.', 'gigpress'),
		'write' => __('The dates could not be saved and were left unchanged.', 'gigpress'),
		'removed' => __('The previously matching show was removed.', 'gigpress'),
		default => '',
	};
}

function gigpress_move_date_label(array $dates, ?string $time, string $clock = ''): string {
	$span = $dates['show_date'];
	if ($dates['show_expire'] !== $span) $span .= ' – ' . $dates['show_expire'];
	if ($clock !== '') return $span . "\n" . $clock;
	return $span . ' · ' . (gigpress_time_is_unspecified($time) ? __('Time not specified', 'gigpress') : $time);
}

function gigpress_move_rows(array $record): void {
	?>
	<p><a href="#gp-move-actions"><?php esc_html_e('Jump to actions', 'gigpress'); ?></a></p>
	<?php foreach ($record['rows'] as $row) :
		$restored = ($row['undo'] ?? '') === 'restored';
		$status = match ($row['status']) {
			'pending' => __('Will move', 'gigpress'),
			'changed' => __('Moved', 'gigpress'),
			'failed' => __('Failed', 'gigpress'),
			'conflict' => $record['stage'] === 'review' ? __('Will skip', 'gigpress') : __('Skipped', 'gigpress'),
		};
		?>
		<section class="gp-bulk-row">
			<h2><?php echo esc_html($row['label']); ?></h2>
			<?php if (!empty($row['sale_message'])) : ?><p><?php echo esc_html($row['sale_message']); ?></p><?php endif; ?>
			<?php if (!empty($row['linked'])) : ?>
				<p><?php echo esc_html(sprintf(__('Group %d · These shows must move together.', 'gigpress'), $row['group'])); ?></p>
			<?php endif; ?>
			<div class="gp-move-dates">
				<?php if (isset($row['original'])) : ?>
					<div><strong><?php echo esc_html($restored ? __('Restored dates', 'gigpress') : __('Original dates', 'gigpress')); ?></strong>
						<span class="gp-tour-clock"><?php echo esc_html(gigpress_move_date_label($row['original'], $row['time'], $row['original_clock'] ?? '')); ?></span></div>
				<?php endif; ?>
				<?php if (isset($row['target'])) : ?>
					<div><strong><?php echo esc_html($restored ? __('Before Undo', 'gigpress')
						: ($row['status'] === 'changed' ? __('Moved to', 'gigpress') : __('Proposed dates', 'gigpress'))); ?></strong>
						<span class="gp-tour-clock"><?php echo esc_html(gigpress_move_date_label($row['target'], $row['time'], $row['target_clock'] ?? '')); ?></span></div>
				<?php endif; ?>
			</div>
			<?php if (!$restored) : ?>
				<p><strong><?php echo esc_html($status); ?></strong><?php if (isset($row['reason'])) : ?>
					<br /><?php echo esc_html(gigpress_move_reason($row)); ?><?php endif; ?></p>
			<?php endif; ?>
			<?php if (isset($row['undo'])) : ?>
				<p><strong><?php echo esc_html(match ($row['undo']) {
					'restored' => __('Original dates restored', 'gigpress'),
					'failed' => __('Undo failed. You can try restoring these dates again.', 'gigpress'),
					'conflict' => __('Undo skipped', 'gigpress'),
				}); ?></strong><?php if (isset($row['undo_problem'])) : ?>
					<br /><?php echo esc_html(gigpress_move_reason($row['undo_problem'])); ?><?php endif; ?></p>
			<?php endif; ?>
		</section>
	<?php endforeach;
}

function gigpress_move_preview(array $record): void {
	$counts = array_count_values(array_column($record['rows'], 'status'));
	$ready = $counts['pending'] ?? 0;
	?>
	<p><?php echo esc_html(sprintf(__('Will move %1$d · Will skip %2$d', 'gigpress'), $ready, $counts['conflict'] ?? 0)); ?></p>
	<p><?php echo esc_html(sprintf($ready
		? __('Each show keeps its local time. Site time uses %1$s. Confirm within 15 minutes, by %2$s. New conflicts will be skipped.', 'gigpress')
		: __('Each show keeps its local time. Site time uses %1$s. No shows can move to these dates. This review expires at %2$s.', 'gigpress'),
		$record['timezone'], wp_date('Y-m-d H:i:s T', $record['expires']))); ?></p>
	<?php if (!empty($counts['conflict'])) : ?>
		<p><?php esc_html_e('Change the day count or cancel to adjust individual shows and review the selection again.', 'gigpress'); ?></p>
	<?php endif; ?>
	<?php gigpress_move_rows($record); ?>
	<div id="gp-move-actions" class="gp-bulk-actions" tabindex="-1">
		<?php if ($ready) gigpress_bulk_button($record, 'confirm', sprintf(_n('Move %s show', 'Move %s shows', $ready, 'gigpress'), number_format_i18n($ready)), true); ?>
		<?php gigpress_bulk_button($record, 'correct', __('Change dates', 'gigpress')); ?>
		<?php gigpress_bulk_button($record, 'cancel', __('Cancel', 'gigpress')); ?>
	</div>
	<?php
}

function gigpress_move_results(array $record): void {
	$state = gigpress_bulk_return_state($record['state']);
	$eligible = gigpress_bulk_restorable($record);
	?>
	<p role="status"><?php echo esc_html(gigpress_bulk_summary(array_count_values(array_column($record['rows'], 'status')),
		array_count_values(array_column($record['rows'], 'undo')), true)); ?></p>
	<p><?php echo esc_html(sprintf(__('This result expires on %s.', 'gigpress'), wp_date('Y-m-d H:i:s T', $record['expires']))); ?></p>
	<?php if ($eligible) : ?>
		<p><?php esc_html_e('Undo restores the original dates. Later edits or occupied dates will prevent the affected group from moving back.', 'gigpress'); ?></p>
	<?php endif; ?>
	<?php gigpress_move_rows($record); ?>
	<div id="gp-move-actions" class="gp-bulk-actions" tabindex="-1">
		<?php if ($eligible) gigpress_bulk_button($record, 'undo', isset($record['undo_attempts']) ? __('Retry failed Undo', 'gigpress') : __('Undo rescheduling', 'gigpress')); ?>
		<a class="button" href="<?php echo esc_url(gigpress_list_url($state)); ?>"><?php esc_html_e('Back to Shows', 'gigpress'); ?></a>
		<a href="<?php echo esc_url(gigpress_list_url($state, array('gp_move_history' => '1'))); ?>"><?php esc_html_e('Rescheduling history', 'gigpress'); ?></a>
	</div>
	<?php
}

function gigpress_move_screen(array $page): void {
	$record = $page['record'];
	$title = match ($record['stage']) {
		'draft' => __('Reschedule selected shows', 'gigpress'),
		'review' => __('Review new dates', 'gigpress'),
		'report' => __('Rescheduling results', 'gigpress'),
	};
	?>
	<div class="wrap gigpress gp-bulk gp-move">
		<h1><?php echo esc_html($title); ?></h1>
		<?php if (isset($page['error'])) : ?>
			<div id="gp-move-error" class="notice notice-error inline" role="alert"><p><?php echo esc_html($page['error']->get_error_message()); ?></p></div>
		<?php endif; ?>
		<p><strong><?php echo esc_html(sprintf(_n('%s selected show', '%s selected shows', count($record['ids']), 'gigpress'), number_format_i18n(count($record['ids'])))); ?></strong></p>
		<form action="<?php echo esc_url(gigpress_list_url(gigpress_bulk_return_state($record['state']))); ?>" method="post">
			<input type="hidden" name="gp_move" value="<?php echo esc_attr($record['token']); ?>" />
			<?php
			if ($record['stage'] === 'draft') gigpress_move_editor($record, $page['input'] ?? array(), $page['error'] ?? null);
			elseif ($record['stage'] === 'review') gigpress_move_preview($record);
			else gigpress_move_results($record);
			?>
			<input type="hidden" name="gp_complete" value="1" />
		</form>
	</div>
	<?php
}
