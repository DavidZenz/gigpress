<?php
/** Native form controls keep review and confirmation usable without JavaScript. */
function gigpress_move_editor(array $record, array $input): void {
	$offset = $record['offset'] ?? 1;
	$direction = $input['gp_direction'] ?? ($offset < 0 ? 'earlier' : 'later');
	$days = $input['gp_days'] ?? (string) abs($offset);
	?>
	<p><?php echo esc_html(sprintf(__('Move the start and end by the same number of calendar days. Times stay local to %s. Shows without a time stay untimed.', 'gigpress'), wp_timezone_string())); ?></p>
	<div class="gp-bulk-fields gp-bulk-inputs">
		<label><?php esc_html_e('Direction', 'gigpress'); ?>
			<select name="gp_direction">
				<option value="later" <?php selected($direction === 'later'); ?>><?php esc_html_e('Later', 'gigpress'); ?></option>
				<option value="earlier" <?php selected($direction === 'earlier'); ?>><?php esc_html_e('Earlier', 'gigpress'); ?></option>
			</select>
		</label>
		<label><?php esc_html_e('Number of days', 'gigpress'); ?>
			<input name="gp_days" type="text" inputmode="numeric" maxlength="7" value="<?php echo esc_attr(is_string($days) ? $days : ''); ?>" />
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
		'occupied' => sprintf(__('Show #%d already has this artist, venue, date and time.', 'gigpress'), $row['match']),
		'linked' => __('Another show in this group cannot move.', 'gigpress'),
		'stale' => __('This show or its details changed. Review it again from Shows.', 'gigpress'),
		default => '',
	};
}

function gigpress_move_date_label(array $dates, ?string $time): string {
	$span = $dates['show_date'];
	if ($dates['show_expire'] !== $span) $span .= ' – ' . $dates['show_expire'];
	return $span . ' · ' . (gigpress_time_is_unspecified($time) ? __('Time not specified', 'gigpress') : $time);
}

function gigpress_move_rows(array $record): void {
	?>
	<p><a href="#gp-move-actions"><?php esc_html_e('Jump to actions', 'gigpress'); ?></a></p>
	<?php foreach ($record['rows'] as $row) : ?>
		<section class="gp-bulk-row">
			<h2><?php echo esc_html($row['label']); ?></h2>
			<?php if (!empty($row['linked'])) : ?>
				<p><?php echo esc_html(sprintf(__('Group %d · These shows must move together.', 'gigpress'), $row['group'])); ?></p>
			<?php endif; ?>
			<div class="gp-move-dates">
				<?php if (isset($row['original'])) : ?>
					<div><strong><?php esc_html_e('Original dates', 'gigpress'); ?></strong>
						<?php echo esc_html(gigpress_move_date_label($row['original'], $row['time'])); ?></div>
				<?php endif; ?>
				<?php if (isset($row['target'])) : ?>
					<div><strong><?php esc_html_e('Proposed dates', 'gigpress'); ?></strong>
						<?php echo esc_html(gigpress_move_date_label($row['target'], $row['time'])); ?></div>
				<?php endif; ?>
			</div>
			<p><strong><?php echo esc_html($row['status'] === 'pending' ? __('Will move', 'gigpress') : __('Will skip', 'gigpress')); ?></strong>
				<?php echo esc_html(gigpress_move_reason($row)); ?></p>
		</section>
	<?php endforeach;
}

function gigpress_move_preview(array $record): void {
	$counts = array_count_values(array_column($record['rows'], 'status'));
	$ready = $counts['pending'] ?? 0;
	?>
	<p><?php echo esc_html(sprintf(__('Will move %1$d · Will skip %2$d', 'gigpress'), $ready, $counts['conflict'] ?? 0)); ?></p>
	<p><?php echo esc_html(sprintf(__('Local dates in %1$s. Confirm within 15 minutes, by %2$s. New conflicts will be skipped.', 'gigpress'),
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

function gigpress_move_screen(array $page): void {
	$record = $page['record'];
	$title = $record['stage'] === 'draft' ? __('Reschedule selected shows', 'gigpress') : __('Review new dates', 'gigpress');
	?>
	<div class="wrap gigpress gp-bulk gp-move">
		<h1><?php echo esc_html($title); ?></h1>
		<?php if (isset($page['error'])) : ?>
			<div class="notice notice-error inline" role="alert"><p><?php echo esc_html($page['error']->get_error_message()); ?></p></div>
		<?php endif; ?>
		<p><strong><?php echo esc_html(sprintf(_n('%s selected show', '%s selected shows', count($record['ids']), 'gigpress'), number_format_i18n(count($record['ids'])))); ?></strong></p>
		<form action="<?php echo esc_url(gigpress_list_url($record['state'])); ?>" method="post">
			<input type="hidden" name="gp_move" value="<?php echo esc_attr($record['token']); ?>" />
			<?php
			if ($record['stage'] === 'draft') gigpress_move_editor($record, $page['input'] ?? array());
			else gigpress_move_preview($record);
			?>
			<input type="hidden" name="gp_complete" value="1" />
		</form>
	</div>
	<?php
}
