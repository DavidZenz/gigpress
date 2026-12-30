<?php
require_once __DIR__ . "/../lib/public-input.php";

function gigpress_show_related_auto($content = '') {
	return gigpress_show_related(null, $content);
}

function gigpress_show_related($args = array(), $content = '') {
		
	global $is_excerpt, $wpdb, $gpo, $post;
	if( $is_excerpt == TRUE || !is_object($post) ) {
		$is_excerpt = FALSE;
		return $content;
	} else {
	
		extract(shortcode_atts(array(
			'scope' => 'all',
			'sort' => 'asc'
		), $args));
		
		$scope = gigpress_public_choice($scope, array('upcoming', 'past', 'all'), 'all');
		$sort = gigpress_public_sort($sort, 'ASC');

		$date_condition = gigpress_public_scope_sql($scope);
		[, , $show_order] = gigpress_listing_order($scope, $sort, 'alphabetical');
		$shows = $wpdb->get_results(
			$wpdb->prepare("SELECT * FROM " . GIGPRESS_ARTISTS . " AS a, " . GIGPRESS_VENUES . " as v, " . GIGPRESS_SHOWS ." AS s LEFT JOIN  " . GIGPRESS_TOURS . " AS t ON s.show_tour_id = t.tour_id WHERE show_related = %d AND " . $date_condition . " AND " . gigpress_public_show_sql() . " AND s.show_artist_id = a.artist_id AND s.show_venue_id = v.venue_id ORDER BY " . $show_order, $post->ID)
		);
	
		if($shows != FALSE) {
			$shows = array_map('gigpress_sale_public_row', $shows);
			
			$shows_markup = array();
			ob_start();
				
			$count = 1;
			$total_shows = count($shows);
			foreach ($shows as $show) {
				$showdata = gigpress_prepare($show, 'related');						
				include gigpress_template('related');
				if($gpo['output_schema_json'] == 'y')
				{
					$show_markup = gigpress_json_ld($showdata);
					array_push($shows_markup,$show_markup);
				}
				$count++;
			}
			
			$giginfo = ob_get_clean();
			
			if ( $gpo['related_position'] == "before" ) {
				$output = $giginfo . $content;
			} else {
				$output = $content . $giginfo;
			}
			
			if(!empty($shows_markup))
			{
				$output .= gigpress_json_ld_script($shows_markup);
			}
			
			return $output;
							
		} else {
		
			return $content;
		}
	}
}
