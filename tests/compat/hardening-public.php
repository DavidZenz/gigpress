<?php
function gigpress_hardening_public() {
	global $wpdb, $gpo, $post, $is_excerpt, $pluginErrors;
	$seed = gigpress_hardening_seed(); $checks = array();
	$oldGet = $_GET; $oldRequest = $_REQUEST; $oldGpo = $gpo; $oldPost = $post;
	$gpo['output_schema_json'] = 'n';
	$postId = wp_insert_post(array('post_title' => 'Hardening shortcode page', 'post_status' => 'publish'));
	$post = get_post($postId); $is_excerpt = false;
	$queries = array();
	$capture = function ($sql) use (&$queries) { if (strpos($sql, GIGPRESS_SHOWS) !== false) $queries[] = $sql; return $sql; };
	add_filter('query', $capture);
	try {
		$_GET = $_REQUEST = array();
		foreach (array('ASC, IF(1=1,0,1)', 'DESC; SELECT 123', 'asc /* injected */', array('desc'), null, true, ' dEsC ') as $index => $sort) {
			$queries = array();
			gigpress_shows(array('scope' => 'all', 'sort' => $sort, 'artist' => $seed['artist'], 'group_artists' => 'no'));
			gigpress_menu(array('scope' => 'all', 'sort' => $sort));
			gigpress_show_related(array('sort' => $sort));
			gigpress_sidebar(array('scope' => 'all', 'sort' => $sort));
			$checks['sort_' . $index . '_only_known_directions'] = count($queries) >= 4 && !array_filter($queries, function ($sql) {
				return strpos($sql, 'IF(1=1') !== false || strpos($sql, 'SELECT 123') !== false || strpos($sql, 'injected') !== false
					|| preg_match('/ORDER BY[^;]*(?:Array|true|false)/', $sql);
			});
			if ($index === 6) $checks['mixed_case_desc_preserved'] = (bool) array_filter($queries, function ($sql) { return strpos($sql, 'show_date DESC') !== false; });
		}
		foreach (array('monthly', 'yearly') as $type) {
			foreach (array('javascript:alert(1)', 'java&#x73;cript:alert(1)', '//evil.example.test/x', 'https://example.test/" onfocus="alert(1)', 'https://example.test/%0aevil', array('https://example.test')) as $index => $base) {
				$html = gigpress_menu(array('scope' => 'all', 'type' => $type, 'id' => 'bad" onclick="alert(1)', 'base' => $base));
				$xpath = gigpress_hardening_dom($html);
				$checks['menu_' . $type . '_' . $index . '_safe_attributes'] = $xpath->query('//select[@onclick or @onfocus] | //option[@onclick or @onfocus]')->length === 0
					&& $xpath->query('//form[starts-with(@action,"javascript:") or starts-with(@action,"//evil")]')->length === 0
					&& $xpath->query('//form[@method="get"]//label[@for="gigpress_menu"]')->length === 1
					&& $xpath->query('//form//button[@type="submit"]')->length === 1;
			}
		}
		$_GET = $_REQUEST = array('gigpress_date' => '2032-10');
		$menu = gigpress_hardening_dom(gigpress_menu(array('scope' => 'all', 'id' => 'custom-date:menu', 'base' => home_url('/?page_id=321&amp;keep=one%20two'))));
		$checks['legitimate_id_base_and_query_preserved'] = $menu->query('//select[@id="custom-date:menu" and @name="gigpress_date"]')->length === 1
			&& $menu->query('//input[@name="page_id" and @value="321"]')->length === 1
			&& $menu->query('//input[@name="keep" and @value="one two"]')->length === 1;
		$checks['native_get_selection_retained'] = $menu->query('//option[@value="2032-10" and @selected]')->length === 1;
		$html = gigpress_shows(array('scope' => 'all', 'artist' => $seed['artist'], 'group_artists' => 'no'));
		$checks['native_get_filters_correct_records'] = strpos($html, 'data-show-id="' . $seed['shows'][1] . '"') !== false
			&& strpos($html, 'data-show-id="' . $seed['shows'][2] . '"') !== false && strpos($html, 'data-show-id="' . $seed['shows'][0] . '"') === false;
		$_GET = $_REQUEST = array();
		foreach (array('October', 'oct', '10', '010', array('10'), 'nonsense', '', 13, -1) as $index => $month) {
			$html = gigpress_shows(array('scope' => 'all', 'artist' => $seed['artist'], 'year' => '2032', 'month' => $month, 'group_artists' => 'no'));
			$checks['month_' . $index . '_no_type_failure'] = is_string($html);
			if ($index < 3) $checks['month_' . $index . '_correct_membership'] = strpos($html, 'data-show-id="' . $seed['shows'][1] . '"') !== false && strpos($html, 'data-show-id="' . $seed['shows'][0] . '"') === false;
		}
		foreach (array(array('gpy' => '2032', 'gpm' => array('10')), array('gigpress_date' => array('2032-10')), array('gigpress_date' => '2032-99'), array('gpy' => '1e03', 'gpm' => 'October')) as $index => $request) {
			$_GET = $_REQUEST = $request;
			$html = gigpress_shows(array('scope' => 'all', 'artist' => $seed['artist'], 'group_artists' => 'no'));
			$checks['malformed_request_' . $index . '_actionable'] = strpos($html, 'gigpress-filter-error') !== false;
		}
		$_GET = $_REQUEST = array();
		$checks['invalid_scope_type_safe_defaults'] = is_string(gigpress_shows(array('scope' => array('all'), 'show_menu' => array('monthly'))))
			&& is_string(gigpress_menu(array('scope' => array('all'), 'type' => array('monthly'))));
		$wpdb->update(GIGPRESS_SHOWS, array('show_notes' => null), array('show_id' => $seed['shows'][0]));
		$errorCount = count($pluginErrors);
		gigpress_shows(array('scope' => 'all', 'artist' => $seed['artist']));
		$checks['legacy_null_notes_render_without_errors'] = count($pluginErrors) === $errorCount;
	} finally {
		remove_filter('query', $capture); $_GET = $oldGet; $_REQUEST = $oldRequest; $gpo = $oldGpo; $post = $oldPost;
	}
	require_once __DIR__ . '/publication-output.php';
	return array('checks' => $checks + gigpress_publication_output_checks());
}
