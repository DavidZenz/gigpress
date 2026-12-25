<?php
/** Uses the isolated 1701–1705 entities and 17001–17028 shows from public-listings.php. */
function gigpress_visitor_checks(callable $ids): array {
	$checks = array();
	$previous = $_GET;
	$query = $_SERVER['QUERY_STRING'] ?? null;
	try {
		$_GET = array('gpv_stage_artist' => '1702', 'gpv_side_artist' => '1701', 'lang' => 'de',
			'view' => array('tab' => 'x & y'), 'gigpress_date' => '1990', '_wpnonce' => 'private-test-field');
		$shortcode = '[gigpress_shows artist="1701,1702" limit="1" group_artists="no" visitor_filters="artist" filter_id="stage"]';
		$html = do_shortcode($shortcode);
		$checks['visitor_artist'] = $ids($html) === array(17025)
			&& str_contains($html, 'name="gpv_stage_artist"') && str_contains($html, 'value="1702" selected')
			&& str_contains($html, '>Zulu</option>') && !str_contains($html, '>Other</option>');
		$checks['visitor_query'] = str_contains($html, 'name="lang" value="de"')
			&& str_contains($html, 'name="view[tab]" value="x &amp; y"')
			&& str_contains($html, 'name="gpv_side_artist" value="1701"')
			&& str_contains($html, 'name="gigpress_date" value="1990"')
			&& !str_contains($html, 'private-test-field') && substr_count($html, 'name="gpv_stage_artist"') === 1;
		preg_match('/href="([^"]*)"[^>]*>Reset filters<\/a>/', $html, $reset);
		$link = html_entity_decode($reset[1] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
		parse_str((string) wp_parse_url($link, PHP_URL_QUERY), $args);
		$checks['visitor_reset'] = $args === array_diff_key($_GET, array_flip(array('gpv_stage_artist', '_wpnonce')))
			&& wp_parse_url($link, PHP_URL_FRAGMENT) === 'gpv_stage';
		$_GET = array('gpv_stage_2_artist' => '1701', 'gpv_stage_artist' => '1702');
		$copy = do_shortcode($shortcode);
		$checks['visitor_duplicate_key'] = $ids($copy) === array(17001) && str_contains($copy, 'name="gpv_stage_2_artist"');
		$checks['visitor_legacy_isolation'] = $ids(gigpress_shows(array('artist' => '1701', 'limit' => '1'))) === array(17001)
			&& !str_contains(do_shortcode('[gigpress_shows limit="1"]'), 'gigpress-visitor');
		$_GET = array('gpv_other_artist' => '1703');
		$outside = do_shortcode(str_replace('stage', 'other', $shortcode));
		$checks['visitor_outside_scope'] = !$ids($outside) && str_contains($outside, 'Reset filters')
			&& !str_contains($outside, 'gigpress-subscribe') && !str_contains($outside, 'application/ld+json');
	} finally {
		$_GET = $previous;
		if ($query === null) unset($_SERVER['QUERY_STRING']);
		else $_SERVER['QUERY_STRING'] = $query;
	}
	return $checks;
}
