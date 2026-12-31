<?php
/** The shared workspace uses the configured capability, including stricter site settings. */
function gigpress_can_manage_shows(): bool {
	$settings = get_option('gigpress_settings');
	if (!is_array($settings)) return false;
	$cap = array_key_exists('user_level', $settings) ? $settings['user_level'] : 'edit_posts';
	return is_string($cap) && $cap !== '' && current_user_can($cap);
}

function gigpress_can_publish_shows(): bool {
	return gigpress_can_manage_shows() && current_user_can('publish_posts');
}

/** Compare a committed group projection to the request clock. Reads never release rows as a side effect. */
function gigpress_effective_publication(array $row, int $at = GIGPRESS_REQUEST_TIME): string {
	$state = $row['show_publication'] ?? '';
	$when = (int) ($row['show_announce_at'] ?? 0);
	if ($when === 0 && in_array($state, array('draft', 'published'), true)) return $state;
	if (!in_array($state, array('scheduled', 'published'), true) || $when <= 0
		|| !preg_match('/\A[0-9a-fA-F]{32}\z/', $row['show_announcement'] ?? '')) return 'unavailable';
	return $when <= $at ? 'published' : 'scheduled';
}

function gigpress_can_change_show(array $row): bool {
	return match (gigpress_effective_publication($row)) {
		'draft' => gigpress_can_manage_shows(),
		'published' => gigpress_can_publish_shows(),
		default => false,
	};
}

function gigpress_publication_label(string $value): string {
	return match ($value) {
		'published' => __('Published', 'gigpress'),
		'draft' => __('Draft', 'gigpress'),
		'scheduled' => __('Scheduled', 'gigpress'),
		default => __('Unavailable', 'gigpress'),
	};
}

function gigpress_publication_denied(): string {
	return __('You need GigPress access and permission to publish posts to change public shows.', 'gigpress');
}

/** Preserve existing review signatures only for the exact values added on upgrade. */
function gigpress_review_publication_snapshot(?array $row): ?array {
	if (!$row) return $row;
	if (($row['show_presale_url'] ?? null) === '') unset($row['show_presale_url']);
	if (($row['show_sale_window'] ?? null) === '') unset($row['show_sale_window']);
	if (($row['show_announcement'] ?? null) === '') unset($row['show_announcement']);
	if (($row['show_announce_at'] ?? null) === '0') unset($row['show_announce_at']);
	if (($row['show_publication'] ?? null) === 'published') unset($row['show_publication']);
	foreach (array('artist_staged', 'venue_staged', 'tour_staged') as $key) {
		if (($row[$key] ?? null) === '0') unset($row[$key]);
	}
	return $row;
}

/** Filter before ordering, paging or capping. No options lookup, conversion or clock change between pages. */
function gigpress_publication_sql(string $alias, string $state, int $at = GIGPRESS_REQUEST_TIME): string {
	if (!in_array($alias, array('s', 'past_s', 'booking'), true)) throw new InvalidArgumentException('Invalid show alias.');
	$value = "CAST($alias.show_publication AS BINARY)";
	$when = "$alias.show_announce_at";
	$group = "$alias.show_announcement";
	$valid = "($value IN ('scheduled','published') AND $when > 0 AND CHAR_LENGTH($group) = 32 AND UNHEX($group) IS NOT NULL)";
	return match ($state) {
		'published' => "(($value = 'published' AND $when = 0) OR ($valid AND $when <= $at))",
		'scheduled' => "($valid AND $when > $at)",
		'draft' => "($value = 'draft' AND $when = 0)",
		default => throw new InvalidArgumentException('Invalid publication filter.'),
	};
}

function gigpress_public_show_sql(string $alias = 's', int $at = GIGPRESS_REQUEST_TIME): string {
	return "$alias.show_status != 'deleted' AND " . gigpress_publication_sql($alias, 'published', $at);
}

/** Retain public names with empty calendars. A private entry's new labels become
 * discoverable only through a public booking, independent of the current visitor.
 */
function gigpress_public_entity_sql(string $kind): string {
	if (!in_array($kind, array('artist', 'venue', 'tour'), true)) throw new InvalidArgumentException('Invalid entity.');
	return "(directory.{$kind}_staged = 0 OR EXISTS (SELECT 1 FROM " . GIGPRESS_SHOWS
		. " AS booking WHERE booking.show_{$kind}_id = directory.{$kind}_id AND " . gigpress_public_show_sql('booking') . '))';
}

function gigpress_public_artists_sql(): string {
	return ' FROM ' . GIGPRESS_ARTISTS . ' AS directory WHERE ' . gigpress_public_entity_sql('artist');
}

/** Directory and tour mutations cannot silently rewrite a pending performance. */
function gigpress_has_scheduled_shows(string $relation, int $id): bool {
	global $wpdb;
	if (!in_array($relation, array('artist', 'venue', 'tour', 'show'), true) || $id <= 0) return true;
	$column = $relation === 'show' ? 'show_id' : "show_{$relation}_id";
	$sql = 'SELECT 1 FROM ' . GIGPRESS_SHOWS . " AS s WHERE s.$column = %d AND "
		. gigpress_publication_sql('s', 'scheduled') . ' LIMIT 1';
	$found = $wpdb->get_var($wpdb->prepare($sql, $id));
	return $wpdb->last_error !== '' || $found !== null;
}
