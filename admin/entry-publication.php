<?php
/** Bind the one-use editor form to this site, login and exact saved row. */
function gigpress_entry_fingerprint(?array $existing): string {
	return hash('sha256', serialize(array(get_current_blog_id(), get_current_user_id(), wp_get_session_token(),
		get_option('gigpress_confirmation_epoch', ''), $existing)));
}

function gigpress_entry_ticket_valid(string $ticket, ?array $existing): bool {
	return preg_match('/\A[A-Za-z0-9]{32}\z/', $ticket)
		&& get_transient('gigpress_entry_' . $ticket) === gigpress_entry_fingerprint($existing);
}

function gigpress_entry_ticket(?array $existing, string $previous = ''): string {
	if (gigpress_entry_ticket_valid($previous, $existing)) return $previous;
	$ticket = wp_generate_password(32, false);
	return set_transient('gigpress_entry_' . $ticket, gigpress_entry_fingerprint($existing), DAY_IN_SECONDS) ? $ticket : '';
}

/** The submit button selects a transition. Never accept a raw publication value. */
function gigpress_entry_publication(array $raw, ?array $existing): string|WP_Error {
	$intent = $raw['gp_publication'] ?? 'draft';
	$live = ($existing['show_publication'] ?? null) === 'published';
	$stale = new WP_Error('stale', __('This form is out of date or has already been used. Reopen the show or start a new entry.', 'gigpress'));
	if (array_key_exists('show_publication', $_POST)
		|| (array_key_exists('gp_publication', $_POST) && !isset($raw['gp_publication']))
		|| !in_array($intent, $live ? array('update') : array('draft', 'publish'), true)
		|| ($existing && $existing['show_status'] === 'deleted')) return $stale;
	if (($existing && !gigpress_can_change_show($existing)) || ($intent !== 'draft' && !gigpress_can_publish_shows())) {
		return new WP_Error('permission', gigpress_publication_denied());
	}
	// Pre-upgrade forms without a ticket can only create or edit a private draft.
	if (($intent !== 'draft' || array_key_exists('gp_entry_ticket', $_POST))
		&& !gigpress_entry_ticket_valid($raw['gp_entry_ticket'] ?? '', $existing)) return $stale;
	return $intent === 'draft' ? 'draft' : 'published';
}
