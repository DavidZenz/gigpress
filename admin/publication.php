<?php
/** Editors can change a staged name until it is shared with a public show.
 * Include the Trash so that a later restore cannot release unreviewed changes.
 * Use one query for directory screens and read the target again under the write lock.
 */
function gigpress_private_entity_ids(string $kind, ?int $target = null): array {
	global $wpdb;
	$tables = array('artist' => GIGPRESS_ARTISTS, 'venue' => GIGPRESS_VENUES, 'tour' => GIGPRESS_TOURS);
	if (!isset($tables[$kind]) || !gigpress_can_manage_shows()) return array();
	$sql = "SELECT d.{$kind}_id FROM {$tables[$kind]} AS d WHERE d.{$kind}_staged = 1"
		. ' AND NOT EXISTS (SELECT 1 FROM ' . GIGPRESS_SHOWS
		. " AS s WHERE s.show_{$kind}_id = d.{$kind}_id AND CAST(s.show_publication AS BINARY) != 'draft')";
	if ($target !== null) $sql .= $wpdb->prepare(" AND d.{$kind}_id = %d", $target);
	$ids = $wpdb->get_col($sql);
	return $wpdb->last_error || !is_array($ids) ? array() : array_fill_keys(array_map('intval', $ids), true);
}

function gigpress_scheduled_notice(): bool {
	echo '<div class="notice notice-error" role="alert"><p>'
		. esc_html__('A scheduled show uses this entry. Review the show in Pending announcements or cancel the announcement before changing the shared entry.', 'gigpress')
		. '</p></div>';
	return false;
}

function gigpress_shared_write_allowed(string $kind = '', bool $creating = false): bool {
	if (!$creating && $kind !== '') {
		$id = gigpress_list_positive_id($_POST[$kind . '_id'] ?? null);
		if (!$id || gigpress_has_scheduled_shows($kind, $id)) return gigpress_scheduled_notice();
	}
	if (gigpress_can_publish_shows()) return true;
	if ($creating && gigpress_can_manage_shows()) return true;
	if ($kind !== '') {
		if (isset($id) && isset(gigpress_private_entity_ids($kind, $id)[$id])) return true;
	}
	echo '<div class="notice notice-error" role="alert"><p>' . esc_html(gigpress_publication_denied()) . '</p></div>';
	return false;
}

function gigpress_directory_notice(): void {
	echo '<div class="notice notice-info inline"><p>' . esc_html__('You can add and edit private entries. Their names become public when used in a published show. Only publishers can change public entries, reorder artists or remove records.', 'gigpress') . '</p></div>';
}
