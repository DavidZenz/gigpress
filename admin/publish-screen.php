<?php
function gigpress_publish_summary(array $counts): string {
	return sprintf(__('Published %1$d · Skipped %2$d · Failed %3$d', 'gigpress'),
		$counts['published'] ?? 0, $counts['conflict'] ?? 0, $counts['failed'] ?? 0);
}

function gigpress_publish_outcome(array $row): string {
	return match ($row['status']) {
		'published' => __('Published', 'gigpress'),
		'pending' => __('Ready to publish', 'gigpress'),
		'failed' => __('Failed to save. The show remains a draft.', 'gigpress'),
		default => match ($row['reason'] ?? '') {
			'published' => __('Skipped — already published.', 'gigpress'),
			'scheduled' => __('Skipped — already scheduled for announcement.', 'gigpress'),
			'stale' => __('Skipped — the show or its local time changed. Select it again for a new review.', 'gigpress'),
			'clock' => sprintf(__('Skipped — %s', 'gigpress'), $row['problem']),
			default => __('Skipped — this show or a required artist, venue or tour is unavailable.', 'gigpress'),
		},
	};
}

function gigpress_publish_screen(array $record): void {
	if (!gigpress_can_publish_shows()) {
		echo '<div class="notice notice-error" role="alert"><p>' . esc_html(gigpress_publication_denied()) . '</p></div>';
		return;
	}
	$review = $record['stage'] === 'review';
	$counts = array_count_values(array_column($record['rows'], 'status'));
	$ready = $counts['pending'] ?? 0;
	$state = gigpress_bulk_return_state($record['state']);
	$expires = wp_date('Y-m-d H:i:s T', $record['expires']);
	?>
	<div class="wrap gigpress gp-bulk gp-publish">
		<h1><?php echo esc_html($review ? __('Review draft publication', 'gigpress') : __('Publication results', 'gigpress')); ?></h1>
		<?php if ($review) : ?>
			<p><strong><?php echo esc_html(sprintf(__('Selected %1$d · Ready to publish %2$d · Skipped %3$d', 'gigpress'),
				count($record['ids']), $ready, $counts['conflict'] ?? 0)); ?></strong></p>
			<?php if ($ready) : ?>
				<p><?php esc_html_e('Confirming makes the dates marked ready public immediately. Linked posts stay unchanged. Publication cannot be undone. Changed dates will be skipped.', 'gigpress'); ?></p>
			<?php else : ?>
				<p role="status"><?php esc_html_e('No selected drafts are ready. Return to Shows to make a new selection.', 'gigpress'); ?></p>
			<?php endif; ?>
			<p><?php echo esc_html(sprintf(__('Review these local times and dates before %s. This review lasts up to 15 minutes.', 'gigpress'), $expires)); ?></p>
		<?php else : ?>
			<p role="status"><strong><?php echo esc_html(gigpress_publish_summary($counts)); ?></strong></p>
			<p><?php echo esc_html(sprintf(__('This private result is available in Publication history for 24 hours, until %s.', 'gigpress'), $expires)); ?></p>
			<?php if (isset($record['retried'])) : ?>
				<p><?php esc_html_e('The failed drafts have already been reviewed again. Check publication history for the latest result.', 'gigpress'); ?></p>
			<?php endif; ?>
		<?php endif; ?>
		<?php if (count($record['rows']) > 5) : ?>
			<a href="#gp-publish-actions"><?php esc_html_e('Skip to actions', 'gigpress'); ?></a>
		<?php endif; ?>
		<?php foreach ($record['rows'] as $row) : ?>
			<div class="gp-bulk-row">
				<h2><?php echo esc_html($row['label']); ?></h2>
				<?php if (isset($row['dates'])) : ?><p><?php echo esc_html($row['dates'] . ' · ' . $row['performance']); ?></p><?php endif; ?>
				<?php if (!empty($row['clock'])) : ?><p><?php echo nl2br(esc_html($row['clock'])); ?></p><?php endif; ?>
				<strong><?php echo esc_html(gigpress_publish_outcome($row)); ?></strong>
			</div>
		<?php endforeach; ?>
		<form class="gp-bulk-actions" id="gp-publish-actions" tabindex="-1" action="<?php echo esc_url(gigpress_list_url($state)); ?>" method="post">
			<input type="hidden" name="gp_publish" value="<?php echo esc_attr($record['token']); ?>" />
			<?php if ($review) : ?>
				<?php if ($ready) gigpress_bulk_button($record, 'confirm', sprintf(_n('Publish %s draft now', 'Publish %s drafts now', $ready, 'gigpress'), number_format_i18n($ready)), true); ?>
				<?php gigpress_bulk_button($record, 'cancel', __('Cancel', 'gigpress')); ?>
			<?php else : ?>
				<?php if (gigpress_bulk_failures($record)) gigpress_bulk_button($record, 'retry', __('Review failed drafts', 'gigpress'), true); ?>
				<a href="<?php echo esc_url(gigpress_list_url($state, array('gp_publish_history' => '1'))); ?>"><?php esc_html_e('Publication history', 'gigpress'); ?></a>
			<?php endif; ?>
			<a href="<?php echo esc_url(gigpress_list_url($state)); ?>"><?php esc_html_e('Back to Shows', 'gigpress'); ?></a>
			<input type="hidden" name="gp_complete" value="1" />
		</form>
	</div>
	<?php
}
