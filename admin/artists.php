<?php

function gigpress_artists() {
	if (!gigpress_can_manage_shows()) return;
	$publisher = gigpress_can_publish_shows();
	$private = $publisher ? array() : gigpress_private_entity_ids('artist');
	if (!$publisher && ($_GET['gpaction'] ?? '') === 'edit' && !isset($private[gigpress_list_positive_id($_REQUEST['artist_id'] ?? null)])) {
		gigpress_directory_notice();
		return;
	}
	require_once __DIR__ . '/handlers.php';

	global $wpdb;
	$conversionIntent = null;
	$conversionResult = null;
	if (isset($_POST['gpaction']) && in_array($_POST['gpaction'], array('tour-conversion-preview', 'tour-conversion-confirm', 'tour-conversion-cancel'), true)) {
		$conversionOutcome = gigpress_tour_conversion_dispatch();
		if (!empty($conversionOutcome['token'])) $conversionIntent = $conversionOutcome;
		else $conversionResult = $conversionOutcome;
	}
	
	if(isset($_POST['gpaction']) && $_POST['gpaction'] == "add") {
		require_once('handlers.php');
		$result = gigpress_add_artist();		
	}
	
	if(isset($_POST['gpaction']) && $_POST['gpaction'] == "update") {
		require_once('handlers.php');
		$result = gigpress_update_artist();
	}
	
	if (($_REQUEST['gpaction'] ?? null) === 'permanent-delete' || ($_GET['gpaction'] ?? null) === 'delete') {
		$deletion = gigpress_delete_artist();
		if (($deletion['status'] ?? '') === 'preview') return $deletion;
	}

	if(isset($_GET['gpaction']) && $_GET['gpaction'] == "import-tours") {
		$conversionResult = array('status' => 'rejected', 'reason' => 'conversion_requires_confirmed_intent');
	}
	
	$url_args = (isset($_GET['gp-page'])) ? '&amp;gp-page=' . sanitize_text_field($_GET['gp-page']) : '';	
	
	?>

	<div class="wrap gigpress gp-artists">


	<h2><?php _e("Artists", "gigpress"); ?></h2>
	<?php if (!$publisher) gigpress_directory_notice(); ?>
	<?php if (($_GET['order_result'] ?? '') === 'updated' || ($_GET['order_result'] ?? '') === 'error') {
		$updatedOrder = $_GET['order_result'] === 'updated';
		echo '<div class="notice ' . ($updatedOrder ? 'notice-success' : 'notice-error') . '" role="status" data-artist-focus="' . esc_attr(gigpress_list_positive_id($_GET['artist_focus'] ?? null) ?: 0) . '" data-order-direction="' . esc_attr(($_GET['order_direction'] ?? '') === 'down' ? 'down' : 'up') . '"><p>' . esc_html($updatedOrder ? __('Artist order updated.', 'gigpress') : __('Artist order could not be updated. Reload and retry.', 'gigpress')) . '</p></div>';
	} ?>
	<?php if ($conversionResult) gigpress_tour_conversion_render_result($conversionResult); ?>
	<?php if ($conversionIntent) gigpress_tour_conversion_render_preview($conversionIntent); ?>
	
	<?php
	if(isset($_GET['gpaction']) && $_GET['gpaction'] == "edit" || isset($result) && isset($result['editing']) ) {

		$artist_id = (isset($_REQUEST['artist_id'])) ? $wpdb->prepare('%d', $_REQUEST['artist_id']) : '';
	
		$artist = $wpdb->get_row("SELECT artist_name, artist_url FROM ". GIGPRESS_ARTISTS ." WHERE artist_id = ". $artist_id);
		if($artist) {
			
			$submit = '<span class="submit"><input type="submit" name="Submit" class="button-primary" value="' .  __("Update artist", "gigpress") . '" /></span> ' . __("or", "gigpress") . ' <a href="' . admin_url('admin.php?page=gigpress-artists' . $url_args) . '">' . __("cancel", "gigpress") . '</a>'; ?>

			<h3><?php _e("Edit this artist", "gigpress"); ?></h3>
		
			<form method="post" action="<?php echo admin_url("admin.php?page=gigpress-artists" . $url_args); ?>">
			<input type="hidden" name="gpaction" value="update" />
			<input type="hidden" name="artist_id" value="<?php echo $artist_id; ?>" />
		
		<?php
		} else {
		?>
		
			<div id="message" class="error fade"><p><?php _e("Sorry, but we had trouble loading that artist for editing.", "gigpress"); ?></p></div>	
			
			<h3><?php _e("Add an artist", "gigpress"); ?></h3>
		
		<?php				
		}
		
	} else {
		
		$artist = array();
		$submit = '<span class="submit"><input type="submit" name="Submit" class="button-primary" value="' .  __("Add artist", "gigpress") . '" /></span>'; ?>

		<h3><?php _e("Add an artist", "gigpress"); ?></h3>
		
		<form method="post" action="<?php echo admin_url('admin.php?page=gigpress-artists' . $url_args); ?>">
		<input type="hidden" name="gpaction" value="add" />	
	
	<?php
	}
		wp_nonce_field('gigpress-action') ?>
		
		<table class="form-table gp-table">
			<tr>
				<th scope="row"><label for="artist_name"><?php _e("Artist name", "gigpress"); ?>:</label></th>
				<td>
					<input name="artist_name" id="artist_name" type="text" size="48" value="<?php if(isset($artist->artist_name)) echo gigpress_db_out($artist->artist_name); ?>" />
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="artist_url"><?php _e("Artist URL", "gigpress"); ?>:</label></th>
				<td>
					<input name="artist_url" id="artist_url" type="text" size="48" value="<?php if(isset($artist->artist_url)) echo gigpress_db_out($artist->artist_url); ?>" />
				</td>
			</tr>
			<tr>
				<td>&nbsp;</td>
				<td>
					<?php echo $submit; ?>
				</td>
			</tr>					
		</table>
		
		</form>

	<h3><?php _e("All artists", "gigpress"); ?></h3>
	
	<div class="tablenav">
		<div class="alignleft"><p><?php _e("Note that you cannot delete an artist while they have shows in the database.", "gigpress"); ?></p></div>
	<?php
		$artists = fetch_gigpress_artists();
		// One request-scoped aggregate includes trash for deletion dependencies.
		$artistCounts = array();
		foreach ((array) $wpdb->get_results("SELECT show_artist_id, COUNT(*) AS dependencies, SUM(show_status != 'deleted') AS visible FROM " . GIGPRESS_SHOWS . ' GROUP BY show_artist_id') as $counts) $artistCounts[(int) $counts->show_artist_id] = $counts;
		$artistCountsAvailable = $wpdb->last_error === '';
/*		Removed pagination to allow for single-page AJAX reordering. Complaints might being it back?
		if($artists) {
			$pagination_args['page'] = 'gigpress-artists';
			$pagination = gigpress_admin_pagination(count($artists), 20, $pagination_args);
			if($pagination) {
				$artists = array_slice($artists, $pagination['offset'], $pagination['records_per_page']);
				echo $pagination['output'];
			}
		}
*/
	?>
	</div>
	
	<table class="widefat">
		<thead>
			<tr>
				<th scope="col" class="gp-tiny">&nbsp;</th>
				<th scope="col" class="gp-tiny">ID</th>
				<th scope="col"><?php _e("Artist name", "gigpress"); ?></th>
				<th scope="col" class="gp-centre"><?php _e("Number of shows", "gigpress"); ?></th>
				<th class="gp-centre" scope="col"><?php _e("Actions", "gigpress"); ?></th>
			</tr>
		</thead>
		<tbody<?php if ($publisher) echo ' class="gigpress-artist-sort"'; ?>>
	<?php

		if($artists) {
				
			$i = 0;
			foreach($artists as $artist) {
			
				if($n = (int) ($artistCounts[(int) $artist->artist_id]->visible ?? 0)) {
					$count = '<a href="' . admin_url('admin.php?page=gigpress-shows&amp;artist_id=' . $artist->artist_id) . '">' . $n . '</a>';
				} else {
					$count = 0;
				}
				$can_delete = $artistCountsAvailable && empty($artistCounts[(int) $artist->artist_id]->dependencies);

				$i++;
				$style = ($i % 2) ? '' : ' class="alternate"';
				// Print out our rows.
				?>
				<tr<?php echo $style; ?> id="artist_<?php echo $artist->artist_id; ?>" tabindex="-1" data-artist-name="<?php echo esc_attr($artist->artist_name); ?>">
					<td class="gp-tiny"><?php if ($publisher) : ?><img src="<?php echo plugins_url('gigpress/images/sort.png'); ?>" alt="" class="gp-sort-handle" /><?php endif; ?></td>
					<td class="gp-tiny"><?php echo $artist->artist_id; ?></td>
					<td><?php if(!empty($artist->artist_url)) echo '<a href="'.esc_url($artist->artist_url).'">'; echo esc_html(wptexturize($artist->artist_name)); if(!empty($artist->artist_url)) echo '</a>';?></td>
					<td class="gp-centre"><?php echo $count; ?></td>
					<td class="gp-centre">
						<?php if ($publisher) : ?>
						<form class="gp-artist-move" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
							<input type="hidden" name="action" value="gigpress_move_artist" />
							<input type="hidden" name="artist_id" value="<?php echo esc_attr($artist->artist_id); ?>" />
							<input type="hidden" name="_ajax_nonce" value="<?php echo esc_attr(wp_create_nonce('gigpress-reorder-artists')); ?>" />
							<button type="submit" class="button button-small" name="direction" value="up" <?php disabled($i, 1); ?> aria-label="<?php echo esc_attr(sprintf(__('Move %s up', 'gigpress'), $artist->artist_name)); ?>"><?php esc_html_e('Up', 'gigpress'); ?></button>
							<button type="submit" class="button button-small" name="direction" value="down" <?php disabled($i, count($artists)); ?> aria-label="<?php echo esc_attr(sprintf(__('Move %s down', 'gigpress'), $artist->artist_name)); ?>"><?php esc_html_e('Down', 'gigpress'); ?></button>
						</form>
						<?php endif; ?>
						<?php if ($publisher || isset($private[(int) $artist->artist_id])) : ?>
						<a href="<?php echo admin_url('admin.php?page=gigpress-artists&amp;gpaction=edit&amp;artist_id='.$artist->artist_id . $url_args); ?>" class="edit"><?php _e("Edit", "gigpress"); ?></a>
						<?php endif; ?>
						<?php if ($publisher && $can_delete) gigpress_permanent_preview_button('artist', (int) $artist->artist_id); ?>
					</td>
				</tr>
				<?php }
		} else {

			// We don't have any artists, so let's say so
			?>
			<tr><td colspan="5"><strong><?php _e("No artists in the database", "gigpress"); ?></strong></td></tr>
	<?php } ?>
		</tbody>
		<tfoot>
			<tr>
				<th scope="col" class="gp-tiny">&nbsp;</th>
				<th scope="col" class="gp-tiny">ID</th>
				<th scope="col"><?php _e("Artist name", "gigpress"); ?></th>
				<th scope="col" class="gp-centre"><?php _e("Number of shows", "gigpress"); ?></th>
				<th class="gp-centre" scope="col"><?php _e("Actions", "gigpress"); ?></th>
			</tr>
		</tfoot>
	</table>

<?php if(isset($pagination)) : ?>
	<div class="tablenav">
	<?php // echo $pagination['output']; ?>
	</div>
<?php endif; ?>
	
	<div id="artist-sort-update" role="status" aria-live="polite" aria-atomic="true"></div>
	<?php if ($publisher) : ?>
	<h3><?php esc_html_e("Convert tours to artists", "gigpress"); ?></h3>
	<p><?php esc_html_e("Review every selected tour and its active and trashed show references before confirming. Successfully converted tours are removed after all relationships are verified.", "gigpress"); ?></p>
	<?php $conversionTours = $wpdb->get_results("SELECT tour_id, tour_name FROM " . GIGPRESS_TOURS . " WHERE tour_status = 'active' ORDER BY tour_name ASC"); ?>
	<?php if ($conversionTours) : ?>
	<form method="post" action="<?php echo esc_url(admin_url('admin.php?page=gigpress-artists')); ?>">
		<?php wp_nonce_field('gigpress-tour-conversion'); ?>
		<input type="hidden" name="gpaction" value="tour-conversion-preview" />
		<fieldset><legend class="screen-reader-text"><?php esc_html_e("Tours to convert", "gigpress"); ?></legend>
		<?php foreach ($conversionTours as $conversionTour) : ?>
			<label><input type="checkbox" name="tour_ids[]" value="<?php echo esc_attr((string) $conversionTour->tour_id); ?>" /> <?php echo esc_html($conversionTour->tour_name); ?></label><br />
		<?php endforeach; ?>
		</fieldset>
		<p><button class="button" type="submit"><?php esc_html_e("Preview conversion", "gigpress"); ?></button></p>
	</form>
	<?php else : ?><p><?php esc_html_e("There are no active tours to convert.", "gigpress"); ?></p><?php endif; ?>
	<?php endif; ?>
	
	</div>
<?php }
