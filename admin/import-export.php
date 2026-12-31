<?php
require_once __DIR__ . '/csv-custom-view.php';

function gigpress_csv_render_import_result(array $result): string {
	$records = is_array($result['records'] ?? null) ? $result['records'] : array();
	$groups = array('imported' => array(), 'duplicate' => array(), 'conflict' => array(), 'rejected' => array(), 'failed' => array(), 'skipped' => array());
	foreach ($groups as $group => $_) if (is_array($records[$group] ?? null)) $groups[$group] = $records[$group];
	$counts = array_map('count', $groups);
	$labels = array('imported' => __('imported', 'gigpress'), 'duplicate' => __('duplicates', 'gigpress'), 'conflict' => __('conflicts', 'gigpress'), 'rejected' => __('rejected', 'gigpress'), 'failed' => __('failed', 'gigpress'), 'skipped' => __('skipped', 'gigpress'));
	$available = array();
	if (gigpress_csv_user_can_manage()) {
		global $wpdb;
		$ids = array();
		foreach (array('imported', 'duplicate') as $group) foreach ($groups[$group] as $item) {
			$id = gigpress_list_positive_id($item['show_id'] ?? null);
			if ($id) $ids[$id] = $id;
		}
		if ($ids) $available = array_fill_keys((array) $wpdb->get_col('SELECT show_id FROM ' . GIGPRESS_SHOWS . " WHERE show_status != 'deleted' AND show_id IN (" . implode(',', $ids) . ')'), true);
	}
	$html = '<section id="gp-import-result" tabindex="-1" class="gigpress-csv-results" aria-labelledby="gp-csv-result-heading"><h4 id="gp-csv-result-heading">' . esc_html__('Import results', 'gigpress') . '</h4><p class="gp-csv-result-counts">';
	$summary = array(); foreach ($counts as $group => $count) $summary[] = $count . ' ' . $labels[$group];
	$html .= esc_html(implode(' · ', $summary)) . '</p>';
	if ($counts['imported']) {
		$html .= '<p class="gp-import-intent" role="status">' . esc_html(($result['publication'] ?? 'draft') === 'published'
			? __('Imported shows are public. Existing shows were left unchanged.', 'gigpress')
			: __('Imported shows were saved as drafts. Find them in Shows by choosing Drafts under Publication.', 'gigpress')) . '</p>';
	}
	if (!empty($result['review_skipped']) || !empty($result['unselected'])) {
		$html .= '<p>' . esc_html(sprintf(_n('%1$d skipped during review · %2$d ready row left unselected',
			'%1$d skipped during review · %2$d ready rows left unselected', $result['unselected'], 'gigpress'),
			$result['review_skipped'], $result['unselected'])) . '</p>';
	}
	if (!empty($result['report_token'])) $html .= gigpress_csv_report_form($result['report_token'], true);
	if (!empty($result['report_error'])) $html .= '<p role="alert">' . esc_html($result['report_error']) . '</p>';
	$fileError = $result['file_error'] ?? null;
	if (is_array($fileError)) {
		$html .= '<p class="notice notice-error">' . esc_html((string) ($fileError['reason'] ?? __('The file could not be imported.', 'gigpress')));
		if (!empty($fileError['name'])) $html .= ' ' . esc_html(sprintf(__('File: %s.', 'gigpress'), (string) $fileError['name']));
		$html .= '</p>';
		if (!empty($fileError['next_step'])) $html .= '<p>' . esc_html((string) $fileError['next_step']) . '</p>';
	}
	foreach ($groups as $group => $items) {
		if (!$items) continue;
		$html .= '<details class="gp-csv-result-group gp-csv-result-' . esc_attr($group) . '"><summary>' . esc_html(ucfirst($labels[$group]) . ' (' . count($items) . ')') . '</summary><ul>';
		foreach ($items as $item) {
			$item = is_array($item) ? $item : array();
			$detail = sprintf(__('Row %1$d: %2$s', 'gigpress'), (int) ($item['row'] ?? 0), (string) ($item['identity'] ?? ''));
			if (!empty($item['field'])) $detail .= ' — ' . (string) $item['field'];
			if (!empty($item['reason'])) $detail .= ' — ' . (string) $item['reason'];
			$html .= '<li><p>' . esc_html($detail) . '</p>';
			if (!empty($item['next_step'])) $html .= '<p>' . esc_html((string) $item['next_step']) . '</p>';
			if (!empty($item['differences'])) $html .= gigpress_csv_difference_html($item);
			$id = (int) ($item['show_id'] ?? 0);
			if (in_array($group, array('imported', 'duplicate'), true) && isset($available[$id])) {
				$edit = add_query_arg(array('page' => 'gigpress/gigpress.php', 'gpaction' => 'edit', 'show_id' => $id), admin_url('admin.php'));
				$view = add_query_arg(array('page' => 'gigpress-shows', 'scope' => 'all', 'view_show_id' => $id), admin_url('admin.php'));
				$html .= '<p><a href="' . esc_url($edit) . '">' . esc_html__('Edit', 'gigpress') . '</a> | <a href="' . esc_url($view) . '">' . esc_html__('View', 'gigpress') . '</a></p>';
			}
			$html .= '</li>';
		}
		$html .= '</ul></details>';
	}
	$html .= '<p>' . esc_html__('Matching existing shows are not overwritten. Correct the source CSV and upload it again.', 'gigpress') . '</p>';
	$html .= '<p><a class="button" href="' . esc_url(admin_url('admin.php?page=gigpress-shows')) . '">' . esc_html__('View shows', 'gigpress') . '</a> <a class="button" href="#gp-import-file">' . esc_html__('Upload another CSV', 'gigpress') . '</a></p></section>';
	return $html;
}

function gigpress_import_export() {
	// A confirmed import can change the export count and both filter lists on this response.
	$profileResult = in_array($_POST['gpaction'] ?? '', array('profile-rename', 'profile-delete'), true)
		? gigpress_csv_profile_manage() : array();
	$importResult = null;
	$handlerOutput = '';
	if (isset($_POST['gpaction']) && is_scalar($_POST['gpaction']) && in_array(wp_unslash((string) $_POST['gpaction']), array_merge(array('import', 'import-preview'), GIGPRESS_CSV_REVIEW_ACTIONS), true)) {
		require_once __DIR__ . '/handlers.php';
		ob_start();
		$importResult = in_array($_POST['gpaction'], GIGPRESS_CSV_REVIEW_ACTIONS, true) ? gigpress_csv_confirm_preview() : gigpress_import();
		$handlerOutput = ob_get_clean();
	}

	$state = gigpress_csv_export_state($_GET);
	$selection = gigpress_csv_export_selection($state, false);
	// Managers can filter for a draft-only tour and see why its export is empty.
	$artists = fetch_gigpress_artists(false);
	$tours = fetch_gigpress_tours(false);
	$artistLabel = __('All artists', 'gigpress');
	$tourLabel = __('All tours', 'gigpress');
	foreach ((array) $artists as $artist) if ((int) $artist->artist_id === $state['artist_id']) $artistLabel = $artist->artist_name;
	foreach ((array) $tours as $tour) if ((int) $tour->tour_id === $state['tour_id']) $tourLabel = $tour->tour_name;
	$scopeLabels = array('-1' => __('All dates', 'gigpress'), 'upcoming' => __('Upcoming dates', 'gigpress'), 'past' => __('Past dates', 'gigpress'));
	?>
	<div class="wrap gigpress gp-options gp-import-export">

		<h2><?php esc_html_e('Import/Export', 'gigpress'); ?></h2>
		<section class="gp-csv-section gp-import-panel" aria-labelledby="gp-csv-import-heading">
			<h3 id="gp-csv-import-heading"><?php esc_html_e('Import', 'gigpress'); ?></h3>
			<?php if (isset($importResult['custom'])) :
				gigpress_csv_render_custom($importResult);
			elseif (!empty($importResult['preview'])) :
				echo gigpress_csv_render_preview($importResult);
			else : ?>
			<p><?php esc_html_e('Upload a UTF-8 CSV file. Use 23 columns for WordPress site time, 24 to include Show timezone, or map a custom file.', 'gigpress'); ?></p>
			<form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
				<?php echo gigpress_csv_nonce_field('gigpress-action'); ?>
				<input type="hidden" name="action" value="gigpress_csv_template" />
				<p class="gp-csv-actions"><button class="button" type="submit"><?php esc_html_e('Download blank CSV template', 'gigpress'); ?></button>
					<button class="button" type="submit" name="csv_format" value="zones"><?php esc_html_e('Download 24-column template with timezones', 'gigpress'); ?></button></p>
			</form>
			<form action="" enctype="multipart/form-data" method="post">
				<?php echo gigpress_csv_nonce_field('gigpress-action'); ?>
				<input type="hidden" name="gpaction" value="import-preview" />
				<label for="gp-import-file"><?php esc_html_e('CSV file', 'gigpress'); ?></label>
				<input id="gp-import-file" type="file" name="gp_import" accept=".csv,text/csv" />
				<fieldset class="gp-import-publication">
					<legend><?php esc_html_e('Publication after import', 'gigpress'); ?></legend>
					<label><input type="radio" name="import_publication" value="draft" autocomplete="off" checked /> <?php esc_html_e('Import as drafts', 'gigpress'); ?></label>
					<?php if (gigpress_can_publish_shows()) : ?>
						<label><input type="radio" name="import_publication" value="published" autocomplete="off" /> <?php esc_html_e('Publish immediately', 'gigpress'); ?></label>
					<?php endif; ?>
					<p class="description"><?php esc_html_e('Drafts stay private until a publisher releases them in Shows. Each upload starts with drafts, even when you reuse a saved mapping.', 'gigpress'); ?></p>
				</fieldset>
				<p><label><input type="checkbox" name="include_related" value="y" /> <?php esc_html_e('Include related-post associations', 'gigpress'); ?></label></p>
				<p class="description"><?php esc_html_e('Related post IDs must identify exact posts on this destination site.', 'gigpress'); ?></p>
				<p class="description"><?php esc_html_e('Preview up to 2 MB and 5,000 rows. Review the results before importing.', 'gigpress'); ?></p>
				<div class="gp-csv-actions">
					<button type="submit" class="button button-primary"><?php esc_html_e('Validate and preview CSV', 'gigpress'); ?></button>
					<button type="submit" class="button" name="custom_csv" value="1"><?php esc_html_e('Map custom CSV', 'gigpress'); ?></button>
				</div>
				<p class="description"><?php esc_html_e('For custom files, check the separator and match columns before previewing. Commas, semicolons and tabs are supported.', 'gigpress'); ?></p>
			</form>
			<?php
			if (is_array($importResult)) echo gigpress_csv_render_import_result($importResult);
			else echo $handlerOutput;
			endif;
			?>
			<?php if (empty($importResult['custom']) && empty($importResult['preview'])) gigpress_csv_profile_manager($profileResult); ?>
			<details class="gp-csv-help"><summary><?php esc_html_e('CSV column reference', 'gigpress'); ?></summary>
				<p><?php esc_html_e('Keep the 23 columns in order. To include timezones, append Show timezone as column 24 and enter a named timezone such as America/New_York or the word site on every row. Without this column each show uses WordPress site time. Venue defaults stay unchanged.', 'gigpress'); ?></p>
				<div class="gp-csv-reference-wrap" role="region" aria-label="<?php esc_attr_e('CSV column formats and examples', 'gigpress'); ?>" tabindex="0">
					<table class="widefat striped gp-csv-reference">
						<caption><?php esc_html_e('CSV columns, accepted formats, and examples', 'gigpress'); ?></caption>
						<thead><tr><th scope="col"><?php esc_html_e('Column', 'gigpress'); ?></th><th scope="col"><?php esc_html_e('Format', 'gigpress'); ?></th><th scope="col"><?php esc_html_e('Example', 'gigpress'); ?></th></tr></thead>
						<tbody><?php foreach (gigpress_csv_reference() as $field) echo '<tr><th scope="row">' . esc_html($field['column']) . '</th><td>' . esc_html($field['format']) . '</td><td><code>' . esc_html($field['example']) . '</code></td></tr>'; ?></tbody>
					</table>
				</div>
			</details>
		</section>
		<section class="gp-csv-section gp-export-panel" aria-labelledby="gp-csv-export-heading">
			<h3 id="gp-csv-export-heading"><?php esc_html_e('Export', 'gigpress'); ?></h3>
			<p><?php esc_html_e('Download matching public shows for transfer to another GigPress installation. Drafts and shows awaiting announcement are excluded. Both formats omit presale links and the general ticket URL and phone for shows with sale times because the files cannot preserve those restrictions.', 'gigpress'); ?></p>
			<p><?php esc_html_e('Use the filters to see how many shows match and how many are still private.', 'gigpress'); ?></p>
			<p class="gp-csv-spreadsheet-note"><?php esc_html_e('Spreadsheet apps may interpret some CSV values when a file is opened directly. For exact values, import selected columns as text.', 'gigpress'); ?></p>
			<?php if (isset($_GET['export_notice']) && $_GET['export_notice'] === 'no_matches') : ?><div class="notice notice-info" role="status"><p><?php esc_html_e('No public shows match these export filters', 'gigpress'); ?>.</p></div><?php endif; ?>
			<?php if (isset($_GET['export_notice']) && $_GET['export_notice'] === 'error') : ?><div class="notice notice-error" role="status"><p><?php esc_html_e('The export selection could not be read. Reload the page and try again.', 'gigpress'); ?></p></div><?php endif; ?>
			<form class="gp-csv-export-filters" action="<?php echo esc_url(admin_url('admin.php')); ?>" method="get">
				<input type="hidden" name="page" value="gigpress-import-export" />
				<p><label for="gp-export-artist"><?php esc_html_e('Artist', 'gigpress'); ?></label><br />
				<select id="gp-export-artist" name="artist_id"><option value="-1" <?php selected($state['artist_id'], -1); ?>><?php esc_html_e('All artists', 'gigpress'); ?></option>
				<?php foreach ((array) $artists as $artist) echo '<option value="' . esc_attr((int) $artist->artist_id) . '" ' . selected($state['artist_id'], (int) $artist->artist_id, false) . '>' . esc_html($artist->artist_name) . '</option>'; ?></select></p>
				<p><label for="gp-export-tour"><?php esc_html_e('Tour', 'gigpress'); ?></label><br />
				<select id="gp-export-tour" name="tour_id"><option value="-1" <?php selected($state['tour_id'], -1); ?>><?php esc_html_e('All tours', 'gigpress'); ?></option>
				<?php foreach ((array) $tours as $tour) echo '<option value="' . esc_attr((int) $tour->tour_id) . '" ' . selected($state['tour_id'], (int) $tour->tour_id, false) . '>' . esc_html($tour->tour_name) . '</option>'; ?></select></p>
				<p><label for="gp-export-scope"><?php esc_html_e('Date scope', 'gigpress'); ?></label><br /><select id="gp-export-scope" name="scope">
				<?php foreach ($scopeLabels as $value => $label) echo '<option value="' . esc_attr($value) . '" ' . selected($state['scope'], $value, false) . '>' . esc_html($label) . '</option>'; ?></select></p>
				<button type="submit" class="button button-secondary gp-csv-export-apply"><?php esc_html_e('Apply filters', 'gigpress'); ?></button>
			</form>
			<p id="gp-export-summary" class="description" role="status" aria-live="polite"><?php
				echo esc_html($selection['error'] ?: sprintf(__('Artist: %1$s; Tour: %2$s; Date scope: %3$s; matching shows: %4$d.', 'gigpress'), $artistLabel, $tourLabel, $scopeLabels[$state['scope']], (int) $selection['count'])
					. ' ' . gigpress_csv_export_exclusions($selection['drafts'], $selection['scheduled'], $selection['restricted']));
			?></p>
			<form class="gp-csv-download" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
				<?php echo gigpress_csv_nonce_field('gigpress-action'); ?>
				<input type="hidden" name="action" value="gigpress_export" />
				<input type="hidden" name="artist_id" value="<?php echo esc_attr($state['artist_id']); ?>" />
				<input type="hidden" name="tour_id" value="<?php echo esc_attr($state['tour_id']); ?>" />
				<input type="hidden" name="scope" value="<?php echo esc_attr($state['scope']); ?>" />
				<p class="gp-csv-actions"><button type="submit" class="button button-secondary" name="csv_format" value="zones"><?php esc_html_e('Download CSV with timezones', 'gigpress'); ?></button>
					<?php esc_html_e('24 columns including Show timezone', 'gigpress'); ?></p>
				<?php if (($_GET['export_notice'] ?? '') === 'timezone') : ?>
					<p class="notice notice-warning inline" role="alert"><?php esc_html_e('Review the current selection. Choose the 24-column file or confirm that you want to omit timezones.', 'gigpress'); ?></p>
				<?php endif; ?>
				<div id="gp-export-loss" role="status" aria-live="polite">
					<p id="gp-export-warning"><?php echo esc_html(gigpress_csv_export_warning($selection)); ?></p>
					<label <?php if (empty($selection['zoned'])) echo 'hidden'; ?>>
						<input type="checkbox" name="confirm_loss" aria-describedby="gp-export-warning" value="<?php echo esc_attr(gigpress_csv_loss_token($selection)); ?>" <?php disabled(empty($selection['zoned'])); ?> />
						<?php esc_html_e('I want to omit the named timezones.', 'gigpress'); ?>
					</label>
				</div>
				<p class="gp-csv-actions"><button type="submit" class="button button-secondary" aria-describedby="gp-export-warning"><?php esc_html_e('Download CSV', 'gigpress'); ?></button>
					<?php esc_html_e('23 columns for site time', 'gigpress'); ?></p>
			</form>
			<a class="button" href="<?php echo esc_url(add_query_arg(array('page' => 'gigpress-import-export', 'reset_filters' => '1'), admin_url('admin.php'))); ?>"><?php esc_html_e('Reset filters', 'gigpress'); ?></a>
			<details class="gp-csv-help"><summary><?php esc_html_e('Import spreadsheet values as text', 'gigpress'); ?></summary>
				<ol>
					<li><?php esc_html_e('In Excel, choose Data > From Text/CSV and select the downloaded file.', 'gigpress'); ?></li>
					<li><?php esc_html_e('In the preview, set columns that need exact values to Text before loading.', 'gigpress'); ?></li>
					<li><?php esc_html_e('When editing for re-import, save as UTF-8 CSV and keep all headers in order.', 'gigpress'); ?></li>
				</ol>
				<p><?php esc_html_e('These steps describe Excel text import; they are not universal spreadsheet-safety guarantees. Status 0 is exported unchanged and needs manual attention.', 'gigpress'); ?></p>
			</details>
		</section>
	</div>
	<?php
}
