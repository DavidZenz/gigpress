<?php
/** The shared workspace uses the configured capability, including stricter site settings. */
function gigpress_can_manage_shows(): bool {
	$cap = get_option('gigpress_settings')['user_level'] ?? '';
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

function gigpress_publication_denied(): string {
	return __('You need GigPress access and permission to publish posts to change public shows.', 'gigpress');
}

/** Preserve existing review signatures only for the exact values added on upgrade. */
function gigpress_review_publication_snapshot(?array $row): ?array {
	if (!$row) return $row;
	if (($row['show_publication'] ?? null) === 'published') unset($row['show_publication']);
	foreach (array('artist_staged', 'venue_staged', 'tour_staged') as $key) {
		if (($row[$key] ?? null) === '0') unset($row[$key]);
	}
	return $row;
}
