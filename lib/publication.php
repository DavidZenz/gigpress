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

/** Use the stored value. Unrecognized states cannot be edited or restored. */
function gigpress_can_change_show(array $row): bool {
	return match ($row['show_publication'] ?? null) {
		'draft' => gigpress_can_manage_shows(),
		'published' => gigpress_can_publish_shows(),
		default => false,
	};
}

function gigpress_publication_label(string $value): string {
	return match ($value) {
		'published' => __('Published', 'gigpress'),
		'draft' => __('Draft', 'gigpress'),
		default => __('Unavailable', 'gigpress'),
	};
}

function gigpress_publication_denied(): string {
	return __('You need GigPress access and permission to publish posts to change public shows.', 'gigpress');
}

/** Preserve existing review signatures only for the exact values added on upgrade. */
function gigpress_review_publication_snapshot(?array $row): ?array {
	if (!$row) return $row;
	if (($row['show_announcement'] ?? null) === '') unset($row['show_announcement']);
	if (($row['show_announce_at'] ?? null) === '0') unset($row['show_announce_at']);
	if (($row['show_publication'] ?? null) === 'published') unset($row['show_publication']);
	foreach (array('artist_staged', 'venue_staged', 'tour_staged') as $key) {
		if (($row[$key] ?? null) === '0') unset($row[$key]);
	}
	return $row;
}

/** Every public reader, including filtered subqueries, must select before it limits. */
function gigpress_public_show_sql(string $alias = 's'): string {
	if (!in_array($alias, array('s', 'past_s', 'booking'), true)) throw new InvalidArgumentException('Invalid show alias.');
	return "$alias.show_status != 'deleted' AND CAST($alias.show_publication AS BINARY) = 'published'";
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
