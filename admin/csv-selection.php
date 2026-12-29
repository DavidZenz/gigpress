<?php
/* Persist only exceptions to the default all-ready selection, one bounded page per POST. */
const GIGPRESS_CSV_REVIEW_PAGE_SIZE = 25;
const GIGPRESS_CSV_SELECTION_ACTIONS = array('import-previous', 'import-next', 'import-all', 'import-none', 'import-selection');

function gigpress_csv_review_issues(array $review): array {
	return $review['custom']['issues'] ?? $review['issues'] ?? array();
}

function gigpress_csv_review_screen(array $review, string $token, array $errors = array()): array {
	$result = array('publication' => $review['publication'] ?? 'draft', 'token' => $token, 'errors' => $errors, 'page' => $review['page'] ?? 1,
		'include_related' => $review['include_related'], 'accepted_count' => count($review['accepted']),
		'omitted' => $review['omitted'] ?? array());
	$first = 2 + ($result['page'] - 1) * GIGPRESS_CSV_REVIEW_PAGE_SIZE;
	foreach ($review['accepted'] as $record) {
		$row = $record['row'];
		if ($row >= $first && $row < $first + GIGPRESS_CSV_REVIEW_PAGE_SIZE && isset($record['description'])) {
			$result['clocks'][$row] = $record['description'];
		}
	}
	if (isset($review['custom'])) return $result + array('custom' => $review['custom']);
	$items = $review['issues'];
	foreach ($review['accepted'] as $record) {
		$row = $record['row'];
		$items[$row] = array('group' => 'ready', 'row' => $row, 'identity' => gigpress_csv_identity($record['values']));
	}
	ksort($items, SORT_NUMERIC);
	$result['preview'] = true;
	$result['items'] = array_values($items);
	if (!$review['accepted']) {
		$result['review_token'] = $token;
		$result['token'] = '';
	}
	return $result;
}

function gigpress_csv_select_rows(array $review, string $action, array $fields): ?array {
	$page = $review['page'];
	$total = count($review['accepted']) + count(gigpress_csv_review_issues($review));
	$pages = (int) ceil($total / GIGPRESS_CSV_REVIEW_PAGE_SIZE);
	if (($fields['selection_page'] ?? '') !== (string) $page || ($fields['selection_end'] ?? '') !== '1') return null;
	$first = 2 + ($page - 1) * GIGPRESS_CSV_REVIEW_PAGE_SIZE;
	$ready = array_fill_keys(array_column($review['accepted'], 'row'), true);
	$choices = $fields['selected'] ?? array();
	if (!is_array($choices) || !array_is_list($choices) || count($choices) > GIGPRESS_CSV_REVIEW_PAGE_SIZE) return null;
	$visible = array_intersect_key($ready, array_flip(range($first, $first + GIGPRESS_CSV_REVIEW_PAGE_SIZE - 1)));
	$omitted = $review['omitted'] + $visible;
	foreach ($choices as $row) {
		if (!is_string($row) || !isset($visible[$row]) || !isset($omitted[$row])) return null;
		unset($omitted[$row]);
	}
	switch ($action) {
		case 'import-all': $omitted = array(); break;
		case 'import-none': $omitted = $ready; break;
		case 'import-next': $page++; break;
		case 'import-previous': $page--; break;
	}
	if ($page < 1 || $page > $pages) return null;
	$review['page'] = $page;
	$review['omitted'] = $omitted;
	return $review;
}

function gigpress_csv_outcome_label(array $item): string {
	switch ($item['group']) {
		case 'ready': return __('Ready', 'gigpress');
		case 'duplicate': return !empty($item['show_id']) ? __('Already exists', 'gigpress') : __('Duplicate in file', 'gigpress');
		case 'conflict': return __('Conflict', 'gigpress');
		case 'rejected': return __('Invalid', 'gigpress');
		default: return __('Could not check', 'gigpress');
	}
}

function gigpress_csv_issue_html(array $item): string {
	$html = '<p>' . esc_html(($item['field'] === '' ? '' : $item['field'] . ' — ') . $item['reason'] . ' ' . $item['next_step']) . '</p>';
	if (!empty($item['show_id'])) {
		$url = add_query_arg(array('page' => 'gigpress-shows', 'scope' => 'all', 'view_show_id' => (int) $item['show_id']), admin_url('admin.php'));
		$html .= '<p><a href="' . esc_url($url) . '">' . esc_html__('View existing show', 'gigpress') . '</a></p>';
	}
	return $html . gigpress_csv_difference_html($item);
}

function gigpress_csv_difference_html(array $item): string {
	$html = '';
	if (!empty($item['differences'])) {
		$source = isset($item['earlier_row']) ? sprintf(__('Row %d', 'gigpress'), $item['earlier_row']) : (isset($item['show_id']) ? __('Saved show', 'gigpress') : __('Saved venue', 'gigpress'));
		$html .= '<table class="widefat striped gp-csv-values"><thead><tr><th scope="col">' . esc_html__('Field', 'gigpress') .
			'</th><th scope="col">' . esc_html($source) . '</th><th scope="col">' . esc_html__('This row', 'gigpress') . '</th></tr></thead><tbody>';
		foreach ($item['differences'] as $label => $pair) {
			$html .= '<tr><th scope="row">' . esc_html($label) . '</th>';
			foreach ($pair as $value) $html .= '<td>' . esc_html($value === '' ? __('(blank)', 'gigpress') : $value) . '</td>';
			$html .= '</tr>';
		}
		$html .= '</tbody></table>';
	}
	return $html;
}

function gigpress_csv_choice(array $result, int $row): void {
	if (isset($result['clocks'][$row])) echo '<p class="description gp-tour-clock">' . esc_html($result['clocks'][$row]) . '</p>';
	?>
	<label class="gp-csv-choice"><input type="checkbox" name="selected[]" value="<?php echo $row; ?>" <?php checked(!isset($result['omitted'][$row])); ?> />
		<?php echo esc_html(sprintf(__('Select row %d', 'gigpress'), $row)); ?></label>
	<?php
}

function gigpress_csv_review_intent(array $result): void {
	$public = ($result['publication'] ?? 'draft') === 'published';
	echo '<p class="gp-import-intent"><strong>' . esc_html($public ? __('Publish immediately', 'gigpress') : __('Import as drafts', 'gigpress'))
		. '</strong> — ' . esc_html($public ? __('Selected shows will be public on confirmation.', 'gigpress')
			: __('Selected shows will stay private until a publisher releases them.', 'gigpress')) . '</p>';
	echo '<p class="description">' . esc_html__('To change this choice, cancel and upload the file again.', 'gigpress') . '</p>';
}

function gigpress_csv_selection_start(array $result): void {
	gigpress_csv_review_intent($result);
	$ready = $result['accepted_count'];
	$selected = $ready - count($result['omitted']);
	$hasIssues = isset($result['custom']) ? !empty($result['custom']['issues']) : count($result['items']) > $ready;
	if ($hasIssues) echo gigpress_csv_report_form($result['review_token'] ?? $result['token'], false);
	?>
	<form method="post" class="gp-csv-selection">
		<?php gigpress_csv_step_fields($result['review_token'] ?? $result['token']); ?>
		<input type="hidden" name="selection_page" value="<?php echo (int) $result['page']; ?>" />
		<?php if ($ready) : ?>
			<p role="status" aria-live="polite"><?php echo esc_html__('Selected across all pages', 'gigpress'); ?> —
				<strong class="gp-csv-total"><?php echo (int) $selected; ?></strong> / <?php echo (int) $ready; ?></p>
			<div class="gp-csv-actions">
				<button class="button" name="gpaction" value="import-all" formnovalidate><?php esc_html_e('Select all ready', 'gigpress'); ?></button>
				<button class="button" name="gpaction" value="import-none" formnovalidate><?php esc_html_e('Clear selection', 'gigpress'); ?></button>
				<button class="button" name="gpaction" value="import-selection" formnovalidate><?php esc_html_e('Update selection', 'gigpress'); ?></button>
			</div>
			<p class="description"><?php esc_html_e('Changing pages saves your choices. Use Update selection to check the total before importing.', 'gigpress'); ?></p>
		<?php endif; ?>
	<?php
}

function gigpress_csv_selection_end(array $result, int $total): void {
	$pages = (int) ceil($total / GIGPRESS_CSV_REVIEW_PAGE_SIZE);
	$page = $result['page'];
	$ready = $result['accepted_count'];
	$custom = $result['custom'] ?? null;
	?>
		<?php if ($pages > 1) : ?>
			<div class="gp-csv-actions">
				<?php if ($page > 1) : ?><button class="button" name="gpaction" value="import-previous" formnovalidate><?php esc_html_e('Previous', 'gigpress'); ?></button><?php endif; ?>
				<?php echo esc_html(sprintf(__('Page %1$d of %2$d', 'gigpress'), $page, $pages)); ?>
				<?php if ($page < $pages) : ?><button class="button" name="gpaction" value="import-next" formnovalidate><?php esc_html_e('Next', 'gigpress'); ?></button><?php endif; ?>
			</div>
		<?php endif; ?>
		<?php if ($ready && !empty($custom['ambiguous'])) : ?>
			<p><label><input type="checkbox" name="confirm_dates" value="y" required />
				<?php echo esc_html(sprintf(__('I checked the ambiguous dates and confirm %s for this file.', 'gigpress'), $custom['format'])); ?></label></p>
		<?php endif; ?>
		<input type="hidden" name="selection_end" value="1" />
		<div class="gp-csv-actions">
			<?php if ($ready && gigpress_csv_can_import($result['publication'] ?? 'draft')) : ?>
				<button class="button button-primary" name="gpaction" value="import-confirm"><?php
					echo esc_html(($result['publication'] ?? 'draft') === 'published'
						? __('Import and publish selected rows', 'gigpress') : __('Import selected rows as drafts', 'gigpress'));
				?></button>
			<?php elseif ($ready) : ?>
				<p><?php echo esc_html(gigpress_publication_denied()); ?></p>
			<?php endif; ?>
			<?php if ($custom) : ?><button class="button" name="gpaction" value="import-back" formnovalidate><?php esc_html_e('Back to mapping', 'gigpress'); ?></button><?php endif; ?>
			<button class="button" name="gpaction" value="import-cancel" formnovalidate><?php esc_html_e('Cancel review', 'gigpress'); ?></button>
		</div>
	</form>
	<?php
}
