<?php
/** Bind the one-use editor form to this site, login and exact saved row. */
function gigpress_entry_fingerprint(?array $existing, bool $copy = false, bool $timedCopy = false): string {
	global $wpdb;
	// Shared names and addresses can change independently while a publisher reviews a draft.
	$related = null;
	if ($existing) {
		$related = $wpdb->get_row($wpdb->prepare('SELECT a.*, v.*, t.* FROM ' . GIGPRESS_SHOWS . ' s'
			. ' LEFT JOIN ' . GIGPRESS_ARTISTS . ' a ON s.show_artist_id=a.artist_id'
			. ' LEFT JOIN ' . GIGPRESS_VENUES . ' v ON s.show_venue_id=v.venue_id'
			. ' LEFT JOIN ' . GIGPRESS_TOURS . ' t ON s.show_tour_id=t.tour_id'
			. ' WHERE s.show_id=%d', $existing['show_id']), ARRAY_A);
		if (!$related || $wpdb->last_error) return '';
	}
	return hash('sha256', serialize(array(get_current_blog_id(), get_current_user_id(), wp_get_session_token(),
		get_option('gigpress_confirmation_epoch', ''), $copy ? ($timedCopy ? 'timed_copy' : 'copy') : $existing, $related)));
}

function gigpress_entry_ticket_valid(string $ticket, ?array $existing, bool $copy = false, bool $timedCopy = false): bool {
	if (!preg_match('/\A[A-Za-z0-9]{32}\z/', $ticket)) return false;
	$fingerprint = gigpress_entry_fingerprint($existing, $copy, $timedCopy);
	return $fingerprint !== '' && get_transient('gigpress_entry_' . $ticket) === $fingerprint;
}

function gigpress_entry_ticket(?array $existing, string $previous = '', bool $copy = false, bool $timedCopy = false): string {
	if (gigpress_entry_ticket_valid($previous, $existing, $copy, $timedCopy)) return $previous;
	$ticket = wp_generate_password(32, false);
	$fingerprint = gigpress_entry_fingerprint($existing, $copy, $timedCopy);
	return $fingerprint !== '' && set_transient('gigpress_entry_' . $ticket, $fingerprint, DAY_IN_SECONDS) ? $ticket : '';
}

/** The submit button selects a transition. Never accept a raw publication value. */
function gigpress_entry_publication(array $raw, ?array $existing): string|WP_Error {
	$live = gigpress_effective_publication($existing ?? array()) === 'published';
	// Preview time has its own submit button. It must pass the same checks without saving.
	$preview = array_key_exists('gp_preview_time', $_POST);
	$intent = $raw['gp_publication'] ?? ($live && $preview ? 'update' : 'draft');
	$stale = new WP_Error('stale', __('This form is out of date or has already been used. Reopen the show or start a new entry.', 'gigpress'));
	// Copy tickets authorize only a new draft. Omitting the marker cannot turn one into a regular Add ticket.
	$copy = array_key_exists('gp_copy', $_POST);
	if ($copy && (($raw['gp_copy'] ?? '') !== '1' || $intent !== 'draft' || ($raw['gpaction'] ?? '') !== 'add'
		|| $existing || isset($_POST['show_id']) || isset($_POST['created_post_id']) || ($raw['show_related'] ?? '0') !== '0')) return $stale;
	if (array_key_exists('show_publication', $_POST) || array_key_exists('show_announcement', $_POST) || array_key_exists('show_announce_at', $_POST)
		|| (array_key_exists('gp_publication', $_POST) && !isset($raw['gp_publication']))
		|| !in_array($intent, $live ? array('update') : array('draft', 'publish'), true)
		|| ($existing && $existing['show_status'] === 'deleted')) return $stale;
	if (($existing && !gigpress_can_change_show($existing)) || ($intent !== 'draft' && !gigpress_can_publish_shows())) {
		return new WP_Error('permission', gigpress_publication_denied());
	}
	// An old ticketless form must never overwrite a restriction or supply raw storage.
	$timed = ($existing['show_sale_window'] ?? '') !== '' || ($raw['gp_sale_start'] ?? '') !== '' || ($raw['gp_sale_end'] ?? '') !== '';
	if (array_key_exists('show_presale_url', $_POST) || array_key_exists('show_sale_window', $_POST)
		|| (array_key_exists('gp_sale_copy', $_POST) && (!$copy || !in_array($raw['gp_sale_copy'] ?? '', array('omit', 'keep'), true)))) return $stale;
	// Pre-upgrade forms without a ticket can only create or edit a private draft.
	if (($timed || $copy || $intent !== 'draft' || array_key_exists('gp_entry_ticket', $_POST))
		&& !gigpress_entry_ticket_valid($raw['gp_entry_ticket'] ?? '', $existing, $copy, isset($raw['gp_sale_copy']))) return $stale;
	return $intent === 'draft' ? 'draft' : 'published';
}
