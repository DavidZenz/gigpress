<?php
/* All steps are ordinary POST forms. Source cells are displayed as text, never submitted for import. */
function gigpress_csv_step_fields(string $token): void {
	echo gigpress_csv_nonce_field('gigpress-csv-confirm');
	echo '<input type="hidden" name="review_token" value="' . esc_attr($token) . '" />';
}

function gigpress_csv_profile_manager(array $result): void {
	if (!gigpress_csv_user_can_manage()) return;
	$profiles = gigpress_csv_profiles();
	if ($result) {
		$class = isset($result['error']) ? 'notice-error' : 'notice-success';
		echo '<div class="notice ' . $class . ' inline" role="status"><p>' . esc_html($result['error'] ?? $result['message']) . '</p></div>';
	}
	if (!$profiles) return;
	?>
	<details class="gp-csv-profiles" <?php if ($result) echo 'open'; ?>>
		<summary><?php esc_html_e('Manage my mapping profiles', 'gigpress'); ?></summary>
		<p><?php esc_html_e('Choose Map custom CSV to use a profile. Renaming or deleting a profile leaves your shows unchanged.', 'gigpress'); ?></p>
		<?php foreach ($profiles as $id => $profile) : ?>
			<form method="post" class="gp-csv-actions">
				<?php echo gigpress_csv_nonce_field('gigpress-csv-profile-' . $id); ?>
				<input type="hidden" name="profile_id" value="<?php echo esc_attr($id); ?>" />
				<label><?php esc_html_e('Profile name', 'gigpress'); ?>
					<input type="text" name="profile_name" maxlength="80" value="<?php echo esc_attr($profile['name']); ?>" required />
				</label>
				<button class="button" name="gpaction" value="profile-rename"><?php esc_html_e('Rename', 'gigpress'); ?></button>
				<label><input type="checkbox" name="confirm_delete" value="y" /> <?php echo esc_html(sprintf(__('Delete “%s”', 'gigpress'), $profile['name'])); ?></label>
				<button class="button" name="gpaction" value="profile-delete" formnovalidate><?php esc_html_e('Delete profile', 'gigpress'); ?></button>
			</form>
		<?php endforeach; ?>
	</details>
	<?php
}

function gigpress_csv_render_custom(array $result): void {
	$custom = $result['custom'];
	$mapping = $custom['stage'] === 'map';
	$table = gigpress_csv_source($custom['text'], $custom['separator']);
	?>
	<section id="gp-import-review" class="gp-custom-csv" tabindex="-1" aria-labelledby="gp-custom-title">
		<ol class="gp-csv-steps" aria-label="<?php esc_attr_e('Custom CSV import', 'gigpress'); ?>">
			<?php foreach (array(__('Upload', 'gigpress'), __('Map columns', 'gigpress'), __('Review', 'gigpress'), __('Import', 'gigpress')) as $i => $step) : ?>
				<li<?php if ($i === ($mapping ? 1 : 2)) echo ' aria-current="step"'; ?>><?php echo esc_html(($i + 1) . '. ' . $step); ?></li>
			<?php endforeach; ?>
		</ol>
		<h4 id="gp-custom-title"><?php echo esc_html($mapping ? __('Map custom CSV columns', 'gigpress') : __('Review CSV import', 'gigpress')); ?></h4>
		<p class="description"><?php esc_html_e('No shows have been changed. This session expires 15 minutes after upload.', 'gigpress'); ?>
			<?php echo esc_html($result['include_related'] ? __('Related posts are enabled.', 'gigpress') : __('Related posts are excluded.', 'gigpress')); ?></p>
		<?php
		$errors = $result['errors'];
		if ($table['error']) $errors[] = trim($table['error'] . ' ' . ($table['next_step'] ?? ''));
		if ($errors) {
			echo '<div class="notice notice-error inline" role="alert">';
			foreach ($errors as $error) echo '<p>' . esc_html($error) . '</p>';
			echo '</div>';
		}
		if ($mapping) gigpress_csv_render_mapping($result, $table);
		elseif (!$table['error']) gigpress_csv_render_mapped_review($result, $table);
		?>
	</section>
	<?php
}

function gigpress_csv_render_mapping(array $result, array $table): void {
	$custom = $result['custom'];
	$profiles = gigpress_csv_profiles();
	$active = $profiles[$custom['profile'] ?? ''] ?? null;
	$labels = array('comma' => __('Comma', 'gigpress'), 'semicolon' => __('Semicolon', 'gigpress'), 'tab' => __('Tab', 'gigpress'));
	?>
	<?php if (!empty($result['message'])) echo '<p class="notice notice-success inline" role="status">' . esc_html($result['message']) . '</p>'; ?>
	<?php if ($profiles) : ?>
	<form method="post" class="gp-csv-actions">
		<?php gigpress_csv_step_fields($result['token']); ?>
		<label for="gp-profile"><?php esc_html_e('My mapping profiles', 'gigpress'); ?></label>
		<select id="gp-profile" name="profile_id">
			<?php foreach ($profiles as $id => $profile) : ?>
				<option value="<?php echo esc_attr($id); ?>" <?php selected($custom['profile'] ?? '', $id); ?>><?php echo esc_html($profile['name']); ?></option>
			<?php endforeach; ?>
		</select>
		<button class="button" name="gpaction" value="profile-apply"><?php esc_html_e('Apply profile', 'gigpress'); ?></button>
	</form>
	<?php endif; ?>
	<?php if (!empty($custom['changed'])) : ?>
		<p class="notice notice-warning inline" role="alert"><?php esc_html_e('The column layout has changed. Saved assignments were cleared. Check the separator, every column and the date format.', 'gigpress'); ?></p>
	<?php elseif ($active) : ?>
		<p><?php echo esc_html(sprintf(__('Applied profile — %s', 'gigpress'), $active['name'])); ?></p>
	<?php endif; ?>
	<form method="post" class="gp-csv-actions">
		<?php gigpress_csv_step_fields($result['token']); ?>
		<label for="gp-separator"><?php esc_html_e('Separator', 'gigpress'); ?></label>
		<select id="gp-separator" name="separator">
			<?php if (!$custom['separator']) echo '<option value="">' . esc_html__('Choose a separator', 'gigpress') . '</option>'; ?>
			<?php foreach ($labels as $value => $label) : ?>
				<option value="<?php echo esc_attr($value); ?>" <?php selected($custom['separator'], $value); ?>><?php echo esc_html($label); ?></option>
			<?php endforeach; ?>
		</select>
		<button class="button" name="gpaction" value="import-separator"><?php esc_html_e('Apply separator', 'gigpress'); ?></button>
		<?php if ($table['error']) : ?>
			<button class="button" name="gpaction" value="import-cancel"><?php esc_html_e('Cancel', 'gigpress'); ?></button>
		<?php endif; ?>
	</form>
	<?php
	if ($table['error']) return;
	$headers = $table['headers'];
	$samples = array_slice($table['rows'], 0, 5);
	?>
	<p class="description"><?php echo esc_html(sprintf(__('Current separator — %s. Applying another separator resets the mapping.', 'gigpress'), $labels[$custom['separator']])); ?></p>
	<p class="description"><?php esc_html_e('Scroll across the sample to see more columns.', 'gigpress'); ?></p>
	<div class="gp-csv-reference-wrap" role="region" aria-label="<?php esc_attr_e('CSV sample rows', 'gigpress'); ?>" tabindex="0">
		<table class="widefat striped gp-csv-samples">
			<caption><?php echo esc_html(sprintf(_n('First %d record', 'First %d records', count($samples), 'gigpress'), count($samples))); ?></caption>
			<thead><tr><th scope="col"><?php esc_html_e('Row', 'gigpress'); ?></th>
				<?php foreach ($headers as $i => $header) echo '<th scope="col">' . esc_html(($i + 1) . '. ' . $header) . '</th>'; ?>
			</tr></thead>
			<tbody>
			<?php foreach ($samples as $index => $cells) : ?>
				<tr><th scope="row"><?php echo (int) $index + 2; ?></th>
				<?php foreach ($headers as $i => $header) echo '<td>' . esc_html($cells[$i] ?? '') . '</td>'; ?>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<form method="post">
		<?php gigpress_csv_step_fields($result['token']); ?>
		<h4><?php esc_html_e('Match fields', 'gigpress'); ?></h4>
		<p><?php esc_html_e('Check the suggested matches. Map Date, Artist, Venue, City and Country once each. Ignore any columns you do not need.', 'gigpress'); ?></p>
		<p><label for="gp-date-format"><?php esc_html_e('Date format for all dates', 'gigpress'); ?></label>
			<select id="gp-date-format" name="date_format" required>
				<option value=""><?php esc_html_e('Choose a format', 'gigpress'); ?></option>
				<?php foreach (GIGPRESS_CSV_DATE_FORMATS as $label => $pattern) : ?>
					<option <?php selected($custom['format'], $label); ?> value="<?php echo esc_attr($label); ?>"><?php echo esc_html($label . ' · ' . gmdate($pattern, gmmktime(0, 0, 0, 4, 3, 2026))); ?></option>
				<?php endforeach; ?>
			</select></p>
		<p class="description"><?php esc_html_e('Examples show 3 April 2026. Use two-letter country codes and 24-hour times with optional seconds. Leave Time blank for an unspecified start.', 'gigpress'); ?></p>
		<table class="widefat striped gp-csv-map">
			<thead><tr><th scope="col"><?php esc_html_e('Source column', 'gigpress'); ?></th><th scope="col"><?php esc_html_e('Example', 'gigpress'); ?></th><th scope="col"><?php esc_html_e('GigPress field', 'gigpress'); ?></th></tr></thead>
			<tbody>
			<?php foreach ($headers as $i => $label) :
				$destination = is_string($custom['map'][$i] ?? null) ? $custom['map'][$i] : '';
				?>
				<tr>
					<th scope="row"><label for="gp-map-<?php echo (int) $i; ?>"><?php echo esc_html(($i + 1) . '. ' . ($label === '' ? __('Unnamed column', 'gigpress') : $label)); ?></label></th>
					<td><?php echo esc_html($samples[0][$i] ?? ''); ?></td>
					<td><select id="gp-map-<?php echo (int) $i; ?>" name="mapping[<?php echo (int) $i; ?>]" required>
						<option value=""><?php esc_html_e('Resolve this match', 'gigpress'); ?></option>
						<option value="-" <?php selected($destination, '-'); ?>><?php esc_html_e('Ignore', 'gigpress'); ?></option>
						<?php foreach (gigpress_csv_columns() as $field) : ?>
							<option <?php selected($destination, $field); ?> value="<?php echo esc_attr($field); ?>"><?php echo esc_html($field); ?></option>
						<?php endforeach; ?>
					</select></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php if (!empty($custom['changed'])) : ?>
			<p><label><input type="checkbox" required name="confirm_layout" value="y" /> <?php esc_html_e('I checked the new column layout.', 'gigpress'); ?></label></p>
		<?php endif; ?>
		<details class="gp-csv-profiles">
			<summary><?php esc_html_e('Save this mapping', 'gigpress'); ?></summary>
			<p class="description"><?php esc_html_e('Only you can use this profile on this site. It saves the layout, separator, date format and field choices. Show data stays out of the profile.', 'gigpress'); ?></p>
			<div class="gp-csv-actions">
				<label><?php esc_html_e('New profile name', 'gigpress'); ?> <input type="text" name="profile_name" maxlength="80" /></label>
				<button class="button" name="gpaction" value="profile-save"><?php esc_html_e('Save new profile', 'gigpress'); ?></button>
				<?php if ($active) : ?>
					<button class="button" name="gpaction" value="profile-update"><?php echo esc_html(sprintf(__('Update “%s”', 'gigpress'), $active['name'])); ?></button>
				<?php endif; ?>
			</div>
		</details>
		<div class="gp-csv-actions">
			<button class="button button-primary" name="gpaction" value="import-map"><?php esc_html_e('Review mapped shows', 'gigpress'); ?></button>
			<button class="button" name="gpaction" value="import-cancel" formnovalidate><?php esc_html_e('Cancel', 'gigpress'); ?></button>
		</div>
	</form>
	<?php
}

function gigpress_csv_render_mapped_review(array $result, array $table): void {
	$custom = $result['custom'];
	$labels = array('ready' => __('Ready', 'gigpress'), 'duplicate' => __('Duplicate', 'gigpress'), 'conflict' => __('Conflict', 'gigpress'),
		'rejected' => __('Rejected', 'gigpress'), 'failed' => __('Could not check', 'gigpress'));
	$pages = (int) ceil(count($table['rows']) / GIGPRESS_CSV_REVIEW_PAGE_SIZE);
	$page = min($pages, max(1, $result['page']));
	$start = ($page - 1) * GIGPRESS_CSV_REVIEW_PAGE_SIZE;
	$ready = $result['accepted_count'];
	?>
	<p><?php echo esc_html(sprintf(__('%1$d ready · %2$d skipped · Dates read as %3$s', 'gigpress'), $ready, count($custom['issues']), $custom['format'])); ?></p>
	<p><?php esc_html_e('Only ready rows across all pages will be imported. Existing shows are never overwritten. Open a row to compare each mapped value.', 'gigpress'); ?></p>
	<?php if ($custom['ambiguous']) : ?>
		<p class="notice notice-warning inline"><?php
			echo esc_html(sprintf(_n('Check the day and month on the ambiguous date in row %2$d.', 'Check the day and month on %1$d ambiguous rows, starting at row %2$d.', count($custom['ambiguous']), 'gigpress'), count($custom['ambiguous']), array_key_first($custom['ambiguous'])));
		?></p>
	<?php endif; ?>
	<?php foreach (array_slice($table['rows'], $start, GIGPRESS_CSV_REVIEW_PAGE_SIZE, true) as $index => $cells) :
		$row = $index + 2;
		$record = gigpress_csv_map_record($cells, $custom['map'], $custom['format'], $row);
		$issue = $custom['issues'][$row] ?? null;
		$identity = $record['identity'] ?? gigpress_csv_identity($record);
		?>
		<details class="gp-csv-row" <?php if ($index === $start) echo 'open'; ?>>
			<summary><?php echo esc_html(sprintf(__('Row %1$d · %2$s', 'gigpress'), $row, $labels[$issue['group'] ?? 'ready']) . ($identity === '' ? '' : ' — ' . $identity)); ?></summary>
			<?php if ($issue) echo '<p>' . esc_html(($issue['field'] === '' ? '' : $issue['field'] . ' — ') . $issue['reason'] . ' ' . $issue['next_step']) . '</p>'; ?>
			<?php if (isset($custom['ambiguous'][$row])) echo '<p>' . esc_html__('Day and month could be reversed. Check the interpreted date.', 'gigpress') . '</p>'; ?>
			<table class="widefat striped gp-csv-values">
				<thead><tr><th scope="col"><?php esc_html_e('GigPress field', 'gigpress'); ?></th><th scope="col"><?php esc_html_e('Original', 'gigpress'); ?></th><th scope="col"><?php esc_html_e('Interpreted', 'gigpress'); ?></th></tr></thead>
				<tbody>
				<?php foreach ($custom['map'] as $i => $field) :
					if ($field === '-') continue;
					$value = $record[$field] ?? null;
					if ($field === 'Time' && $value === '') $value = __('Unspecified', 'gigpress');
					if ($field === 'Status' && $value !== null) $value = $value === '' ? 'active' : strtolower($value);
					if ($field === 'Related URL' || ($field === 'Related ID' && !$result['include_related'])) $value = __('Ignored', 'gigpress');
					?>
					<tr><th scope="row"><?php echo esc_html($field); ?></th><td><?php echo esc_html($cells[$i] ?? ''); ?></td><td><?php echo esc_html($value ?? '—'); ?></td></tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</details>
	<?php endforeach; ?>
	<?php if ($pages > 1) : ?>
		<form method="post" class="gp-csv-actions">
			<?php gigpress_csv_step_fields($result['token']); ?>
			<input type="hidden" name="gpaction" value="import-page" />
			<?php if ($page > 1) : ?><button class="button" name="review_page" value="<?php echo $page - 1; ?>"><?php esc_html_e('Previous', 'gigpress'); ?></button><?php endif; ?>
			<?php echo esc_html(sprintf(__('Page %1$d of %2$d', 'gigpress'), $page, $pages)); ?>
			<?php if ($page < $pages) : ?><button class="button" name="review_page" value="<?php echo $page + 1; ?>"><?php esc_html_e('Next', 'gigpress'); ?></button><?php endif; ?>
		</form>
	<?php endif; ?>
	<form method="post">
		<?php gigpress_csv_step_fields($result['token']); ?>
		<?php if ($ready && $custom['ambiguous']) : ?>
			<p><label><input type="checkbox" name="confirm_dates" value="y" required />
				<?php echo esc_html(sprintf(__('I checked the ambiguous dates and confirm %s for this file.', 'gigpress'), $custom['format'])); ?></label></p>
		<?php endif; ?>
		<div class="gp-csv-actions">
			<?php if ($ready) : ?>
				<button class="button button-primary" name="gpaction" value="import-confirm"><?php echo esc_html(sprintf(_n('Import %d ready row', 'Import %d ready rows', $ready, 'gigpress'), $ready)); ?></button>
			<?php endif; ?>
			<button class="button" name="gpaction" value="import-back" formnovalidate><?php esc_html_e('Back to mapping', 'gigpress'); ?></button>
			<button class="button" name="gpaction" value="import-cancel" formnovalidate><?php esc_html_e('Cancel review', 'gigpress'); ?></button>
		</div>
	</form>
	<?php
}
