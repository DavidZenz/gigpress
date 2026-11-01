<?php
require_once __DIR__ . "/../lib/public-input.php";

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
			'show_menu' => FALSE,
			'show_menu_count' => FALSE,
			'menu_sort' => FALSE,
			'menu_title' => FALSE,
			'year' => FALSE,
			'month' => FALSE
		), $filter)
	);
	
	$scope = gigpress_public_choice($scope, array('upcoming', 'past', 'today', 'all'), 'upcoming');
	$sort = gigpress_public_sort($sort, in_array($scope, array('past', 'all'), true) ? 'DESC' : 'ASC');
	foreach (array('artist', 'tour', 'venue', 'limit') as $argument) $$argument = gigpress_public_id($$argument);
	$group_artists = gigpress_public_choice($group_artists, array('yes', 'no'), 'yes');
	$artist_order = gigpress_public_choice($artist_order, array('custom', 'alphabetical'), 'custom');
	$show_menu = gigpress_public_choice($show_menu, array('monthly', 'yearly'), false);
	$some_results = false;

	$total_artists = $wpdb->get_var("SELECT count(*) from " . GIGPRESS_ARTISTS);
	
	// Date conditionals and sorting based on scope
	switch($scope) {
		case 'upcoming':
			$date_condition = "show_expire >= '" . GIGPRESS_NOW . "'";
			if(empty($sort)) $sort = 'asc';
			break;
		case 'past':
			$date_condition = "show_expire < '" . GIGPRESS_NOW . "'";
			if(empty($sort)) $sort = 'desc';
			break;
		case 'today':
			$date_condition = "show_expire >= '".GIGPRESS_NOW."' AND show_date <= '".GIGPRESS_NOW."'";
			if(empty($sort)) $sort = 'asc';
			break;
		case 'all':
			$date_condition = "show_expire != ''";
			if(empty($sort)) $sort = 'desc';
			break;
	}
	
	// Artist, tour and venue filtering
	if($artist) $further_where .= ' AND show_artist_id = ' . $wpdb->prepare('%d', $artist);
	if($tour) $further_where .= ' AND show_tour_id = ' . $wpdb->prepare('%d', $tour);
	if($venue) $further_where .= ' AND show_venue_id = ' . $wpdb->prepare('%d', $venue);
	
	$date_filter = gigpress_public_dates($year, $month);
	if ($date_filter['queried']) $no_limit = true;
	if ($date_filter['from'] !== null) {
		$further_where .= $wpdb->prepare(' AND show_date BETWEEN %s AND %s', $date_filter['from'], $date_filter['to']);
	}

	$limit = ($limit && !isset($no_limit)) ? ' LIMIT ' . $wpdb->prepare('%d', $limit) : '';
	$artist_order = ($artist_order == 'custom') ?  "artist_order ASC," : '';
	
	// With the new 'all' scope, we should probably have a third message option, but I'm too lazy
	// Really, there should just be one generic 'no shows' message. Oh well.
	$no_results_message = ($scope == 'upcoming') ? wptexturize($gpo['noupcoming']) : wptexturize($gpo['nopast']);
	
	ob_start();
	foreach ($date_filter['errors'] as $error) echo '<p class="gigpress-filter-error" role="status">' . esc_html($error) . '</p>';
	
	// Are we showing our menu?
	if($show_menu) {
		$menu_options = array();
		$menu_options['scope'] = $scope;
		$menu_options['type'] = $show_menu;
		if($menu_title) $menu_options['title'] = $menu_title;
		if($show_menu_count) $menu_options['show_count'] = $show_menu_count;
		if($menu_sort) $menu_options['sort'] = $menu_sort;
		if($artist) $menu_options['artist'] = $artist;
		if($tour) $menu_options['tour'] = $tour;
		if($venue) $menu_options['venue'] = $venue;

		include gigpress_template('before-menu');
		echo gigpress_menu($menu_options);
		include gigpress_template('after-menu');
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
	
	// Fetch unlimited groups together; preserve the legacy per-artist limit path.
	
	if($group_artists == 'yes' && !$artist && $total_artists > 1) { 
		
		$artists = $wpdb->get_results("SELECT * FROM " . GIGPRESS_ARTISTS . " ORDER BY " . $artist_order . "artist_alpha ASC");
		$grouped_shows = array();
		if (!$limit) {
			$all_shows = $wpdb->get_results("SELECT * FROM " . GIGPRESS_ARTISTS . " AS a, " . GIGPRESS_VENUES . " AS v, " . GIGPRESS_SHOWS . " AS s LEFT JOIN " . GIGPRESS_TOURS . " AS t ON s.show_tour_id = t.tour_id WHERE " . $date_condition . " AND show_status != 'deleted' AND s.show_artist_id = a.artist_id AND s.show_venue_id = v.venue_id " . $further_where . " ORDER BY s.show_date " . $sort . ",s.show_expire " . $sort . ",s.show_time " . $sort);
			foreach ((array) $all_shows as $show) $grouped_shows[$show->show_artist_id][] = $show;
		}
		
		foreach($artists as $artist_group) {
			$shows = !$limit ? ($grouped_shows[$artist_group->artist_id] ?? array()) : $wpdb->get_results("SELECT * FROM " . GIGPRESS_ARTISTS . " AS a, " . GIGPRESS_VENUES . " as v, " . GIGPRESS_SHOWS ." AS s LEFT JOIN  " . GIGPRESS_TOURS . " AS t ON s.show_tour_id = t.tour_id WHERE " . $date_condition . " AND show_status != 'deleted' AND s.show_artist_id = " . $artist_group->artist_id . " AND s.show_artist_id = a.artist_id AND s.show_venue_id = v.venue_id " . $further_where . " ORDER BY s.show_date " . $sort . ",s.show_expire " . $sort . ",s.show_time ". $sort . $limit);
			
			if($shows) {
				// For each artist group
				
				$some_results = TRUE;
				$current_tour = '';
				$i = 0;
				$showdata = array(
					'artist' => (!empty($artist_group->artist_url) && !empty($gpo['artist_link'])) ? '<a href="' . esc_url($artist_group->artist_url) . '"' . gigpress_target($artist_group->artist_url) . '>' . gigpress_public_text_fragment($artist_group->artist_name) . '</a>' : gigpress_public_text_fragment($artist_group->artist_name),
					'artist_plain' => wptexturize($artist_group->artist_name),
					'artist_id' => $artist_group->artist_id,
					'artist_url' => (!empty($artist_group->artist_url)) ? esc_url($artist_group->artist_url) : '',
				);
			
				include gigpress_template('shows-artist-heading');
				include $gigpress_list_start_template;
											
				foreach($shows as $show) {
				
					// For each individual show
					
					$showdata = gigpress_prepare($show, 'public');
					
					if($showdata['tour'] && $showdata['tour'] != $current_tour && !$tour) {
						$current_tour = $showdata['tour'];
						include gigpress_template('shows-tour-heading');
					}
					
					$class = $showdata['status'];
					++ $i; $class .= ($i % 2) ? '' : ' gigpress-alt';
					if(!$showdata['tour'] && $current_tour) {
						$current_tour = '';
						$class .= ' gigpress-divider';
					}
					$class .= ($showdata['tour'] && !$tour) ? ' gigpress-tour' : '';
					
					include $gigpress_list_body_template;
					
					if($gpo['output_schema_json'] == 'y')
					{
						$show_markup = gigpress_json_ld($showdata);
						array_push($shows_markup,$show_markup);
					}
				}
				
				include $gigpress_list_end_template;
			}
		}
		
		if($some_results) {
			// After all artist groups		
			include gigpress_template('shows-list-footer');
			if(!empty($shows_markup))
			{
				echo gigpress_json_ld_script($shows_markup);
			}			
		} else {	
			// No shows from any artist
			include gigpress_template('shows-list-empty');
		}
		
	} else {

		// Not grouping by artists

		$shows = $wpdb->get_results("
			SELECT * FROM " . GIGPRESS_ARTISTS . " AS a, " . GIGPRESS_VENUES . " as v, " . GIGPRESS_SHOWS ." AS s LEFT JOIN  " . GIGPRESS_TOURS . " AS t ON s.show_tour_id = t.tour_id WHERE " . $date_condition . " AND show_status != 'deleted' AND s.show_artist_id = a.artist_id AND s.show_venue_id = v.venue_id " . $further_where . " ORDER BY s.show_date " . $sort . ",s.show_expire " . $sort . ",s.show_time " . $sort . $limit);
				
		if($shows) {
		
			$current_tour = '';
			$i = 0;

			include $gigpress_list_start_template;
			
			foreach($shows as $show) {
			
				// For each individual show
				$showdata = gigpress_prepare($show, 'public');
				
				if($showdata['tour'] && $showdata['tour'] != $current_tour && !$tour) {
					$current_tour = $showdata['tour'];
					include gigpress_template('shows-tour-heading');
				}
				
				$class = $showdata['status'];
				++ $i; $class .= ($i % 2) ? '' : ' gigpress-alt';
				if(!$showdata['tour'] && $current_tour) {
					$current_tour = '';
					$class .= ' gigpress-divider';
				}
				$class .= ($showdata['tour'] && !$tour) ? ' gigpress-tour' : '';
				
				include $gigpress_list_body_template;
				
				if($gpo['output_schema_json'] == 'y')
				{
					$show_markup = gigpress_json_ld($showdata);
					array_push($shows_markup,$show_markup);
				}
			}
			
			include $gigpress_list_end_template;
			include gigpress_template('shows-list-footer');

			if(!empty($shows_markup))
			{
				echo gigpress_json_ld_script($shows_markup);
			}
			
		} else {
			// No shows to display
			include gigpress_template('shows-list-empty');
		}	

	}
	
	echo('<!-- Generated by GigPress ' . GIGPRESS_VERSION . ' -->
	');
	return ob_get_clean();	
}


function gigpress_menu($options = null) {
	global $wpdb, $wp_locale;
	$options = shortcode_atts(array('type' => 'monthly', 'base' => get_permalink(), 'scope' => 'upcoming', 'title' => false,
		'id' => 'gigpress_menu', 'show_count' => false, 'artist' => false, 'tour' => false, 'venue' => false, 'sort' => 'desc'), $options);
	$type = gigpress_public_choice($options['type'], array('monthly', 'yearly'), 'monthly');
	$scope = gigpress_public_choice($options['scope'], array('upcoming', 'past', 'all'), 'upcoming');
	$sort = gigpress_public_sort($options['sort'], 'DESC');
	$selection = gigpress_public_dates();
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
	$condition = $scope === 'all' ? "show_date != ''" : $wpdb->prepare('show_date ' . ($scope === 'past' ? '<' : '>=') . ' %s', GIGPRESS_NOW);
	$further_where = '';
	foreach (array('artist', 'tour', 'venue') as $kind) {
		$value = gigpress_public_id($options[$kind]);
		if ($value) $further_where .= $wpdb->prepare(' AND show_' . $kind . '_id = %d', $value);
	}
	$monthly = $type === 'monthly';
	$dates = $wpdb->get_results('SELECT YEAR(show_date) AS year, ' . ($monthly ? 'MONTH(show_date) AS month, ' : '')
		. 'count(show_id) AS shows FROM ' . GIGPRESS_SHOWS . " WHERE show_status != 'deleted' AND " . $condition . $further_where
		. ' GROUP BY YEAR(show_date)' . ($monthly ? ', MONTH(show_date)' : '') . ' ORDER BY MIN(show_date) ' . $sort);
	$parts = wp_parse_url($base); $query = array();
	if (!empty($parts['query'])) parse_str($parts['query'], $query);
	$action = preg_replace('/[?#].*\z/', '', $base);
	$current = $selection['year'] !== null ? sprintf('%04d', $selection['year']) : '';
	if ($monthly) $current = $current !== '' && $selection['month'] !== null ? $current . sprintf('-%02d', $selection['month']) : '';
	ob_start();
	foreach (array_unique($errors) as $error) echo '<p class="gigpress-filter-error" role="status">' . esc_html($error) . '</p>';
	if ($dates) { ?>
		<form class="gigpress-date-filter" method="get" action="<?php echo esc_url($action); ?>">
			<?php gigpress_public_hidden_query($query); ?>
			<label for="<?php echo esc_attr($id); ?>"><?php echo esc_html($title); ?></label>
			<select name="gigpress_date" class="gigpress_menu" id="<?php echo esc_attr($id); ?>">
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


function gigpress_has_upcoming($filter = null)
{
	global $wpdb;
	$further_where = '';
	extract(shortcode_atts(array(
			'tour' => FALSE,
			'artist' => FALSE,
			'venue' => FALSE
		), $filter)
	);
	
	// Artist, tour and venue filtering
	if($artist) $further_where .= ' AND show_artist_id = ' . $wpdb->prepare('%d', $artist);
	if($tour) $further_where .= ' AND show_tour_id = ' . $wpdb->prepare('%d', $tour);
	if($venue) $further_where .= ' AND show_venue_id = ' . $wpdb->prepare('%d', $venue);

	$shows = $wpdb->get_results("
			SELECT show_id 
			FROM " . GIGPRESS_SHOWS ." 
			WHERE show_expire >= '" . GIGPRESS_NOW . "' 
			AND show_status != 'deleted'" . $further_where . " 
			LIMIT 1
		");
	if($shows) return true;
	
	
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
