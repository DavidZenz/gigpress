<?php
require_once __DIR__ . '/../lib/visitor-filters.php';

// These two functions are for backwards-compatibility the shortcodes used in GigPress < 2.0
function gigpress_upcoming($filter = null, $content = null) {
	if(!is_array($filter)) $filter = array();
	$filter['scope'] = 'upcoming';
	return gigpress_shows($filter, $content);
}
function gigpress_archive($filter = null, $content = null) {
	if(!is_array($filter)) $filter = array();
	$filter['scope'] = 'past';
	return gigpress_shows($filter, $content);
}


function gigpress_shows($filter = null, $content = null) {
	return gigpress_render_shows($filter, $content);
}

/** Shared public output for classic shortcodes and the dynamic block. */
function gigpress_render_shows($filter, $content = null, ?string $instance = null) {

	global $wpdb, $gpo;
	$further_where = $limit = '';
	
	extract(shortcode_atts(array(
			'tour' => FALSE,
			'artist' => FALSE,
			'venue' => FALSE,
			'limit' => FALSE,
			'scope' => 'upcoming',
			'sort' => FALSE,
			'group_artists' => 'yes',
			'artist_order' => 'custom',
			'visitor_filters' => '',
			'filter_id' => '',
			'show_menu' => FALSE,
			'show_menu_count' => FALSE,
			'menu_sort' => FALSE,
			'menu_title' => FALSE,
			'year' => FALSE,
			'month' => FALSE
		), $filter)
	);
	
	$scope = gigpress_listing_scope($scope);
	$listing_filters = gigpress_listing_filters(compact('artist', 'tour', 'venue'));
	if ($listing_filters === null) return gigpress_listing_error();
	$visitor = null;
	if ($visitor_filters !== '') {
		try {
			$visitor = gigpress_visitor_selection($visitor_filters, $filter_id, $listing_filters, $scope,
				gigpress_public_dates($year, $month, array()));
		} catch (RuntimeException $error) {
			return gigpress_listing_error();
		}
		if ($visitor === null) return gigpress_listing_error();
		$instance = $visitor['key'];
		$listing_filters = $visitor['filters'];
	}
	$listing_multi = false;
	// Existing templates use these scalars to hide the column or heading for a single entity.
	foreach (array('artist', 'tour', 'venue') as $key) {
		$ids = $listing_filters[$key] ?? array();
		if (count($ids) > 1) $listing_multi = true;
		$$key = count($ids) === 1 ? $ids[0] : false;
	}
	$limit = gigpress_public_id($limit);
	$group_artists = gigpress_public_choice($group_artists, array('yes', 'no'), 'yes');
	$artist_order = gigpress_public_choice($artist_order, array('custom', 'alphabetical'), 'custom');
	$show_menu = gigpress_public_choice($show_menu, array('monthly', 'yearly'), false);
	$some_results = false;

	$total_artists = $wpdb->get_var("SELECT count(*) from " . GIGPRESS_ARTISTS);
	
	$source = gigpress_listing_source($listing_filters, $scope);
	$date_key = $instance === null ? 'gigpress_date' : 'gigpress_date_' . $instance;
	$request = null;
	if ($instance !== null) {
		$request = $show_menu && array_key_exists($date_key, $_GET) ? array('gigpress_date' => $_GET[$date_key]) : array();
	}
	$date_filter = $visitor['period'] ?? gigpress_public_dates($year, $month, $request);
	if ($date_filter['queried']) $no_limit = true;
	$further_where = gigpress_listing_period_sql($date_filter);

	$limit = ($limit && !isset($no_limit)) ? ' LIMIT ' . $wpdb->prepare('%d', $limit) : '';
	[$sort, $artist_sort, $show_order] = gigpress_listing_order($scope, $sort, $artist_order);
	
	$no_results_message = match ($scope) {
		'upcoming' => wptexturize($gpo['noupcoming']),
		'past' => wptexturize($gpo['nopast']),
		default => esc_html__('No shows match this selection.', 'gigpress'),
	};
	$rows_sql = 'SELECT *' . $source . $further_where;
	
	ob_start();
	if ($visitor) {
		include gigpress_template('before-menu');
		gigpress_visitor_form($visitor);
		include gigpress_template('after-menu');
		if (!$visitor['valid']) return ob_get_clean();
	} elseif ($show_menu) {
		$menu_options = array('scope' => $scope, 'type' => $show_menu) + gigpress_ical_filter_values($listing_filters);
		if ($instance !== null) $menu_options['id'] = 'gigpress_menu_' . $instance;
		if ($menu_title) $menu_options['title'] = $menu_title;
		if ($show_menu_count) $menu_options['show_count'] = $show_menu_count;
		if ($menu_sort) $menu_options['sort'] = $menu_sort;
		include gigpress_template('before-menu');
		echo gigpress_listing_menu($menu_options, $listing_filters, $date_filter, $date_key);
		include gigpress_template('after-menu');
	} else {
		foreach ($date_filter['errors'] as $error) echo '<p class="gigpress-filter-error" role="status">' . esc_html($error) . '</p>';
	}
	
	$shows_markup = array();
	// Resolve the complete structural set before a bundled-only style opt-in is emitted.
	$gigpress_list_start_template = gigpress_template('shows-list-start');
	$gigpress_list_body_template = gigpress_template('shows-list');
	$gigpress_list_end_template = gigpress_template('shows-list-end');
	$gigpress_bundled_templates = trailingslashit(WP_PLUGIN_DIR) . 'gigpress/templates/';
	$gigpress_bundled_layout = realpath($gigpress_list_start_template) === realpath($gigpress_bundled_templates . 'shows-list-start.php')
		&& realpath($gigpress_list_body_template) === realpath($gigpress_bundled_templates . 'shows-list.php')
		&& realpath($gigpress_list_end_template) === realpath($gigpress_bundled_templates . 'shows-list-end.php');
	
	$grouped = $total_artists > 1 && gigpress_listing_grouped($group_artists, $listing_filters);
	$grouped_shows = array();
	if (!$grouped) {
		$artists = array(null);
		$shows = $wpdb->get_results($rows_sql . ' ORDER BY ' . $show_order . $limit);
	} elseif ($limit) {
		// Query only artists with matching rows. The display limit applies separately to each.
		$artists = $wpdb->get_results('SELECT DISTINCT a.*' . $source . $further_where . ' ORDER BY ' . $artist_sort);
	} else {
		$artists = array();
		foreach ($wpdb->get_results($rows_sql . " ORDER BY $artist_sort, $show_order") as $row) {
			$artists[$row->artist_id] ??= $row;
			$grouped_shows[$row->artist_id][] = $row;
		}
	}

	foreach ($artists as $artist_group) {
		if ($grouped) {
			$shows = $limit
				? $wpdb->get_results($rows_sql . $wpdb->prepare(' AND s.show_artist_id = %d', $artist_group->artist_id)
					. ' ORDER BY ' . $show_order . $limit)
				: $grouped_shows[$artist_group->artist_id];
		}
		if (!$shows) continue;
		$some_results = true;
		$current_tour = '';
		$i = 0;
		if ($grouped) {
			$showdata = array(
				'artist' => (!empty($artist_group->artist_url) && !empty($gpo['artist_link'])) ? '<a href="' . esc_url($artist_group->artist_url) . '"' . gigpress_target($artist_group->artist_url) . '>' . gigpress_public_text_fragment($artist_group->artist_name) . '</a>' : gigpress_public_text_fragment($artist_group->artist_name),
				'artist_plain' => wptexturize($artist_group->artist_name),
				'artist_id' => $artist_group->artist_id,
				'artist_url' => !empty($artist_group->artist_url) ? esc_url($artist_group->artist_url) : '',
			);
			include gigpress_template('shows-artist-heading');
		}
		include $gigpress_list_start_template;
		foreach ($shows as $show) {
			$showdata = gigpress_prepare($show, 'public');
			if ($showdata['tour'] && $showdata['tour'] != $current_tour && !$tour) {
				$current_tour = $showdata['tour'];
				include gigpress_template('shows-tour-heading');
			}
			$class = $showdata['status'];
			$class .= (++$i % 2) ? '' : ' gigpress-alt';
			if (!$showdata['tour'] && $current_tour) {
				$current_tour = '';
				$class .= ' gigpress-divider';
			}
			$class .= ($showdata['tour'] && !$tour) ? ' gigpress-tour' : '';
			include $gigpress_list_body_template;
			if ($gpo['output_schema_json'] === 'y') $shows_markup[] = gigpress_json_ld($showdata);
		}
		include $gigpress_list_end_template;
	}

	if ($some_results) {
		include gigpress_template('shows-list-footer');
		if ($shows_markup) echo gigpress_json_ld_script($shows_markup);
	} else {
		include gigpress_template('shows-list-empty');
	}

	echo('<!-- Generated by GigPress ' . GIGPRESS_VERSION . ' -->
	');
	return ob_get_clean();	
}


function gigpress_menu($options = null) {
	$options = (array) $options;
	$filters = gigpress_listing_filters($options);
	if ($filters === null) return gigpress_listing_error();
	return gigpress_listing_menu($options, $filters, gigpress_public_dates());
}

/** Embedded menus reuse the already resolved entities and period of their listing. */
function gigpress_listing_menu(array $options, array $filters, array $selection, string $date_key = 'gigpress_date'): string {
	global $wpdb, $wp_locale;
	$local_menu = !isset($options['base']);
	$options = shortcode_atts(array('type' => 'monthly', 'base' => get_permalink() ?: home_url('/'), 'scope' => 'upcoming', 'title' => false,
		'id' => 'gigpress_menu', 'show_count' => false, 'sort' => 'desc'), $options);
	$type = gigpress_public_choice($options['type'], array('monthly', 'yearly'), 'monthly');
	$scope = gigpress_listing_scope($options['scope']);
	$sort = gigpress_public_sort($options['sort'], 'DESC');
	$errors = $selection['errors'];
	$id = is_scalar($options['id']) ? (string) $options['id'] : '';
	if (!preg_match('/\A[A-Za-z0-9_.:-]{1,128}\z/', $id)) {
		$id = 'gigpress_menu';
		$errors[] = __('The date menu identifier was invalid. Its default identifier is used.', 'gigpress');
	}
	$base = gigpress_public_menu_base($options['base']);
	if ($base === false) {
		$base = gigpress_public_menu_base(get_permalink()) ?: home_url('/');
		$errors[] = __('The date menu destination was invalid. The current page is used.', 'gigpress');
	}
	$title = is_scalar($options['title']) && (string) $options['title'] !== '' ? wp_strip_all_tags((string) $options['title'])
		: ($type === 'monthly' ? __('Select Month', 'gigpress') : __('Select Year', 'gigpress'));
	$monthly = $type === 'monthly';
	$dates = $wpdb->get_results('SELECT YEAR(s.show_date) AS year, ' . ($monthly ? 'MONTH(s.show_date) AS month, ' : '')
		. 'COUNT(*) AS shows' . gigpress_listing_source($filters, $scope)
		. ' GROUP BY YEAR(s.show_date)' . ($monthly ? ', MONTH(s.show_date)' : '') . ' ORDER BY MIN(s.show_date) ' . $sort);
	$parts = wp_parse_url($base); $query = array();
	if (!empty($parts['query'])) parse_str($parts['query'], $query);
	// Only the site's own default menu should carry other listings' date choices.
	if ($local_menu) $query += gigpress_sibling_dates($date_key);
	unset($query[$date_key]);
	$action = preg_replace('/[?#].*\z/', '', $base);
	$current = $selection['year'] !== null ? sprintf('%04d', $selection['year']) : '';
	if ($monthly) $current = $current !== '' && $selection['month'] !== null ? $current . sprintf('-%02d', $selection['month']) : '';
	ob_start();
	foreach (array_unique($errors) as $error) echo '<p class="gigpress-filter-error" role="status">' . esc_html($error) . '</p>';
	if ($dates) { ?>
		<form class="gigpress-date-filter" method="get" action="<?php echo esc_url($action); ?>">
			<?php gigpress_public_hidden_query($query, date_key: $date_key); ?>
			<label for="<?php echo esc_attr($id); ?>"><?php echo esc_html($title); ?></label>
			<select name="<?php echo esc_attr($date_key); ?>" class="gigpress_menu" id="<?php echo esc_attr($id); ?>">
				<option value=""><?php esc_html_e('All dates', 'gigpress'); ?></option>
				<?php foreach ($dates as $date) {
					$value = sprintf('%04d', (int) $date->year) . ($monthly ? sprintf('-%02d', (int) $date->month) : '');
					$label = ($monthly ? $wp_locale->get_month((int) $date->month) . ' ' : '') . (int) $date->year;
					if ($options['show_count'] === 'yes') $label .= ' (' . (int) $date->shows . ')'; ?>
					<option value="<?php echo esc_attr($value); ?>"<?php selected($value, $current); ?>><?php echo esc_html($label); ?></option>
				<?php } ?>
			</select>
			<button type="submit"><?php esc_html_e('Show dates', 'gigpress'); ?></button>
		</form>
	<?php }
	return ob_get_clean();
}


function gigpress_has_upcoming($filter = null) {
	global $wpdb;
	$filters = gigpress_listing_filters((array) $filter);
	if ($filters === null) return false;
	return (bool) $wpdb->get_var('SELECT s.show_id' . gigpress_listing_source($filters, 'upcoming') . ' LIMIT 1');
}

function gigpress_json_ld($showdata)
{
	$plain = isset($showdata['plain']) && is_array($showdata['plain']) ? $showdata['plain'] : array();
	$plain_value = function ($key, $legacy) use ($plain, $showdata) {
		return array_key_exists($key, $plain) ? $plain[$key] : ($showdata[$legacy] ?? '');
	};

	// Start array for single event
	$show_markup = array("@context" => "http://schema.org", "@type" => "Event");
	
	// Add show level attributes
	$show_markup['name'] = (!empty($showdata['tour'])) ? $plain_value('tour', 'tour') : $plain_value('artist', 'artist_plain');
	$show_markup['startDate'] = $showdata['iso_date'];
	if(!empty($showdata['related_url']))
	{
		$show_markup['url'] = $showdata['related_url'];
	}
	elseif(!empty($showdata['external_url']))
	{
		$show_markup['url'] = $showdata['external_url'];
	}
	if(!empty($showdata['iso_end_date']) && $showdata['iso_end_date'] != $showdata['iso_date']) { $show_markup['endDate'] = $showdata['iso_end_date']; }
	if(!empty($plain_value('notes', 'notes'))) { $show_markup['description'] = $plain_value('notes', 'notes'); }
	if(!empty($showdata['status']) && $showdata['status'] == "cancelled") { $show_markup['eventStatus'] = "EventCancelled"; }
	$plain_admittance = $plain_value('admittance', 'admittance');
	if(!empty($plain_admittance)) { $show_markup['typicalAgeRange'] = $plain_admittance; }

	// Create performer
	$performer_markup = array("@type" => "Organization");
	
	// Add performer attributes
	$performer_markup['name'] = $plain_value('artist', 'artist_plain');
	if(!empty($showdata['artist_url'])) { $performer_markup['url'] = $showdata['artist_url']; }
	
	// Merge performer into show
	$show_markup['performers'] = $performer_markup;

	// Create venue
	$location_markup = array("@type" => "Place");
	
	//Add venue attributes
	$location_markup['name'] = $plain_value('venue', 'venue_plain');
	if(!empty($showdata['venue_url'])) { $location_markup['url'] = $showdata['venue_url']; }
	$plain_venue_phone = $plain_value('venue_phone', 'venue_phone');
	if(!empty($plain_venue_phone)) { $location_markup['telephone'] = $plain_venue_phone; }

	// Create venue address
	$address_markup = array("@type" => "PostalAddress");
	
	//Add address attributes
	if(!empty($plain_value('address', 'address_plain'))) { $address_markup['streetAddress'] = $plain_value('address', 'address_plain'); }
	$address_markup['addressLocality'] = $plain_value('city', 'city_plain');
	$plain_state = $plain_value('state', 'state');
	$plain_postal_code = $plain_value('postal_code', 'postal_code');
	if(!empty($plain_state)) { $address_markup['addressRegion'] = $plain_state; }
	if(!empty($plain_postal_code)) { $address_markup['postalCode'] = $plain_postal_code; }
	$plain_country = $plain_value('country', 'country');
	if(!empty($plain_country)) { $address_markup['addressCountry'] = $plain_country; }

	// Merge address into venue
	$location_markup['address'] = $address_markup;

	// Merge venue into show
	$show_markup['location'] = $location_markup;

	// Create offer
	$offer_markup = array("@type" => "Offer");

	// Add offer attributes
	$plain_price = $plain_value('price', 'price');
	if(!empty($plain_price)) { $offer_markup['price'] = $plain_price; }
	$plain_ticket_url = $plain_value('ticket_url', 'ticket_url');
	if(!empty($plain_ticket_url)) { $offer_markup['url'] = $plain_ticket_url; }
	$plain_ticket_phone = $plain_value('ticket_phone', 'ticket_phone');
	if(!empty($plain_ticket_phone)) { $offer_markup['seller'] = array("@type" => "Organization", "telephone" => $plain_ticket_phone); }
	if(!empty($showdata['status']) && $showdata['status'] == "soldout") { $offer_markup['availability'] = "SoldOut"; }

	// Merge offer into show (if any fields were added)
	if(count($offer_markup) > 1) {
		$show_markup['offers'] = $offer_markup;
	}
	
	return $show_markup;
}

/** Serialize structured data without allowing stored values to terminate its script element. */
function gigpress_json_ld_script($payload) {
	$json = wp_json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
	if ($json === false) return '';
	return '<script type="application/ld+json">' . $json . '</script>';
}
