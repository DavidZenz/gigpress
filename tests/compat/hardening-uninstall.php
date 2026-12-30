<?php
function gigpress_hardening_uninstall() {
	global $wpdb, $gpo, $gigpress_db_bootstrap_result;
	$checks = array(); $settings = get_option('gigpress_settings');
	require_once WP_PLUGIN_DIR . '/gigpress/admin/tour-conversion.php';
	require_once WP_PLUGIN_DIR . '/gigpress/admin/show-selection.php';
	$fixture = gigpress_hardening_seed();
	$announcement = 'gigpress_announcement_' . str_repeat('a', 32);
	$announcementReview = 'gigpress_bulk_announce_review';
	foreach (array($announcement, $announcementReview, 'unrelated_' . $announcement) as $key) add_option($key, 'keep', '', false);
	$bulk = gigpress_bulk_record('report', array('complete' => true, 'ids' => array(42)));
	$bulkKey = gigpress_bulk_prefix() . $bulk['token'];
	gigpress_bulk_schedule($bulk);
	gigpress_bulk_save($bulk, true);
	$draft = gigpress_bulk_record('draft', array('ids' => array(42)));
	$draftKey = gigpress_bulk_prefix() . $draft['token'];
	gigpress_bulk_schedule($draft);
	gigpress_bulk_save($draft, true);
	$schedule = gigpress_bulk_record('report', array('complete' => true, 'channel' => 'dates'));
	$scheduleKey = gigpress_bulk_prefix('dates') . $schedule['token'];
	gigpress_bulk_schedule($schedule);
	gigpress_bulk_save($schedule, true);
	$move = gigpress_bulk_record('report', array('complete' => true, 'channel' => 'move'));
	$moveKey = gigpress_bulk_prefix('move') . $move['token'];
	gigpress_bulk_schedule($move);
	gigpress_bulk_save($move, true);
	update_option('unrelated_gigpress_bulk_move_', 'keep');
	update_option('unrelated_gigpress_bulk_dates_', 'keep');
	update_option('unrelated_gigpress_bulk_edit_', 'keep');
	$auxiliary = array('gigpress_tour_restore_map', 'gigpress_tour_conversion_journal', 'gigpress_tour_conversion_lock', gigpress_show_undo_key(42));
	foreach ($auxiliary as $name) update_option($name, 'cleanup fixture');
	set_transient('gigpress_tour_conversion_intent_fixture', array('owner' => 1), 900);
	set_transient('gigpress_entry_fixture', 'form', 900);
	set_transient('gigpress_show_selection_fixture', array('owner' => 1), 900);
	update_option('unrelated_hardening_option', 'retained');
	$post = wp_insert_post(array('post_title' => 'Unrelated content survives', 'post_status' => 'publish'));
	$user = get_current_user_id();
	$other_key = '_gigpress_calendar_presets_' . (get_current_blog_id() + 1);
	update_user_meta($user, gigpress_calendar_presets_key(), array('local'));
	update_user_meta($user, $other_key, array('other'));
	$other_listing = '_gigpress_listing_presets_' . (get_current_blog_id() + 1);
	update_user_meta($user, gigpress_listing_presets_key(), array('here'));
	update_user_meta($user, $other_listing, array('elsewhere'));
	$before = $wpdb->get_results('SELECT * FROM ' . GIGPRESS_SHOWS, ARRAY_A);
	$checks['default_retention_preserves_data_and_settings'] = gigpress_uninstall() === true && gigpress_db_tables_exist()
		&& $before === $wpdb->get_results('SELECT * FROM ' . GIGPRESS_SHOWS, ARRAY_A) && get_option('gigpress_settings') === $settings;
	$checks['move_history_retained_by_default'] = gigpress_bulk_raw($moveKey) !== null
		&& wp_next_scheduled('gigpress_bulk_expire', array($moveKey)) !== false;
	$checks['announcements_retained_by_default'] = get_option($announcement) === 'keep' && get_option($announcementReview) === 'keep';
	$checks['dates_history_retained_by_default'] = gigpress_bulk_raw($scheduleKey) !== null
		&& wp_next_scheduled('gigpress_bulk_expire', array($scheduleKey)) !== false;
	$checks['bulk_history_retained_by_default'] = gigpress_bulk_raw($bulkKey) !== null && gigpress_bulk_raw($draftKey) !== null
		&& wp_next_scheduled('gigpress_bulk_expire', array($bulkKey)) !== false;
	$checks['show_undo_retained_by_default'] = get_option(gigpress_show_undo_key(42)) === 'cleanup fixture';
	$checks['calendar_presets_retained_by_default'] = gigpress_calendar_presets() === array('local');
	$checks['listing_presets_retained_by_default'] = gigpress_listing_presets() === array('here');
	update_option('gigpress_settings', array_replace($settings, array('uninstall_remove_data' => 1)));
	$oldKeys = array(gigpress_trash_intent_key('external-cache-fixture'), gigpress_tour_conversion_intent_key('external-cache-fixture'), gigpress_list_selection_key('external-cache-fixture'));
	$external = wp_using_ext_object_cache(); wp_using_ext_object_cache(true);
	foreach ($oldKeys as $key) set_transient($key, array('owner' => 1), 900);
	wp_using_ext_object_cache($external);
	add_filter('pre_update_option_gigpress_uninstall_state', '__return_false');
	$blocked = gigpress_uninstall(); remove_filter('pre_update_option_gigpress_uninstall_state', '__return_false');
	$checks['journal_failure_blocks_all_destructive_sql'] = $blocked === false && gigpress_db_tables_exist() && $before === $wpdb->get_results('SELECT * FROM ' . GIGPRESS_SHOWS, ARRAY_A);
	$other = new wpdb(DB_USER, DB_PASSWORD, DB_NAME, DB_HOST);
	$held = (int) $other->get_var($other->prepare('SELECT GET_LOCK(%s, 0)', gigpress_uninstall_lock_name()));
	$checks['concurrent_cleanup_blocks_without_changes'] = $held === 1 && gigpress_uninstall() === false && gigpress_db_tables_exist();
	$other->get_var($other->prepare('SELECT RELEASE_LOCK(%s)', gigpress_uninstall_lock_name())); $other->close();
	$dropCount = 0;
	$failure = function ($sql) use (&$dropCount) {
		if (strpos($sql, 'DROP TABLE IF EXISTS `') === 0 && ++$dropCount === 2) return 'SELECT * FROM gigpress_intentionally_missing_uninstall_table';
		return $sql;
	};
	add_filter('query', $failure);
	$failed = gigpress_uninstall(); remove_filter('query', $failure);
	$checks['partial_cleanup_stops_and_keeps_recovery_metadata'] = $failed === false && $dropCount === 2 && is_array(get_option('gigpress_uninstall_state')) && is_array(get_option('gigpress_settings'));
	// Recover a cleanup interrupted under the previous plugin with one old venue table left.
	$previous = get_option('gigpress_uninstall_state');
	$previous['settings']['db_version'] = '1.6';
	update_option('gigpress_uninstall_state', $previous);
	$wpdb->query('ALTER TABLE ' . GIGPRESS_VENUES . ' DROP COLUMN venue_timezone');
	unset($GLOBALS['gigpress_db_bootstrap_result']); $recovered = gigpress_db_bootstrap();
	$checks['previous_cleanup_rebuilds_timezone_fields'] = gigpress_db_timezone_columns()
		&& get_option('gigpress_settings')['db_version'] === '1.10';
	$checks['partial_cleanup_reinstall_usable_without_more_drops'] = $recovered['status'] === 'ready' && gigpress_db_tables_exist() && get_option('gigpress_uninstall_state', false) === false
		&& get_option('gigpress_settings')['uninstall_remove_data'] === 0;
	$checks['unrelated_post_survives_partial_cleanup'] = get_post_status($post) === 'publish';
	wp_using_ext_object_cache(true);
	$checks['external_cached_confirmations_cannot_target_reinstalled_data'] = get_transient($oldKeys[0]) !== false && get_transient($oldKeys[1]) !== false
		&& get_transient($oldKeys[2]) !== false && get_transient(gigpress_list_selection_key('external-cache-fixture')) === false
		&& get_transient(gigpress_trash_intent_key('external-cache-fixture')) === false && get_transient(gigpress_tour_conversion_intent_key('external-cache-fixture')) === false;
	wp_using_ext_object_cache($external);
	$checks['calendar_presets_cleanup_scoped_to_site'] = !metadata_exists('user', $user, gigpress_calendar_presets_key())
		&& get_user_meta($user, $other_key, true) === array('other');
	delete_user_meta($user, $other_key);
	$checks['listing_presets_cleanup_scoped_to_site'] = !metadata_exists('user', $user, gigpress_listing_presets_key())
		&& get_user_meta($user, $other_listing, true) === array('elsewhere');
	delete_user_meta($user, $other_listing);
	$checks['announcements_owned_cleanup'] = get_option($announcement) === false && get_option($announcementReview) === false
		&& get_option('unrelated_' . $announcement) === 'keep';
	$checks['move_owned_cleanup'] = gigpress_bulk_raw($moveKey) === null
		&& wp_next_scheduled('gigpress_bulk_expire', array($moveKey)) === false && get_option('unrelated_gigpress_bulk_move_') === 'keep';
	$checks['dates_owned_cleanup'] = gigpress_bulk_raw($scheduleKey) === null
		&& wp_next_scheduled('gigpress_bulk_expire', array($scheduleKey)) === false && get_option('unrelated_gigpress_bulk_dates_') === 'keep';
	$checks['bulk_owned_cleanup'] = gigpress_bulk_raw($bulkKey) === null && gigpress_bulk_raw($draftKey) === null
		&& wp_next_scheduled('gigpress_bulk_expire', array($bulkKey)) === false && wp_next_scheduled('gigpress_bulk_expire', array($draftKey)) === false
		&& get_option('unrelated_gigpress_bulk_edit_') === 'keep';
	$checks['owned_recovery_metadata_removed_and_unrelated_option_retained'] = get_option(gigpress_show_undo_key(42)) === false
		&& get_option('gigpress_tour_restore_map', false) === false
		&& get_option('gigpress_tour_conversion_journal', false) === false && get_option('gigpress_tour_conversion_lock', false) === false
		&& get_transient('gigpress_entry_fixture') === false && get_transient('gigpress_show_selection_fixture') === false && get_transient('gigpress_tour_conversion_intent_fixture') === false && get_option('unrelated_hardening_option') === 'retained';
	update_option('gigpress_settings', array_replace($settings, array('uninstall_remove_data' => 1)));
	$checks['intentional_cleanup_verified'] = gigpress_uninstall() === true && !gigpress_db_tables_exist() && get_option('gigpress_settings', false) === false;
	unset($GLOBALS['gigpress_db_bootstrap_result']); $fresh = gigpress_db_bootstrap();
	$checks['clean_uninstall_reinstall_ready'] = $fresh['status'] === 'ready' && gigpress_db_tables_exist();
	// Simulate deletion of the settings option failing after all table removals.
	update_option('gigpress_settings', array_replace($settings, array('uninstall_remove_data' => 1)));
	$failure = function ($sql) use ($wpdb) {
		return strpos($sql, 'DELETE FROM `' . $wpdb->options . '` WHERE `option_name` = \'gigpress_settings\'') === 0 ? 'SELECT * FROM gigpress_intentionally_missing_uninstall_table' : $sql;
	};
	add_filter('query', $failure); $failed = gigpress_uninstall(); remove_filter('query', $failure);
	$checks['settings_failure_retains_journal'] = $failed === false && is_array(get_option('gigpress_uninstall_state'));
	unset($GLOBALS['gigpress_db_bootstrap_result']); $recovered = gigpress_db_bootstrap();
	$checks['stale_settings_reinstall_recovered'] = $recovered['status'] === 'ready' && gigpress_db_tables_exist() && get_post_status($post) === 'publish';
	$wpdb->insert(GIGPRESS_TOURS, array('tour_name' => 'New installation tour', 'tour_status' => 'active'));
	$intent = gigpress_tour_conversion_intent(gigpress_tour_conversion_preview(array((int) $wpdb->insert_id)));
	$checks['new_confirmations_work_after_reinstall'] = !empty($intent['token']) && gigpress_tour_conversion_get_intent($intent['token'], get_current_user_id()) === $intent
		&& gigpress_tour_conversion_cancel($intent['token'], get_current_user_id());
	update_option('gigpress_settings', $settings); $gpo = $settings;
	return array('checks' => $checks, 'diagnostics' => array('partial' => $recovered, 'fresh' => $fresh, 'failed_cleanup' => $failed, 'drop_count' => $dropCount));
}
