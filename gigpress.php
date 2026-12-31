<?php
/*
Plugin Name: GigPress
Plugin URI: https://github.com/DavidZenz/gigpress
Description: GigPress is a live performance listing and management plugin built for musicians and performers.
Version: 2.11.0
Update URI: https://github.com/DavidZenz/gigpress
Author: Derek Hogue and David Zenz
Author URI: https://github.com/DavidZenz/gigpress/graphs/contributors
Text Domain: gigpress
Requires at least: 7.0
Requires PHP: 8.3

Copyright 2007-2015 DEREK HOGUE

This program is free software; you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation; either version 2 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
GNU General Public License for more details.
*/

if (PHP_VERSION_ID < 80300) {
    function gigpress_php_compatibility_notice() {
        if (current_user_can('activate_plugins')) {
            echo '<div class="notice notice-warning"><p>' . esc_html('GigPress requires PHP 8.3 or newer. This site is running an incompatible PHP version.') . '</p></div>';
        }
    }

    add_action('admin_notices', 'gigpress_php_compatibility_notice');
} else {
global $wpdb;

// Define useful constants
define('GIGPRESS_SHOWS', $wpdb->prefix . 'gigpress_shows');
define('GIGPRESS_TOURS', $wpdb->prefix . 'gigpress_tours');
define('GIGPRESS_ARTISTS', $wpdb->prefix . 'gigpress_artists');
define('GIGPRESS_VENUES', $wpdb->prefix . 'gigpress_venues');
define('GIGPRESS_VERSION', '2.11.0');
define('GIGPRESS_DB_VERSION', '1.11');
define('GIGPRESS_RSS', get_bloginfo('url') . '/?feed=gigpress');
define('GIGPRESS_ICAL', get_bloginfo('url') . '/?feed=gigpress-ical');
define('GIGPRESS_WEBCAL', str_replace('http://', 'webcal://', GIGPRESS_ICAL));
/** Use a single UTC time source for public cutoffs and the final check under the site lock. */
function gigpress_current_instant(): int {
	$now = time();
	$value = apply_filters('gigpress_current_instant', $now);
	return is_int($value) && $value > 0 ? $value : $now;
}
define('GIGPRESS_REQUEST_TIME', gigpress_current_instant());
require_once __DIR__ . '/lib/public-day.php';
define('GIGPRESS_NOW', gigpress_public_day(''));
define('GIGPRESS_DEBUG', '');

require_once __DIR__ . '/lib/updates.php';
if (plugin_basename(__FILE__) === 'gigpress/gigpress.php') {
    GigPress\Updates\register();
}

require_once __DIR__ . '/lib/publication.php';
require_once __DIR__ . '/lib/event-time.php';
require_once __DIR__ . '/lib/sale.php';
require_once __DIR__ . '/lib/calendar-state.php';
require_once __DIR__ . '/admin/csv-preview.php';
require('admin/db.php');
require_once __DIR__ . '/lib/mutation-lock.php';

$gigpress_bootstrap = gigpress_db_bootstrap();
if ($gigpress_bootstrap['status'] !== 'ready') {
    add_action('admin_notices', 'gigpress_db_upgrade_notice');
    return;
}

define('GIGPRESS_URL', ($gpo['shows_page']) ? esc_url($gpo['shows_page']) : get_bloginfo('url'));

// Pull in all of our required files
require('admin/new.php');
require('admin/shows.php');
require('admin/artists.php');
require('admin/venues.php');
require('admin/tours.php');
require('admin/settings.php');
require_once __DIR__ . '/admin/calendar-builder.php';
require_once __DIR__ . '/admin/listing-builder.php';
require('admin/csv-export.php');
require('admin/csv.php');
require('admin/import-export.php');
require_once __DIR__ . '/admin/permanent-delete.php';
require_once __DIR__ . '/admin/bulk-store.php';

require('output/gigpress_shows.php');
require_once __DIR__ . '/lib/shows-block.php';
require('output/gigpress_related.php');
require('output/gigpress_sidebar.php');
require('output/feed.php');
require('output/ical.php');

global $gp_countries;
require('lib/countries.php');


function gigpress_admin_menu() {
	
	global $gpo, $wp_version, $menu;
	
	$add = __("Add a show", "gigpress");
	$shows = __("Shows", "gigpress");
	$builder = __('Listing Builder', 'gigpress');
	$artists = __("Artists", "gigpress");
	$venues = __("Venues", "gigpress");
	$tours = __("Tours", "gigpress");
	$settings = __("Settings", "gigpress");
	$export = __("Import/Export", "gigpress");
	
	$icon = ($wp_version >= 3.8) ? 'dashicons-calendar' : plugins_url('images/gigpress-icon-16.png', __FILE__);
	
	add_menu_page("GigPress &rsaquo; $add", "GigPress", $gpo['user_level'], __FILE__, "gigpress_add", $icon);
	// By setting the unique identifier of the submenu page to be __FILE__,
	// we let it be the first page to load when the top-level menu item is clicked
	add_submenu_page(__FILE__, "GigPress &rsaquo; $add", $add, $gpo['user_level'], __FILE__, "gigpress_add");
	$shows_hook = add_submenu_page(__FILE__, "GigPress &rsaquo; $shows", $shows, $gpo['user_level'], "gigpress-shows", "gigpress_admin_shows");
	if ($shows_hook) add_action('load-' . $shows_hook, 'gigpress_shows_load');
	add_submenu_page(__FILE__, "GigPress &rsaquo; $builder", $builder, $gpo['user_level'], 'gigpress-listing-builder', 'gigpress_listing_builder');
	add_submenu_page(__FILE__, "GigPress &rsaquo; $artists", $artists, $gpo['user_level'], "gigpress-artists", "gigpress_artists");
	add_submenu_page(__FILE__, "GigPress &rsaquo; $venues", $venues, $gpo['user_level'], "gigpress-venues", "gigpress_venues");
	add_submenu_page(__FILE__, "GigPress &rsaquo; $tours", $tours, $gpo['user_level'], "gigpress-tours", "gigpress_tours");
	add_submenu_page(__FILE__, "GigPress &rsaquo; $settings", $settings, 'manage_options', "gigpress-settings", "gigpress_settings");
	add_submenu_page(__FILE__, "GigPress &rsaquo; $export", $export, $gpo['user_level'], "gigpress-import-export", "gigpress_import_export");
	
	if(GIGPRESS_DEBUG) {
		require('admin/debug.php');
		add_submenu_page(__FILE__, "GigPress &rsaquo; Debug", 'Debug', 'manage_options', "gigpress-debug", "gigpress_debug");
	}	

	$menu_slugs = array();
	foreach((array) $menu as $menu_item) {
		if(isset($menu_item[2])) {
			$menu_slugs[] = $menu_item[2];
		}
	}
	if(in_array('edit-comments.php', $menu_slugs, true) && in_array('gigpress/gigpress.php', $menu_slugs, true) && !in_array('separator-gp', $menu_slugs, true)) {
		$menu[] = array('', 'read', 'separator-gp', '', 'wp-menu-separator');
	}

}


function gigpress_admin_head()	{
	wp_enqueue_script('jquery');
	wp_enqueue_script('jquery-ui-sortable');
	wp_enqueue_script('gigpress-admin-js', plugins_url('scripts/gigpress-admin.js', __FILE__), array('jquery'), filemtime(__DIR__ . '/scripts/gigpress-admin.js'));
	wp_localize_script('gigpress-admin-js', 'gigpressAdmin', array(
		'reorderNonce' => wp_create_nonce('gigpress-reorder-artists'),
		'reorderError' => __('Artist order could not be updated. Reload and retry.', 'gigpress'),
		'reorderPending' => __('Saving artist order…', 'gigpress'),
		'reorderPosition' => __('%1$s is now position %2$d of %3$d.', 'gigpress'),
		'entityMatches' => __('Matches: %d. Your current selection remains available.', 'gigpress'),
		'exportPreview' => array(
			'nonce' => wp_create_nonce('gigpress-export-preview'),
			'template' => __('Artist: %1$s; Tour: %2$s; Date scope: %3$s; matching shows: %4$d.', 'gigpress'),
			'updating' => __('updating…', 'gigpress'),
			'error' => __('count unavailable; try reloading the page', 'gigpress'),
		),
		'calendarPreview' => array(
			'nonce' => wp_create_nonce('gigpress-calendar-preview'),
			'updating' => __('Updating calendar preview…', 'gigpress'),
			'error' => __('Could not update the calendar. Try again.', 'gigpress'),
			'urlCopied' => __('Calendar URL copied.', 'gigpress'),
			'shortcodeCopied' => __('Shortcode copied.', 'gigpress'),
			'manual' => __('Copy was not confirmed. The text is selected for manual copying.', 'gigpress'),
		),
	));
	wp_enqueue_style('gigpress-admin-css', plugins_url('css/gigpress-admin.css', __FILE__), array(), filemtime(__DIR__ . '/css/gigpress-admin.css'));
}


function gigpress_enqueue_admin_assets($hook) {
	$page = is_string($_GET['page'] ?? null) ? wp_unslash($_GET['page']) : '';
	if (in_array($page, array('gigpress-shows', 'gigpress-listing-builder'), true) && $hook === 'gigpress_page_' . $page) {
		wp_enqueue_script('gigpress-listing-filters', plugins_url('scripts/listing-filters.js', __FILE__), array(), filemtime(__DIR__ . '/scripts/listing-filters.js'), true);
	}
	if ($page === 'gigpress-listing-builder' && $hook === 'gigpress_page_gigpress-listing-builder') {
		wp_enqueue_style('gigpress-admin-css', plugins_url('css/gigpress-admin.css', __FILE__), array(), filemtime(__DIR__ . '/css/gigpress-admin.css'));
		wp_enqueue_script('gigpress-listing-builder', plugins_url('scripts/listing-builder.js', __FILE__), array('gigpress-listing-filters'), filemtime(__DIR__ . '/scripts/listing-builder.js'), true);
		wp_localize_script('gigpress-listing-builder', 'gigpressListing', array(
			'updating' => __('Updating preview…', 'gigpress'),
			'failed' => __('Could not load the listing. Update the preview to try again.', 'gigpress'),
			'copied' => __('Shortcode copied.', 'gigpress'),
			'manual' => __('The shortcode is selected. Copy it manually.', 'gigpress'),
		));
		add_filter('admin_footer_text', 'gigpress_admin_footer');
		return;
	}
	if (get_current_screen() && in_array($page, array(plugin_basename(__FILE__), 'gigpress/gigpress.php', 'gigpress-shows', 'gigpress-artists', 'gigpress-venues', 'gigpress-tours', 'gigpress-settings', 'gigpress-import-export', 'gigpress-debug'), true)
		&& ($hook === 'toplevel_page_gigpress/gigpress' || strpos($hook, '_page_gigpress') !== false)) {
		gigpress_admin_head();
		add_filter('admin_footer_text', 'gigpress_admin_footer');
	}
}

function gigpress_admin_footer() {
	return '<a href="https://github.com/DavidZenz/gigpress">GigPress ' . esc_html(GIGPRESS_VERSION) . '</a> · '
		. '<a href="https://github.com/DavidZenz/gigpress#readme">' . esc_html__('Documentation', 'gigpress') . '</a>';
}


function gigpress_js() {
	global $gpo;
	if(!empty($gpo['load_jquery'])) {
		wp_enqueue_script('jquery');
	}
	if(empty($gpo['disable_js']))
	{
		wp_enqueue_script('gigpress-js', plugins_url('scripts/gigpress.js', __FILE__), array('jquery'), filemtime(__DIR__ . '/scripts/gigpress.js'));
	}
}


function gigpress_head() {
	
	global $gpo;
	
	if(empty($gpo['disable_css']))
	{
		wp_enqueue_style('gigpress-css', plugins_url('css/gigpress.css', __FILE__));
		// If there's a custom stylesheet, load it.
		// First check the child theme.
		if(file_exists(get_stylesheet_directory()."/gigpress.css")) {
			wp_enqueue_style('gigpress-css-custom', get_stylesheet_directory_uri().'/gigpress.css', 'gigpress-css');
		// If not, check the parent theme.
		} elseif(file_exists(get_template_directory()."/gigpress.css")) {
			wp_enqueue_style('gigpress-css-custom', get_template_directory_uri().'/gigpress.css', 'gigpress-css');
		}
	}
	
	if(!empty($gpo['rss_head'])){
	// Adds auto-discovery of our RSS feed
	echo('<link href="'.esc_url(GIGPRESS_RSS).'" rel="alternate" type="application/rss+xml" title="'.esc_attr($gpo['rss_title']).'" />
');
	// Adds auto-discovery of the complete GigPress calendar.
	echo('<link href="'.esc_url(gigpress_ical_all_url()).'" rel="alternate" type="text/calendar" title="'.esc_attr(gigpress_ical_all_title()).'" />
');
	}
}


function gigpress_template($path) {

	// Look for our template in the following locations:
	// 1) Child theme directory
	// 2) Parent theme directory
	// 3) wp-content directory
	// 4) Default template directory
	
	if(file_exists(get_stylesheet_directory() . '/gigpress-templates/' . $path . '.php')) {
		$load = get_stylesheet_directory() . '/gigpress-templates/' . $path . '.php';
	} elseif(file_exists(get_template_directory() . '/gigpress-templates/' . $path . '.php')) {
		$load = get_template_directory() . '/gigpress-templates/' . $path . '.php';
	} elseif(file_exists(WP_CONTENT_DIR . '/gigpress-templates/' . $path . '.php')) {
		$load = WP_CONTENT_DIR . '/gigpress-templates/' . $path . '.php';
	} else {
		$load = WP_PLUGIN_DIR . '/gigpress/templates/'  . $path . '.php';
	}
	return $load;
}


function gigpress_get_O_offset($offset) {
	$minutes = is_numeric($offset) ? (int) round((float) $offset * 60) : 0;
	return sprintf('%s%02d%02d', $minutes < 0 ? '-' : '+', intdiv(abs($minutes), 60), abs($minutes) % 60);
}


function gigpress_target($link = '') {

	if(empty($link)) return;
	global $gpo;
	if(!empty($gpo['target_blank']) && strpos($link, $_SERVER['SERVER_NAME']) === FALSE) {
		return ' target="_blank"';
	}
	
}


function gigpress_prepare($show, $scope = 'public') {
	
	// This function takes an array for one show ($show)
	// and returns a new array containing the show data
	// prepared for various outputs based on context and GigPress settings
	
	global $wpdb, $gp_countries, $gpo;
	
	$showdata = array();
	if ($scope !== 'admin') $show = gigpress_sale_public_row($show);
	// The article can stay in draft after its show is published. Never link to an editor-only URL.
	if ($scope !== 'admin' && !empty($show->show_related) && !is_post_publicly_viewable((int) $show->show_related)) {
		$show = clone $show;
		$show->show_related = 0;
	}
	
	$showdata['address_plain'] = (!empty($show->venue_address)) ? wptexturize($show->venue_address) : '';
	$map_query_parts = array();
	foreach (array($show->venue_address, $show->venue_city, $show->venue_state, $show->venue_postal_code, $show->venue_country) as $map_part) {
		$map_part = trim(preg_replace('/\s+/', ' ', (string) $map_part));
		if ($map_part !== '') $map_query_parts[] = $map_part;
	}
	$showdata['address_url'] = (!empty($show->venue_address)) ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(implode(', ', $map_query_parts)) : '';
	$showdata['address'] = (!empty($show->venue_address)) ? '<a href="' . esc_url($showdata['address_url']) . '" class="gigpress-address"' . gigpress_target($showdata['address_url']) . '>' . gigpress_public_text_fragment($show->venue_address) . '</a>' : '';
	$showdata['city'] = (!empty($show->show_related) && !empty($gpo['relatedlink_city']) && $scope == 'public') ? '<a href="' . esc_url(gigpress_related_link($show->show_related, "url")) . '">' . gigpress_public_text_fragment($show->venue_city) . '</a>' : gigpress_public_text_fragment($show->venue_city);
	$showdata['city_plain'] = wptexturize($show->venue_city);	
	$showdata['state'] = (!empty($show->venue_state)) ? gigpress_public_text_fragment($show->venue_state) : '';
	$showdata['postal_code'] = (!empty($show->venue_postal_code)) ? $show->venue_postal_code : '';
	$showdata['country'] = (!empty($gpo['country_view'])) ? gigpress_public_text_fragment($gp_countries[$show->venue_country] ?? $show->venue_country) : gigpress_public_text_fragment($show->venue_country);
	$showdata['venue'] = (!empty($show->venue_url)) ? '<a href="' . esc_url($show->venue_url) . '"' . gigpress_target($show->venue_url) . '>' . gigpress_public_text_fragment($show->venue_name) . '</a>' : gigpress_public_text_fragment($show->venue_name);
	$showdata['venue_id'] = $show->venue_id;
	$showdata['venue_plain'] = wptexturize($show->venue_name);
	$showdata['venue_phone'] = gigpress_public_text_fragment($show->venue_phone);
	$showdata['venue_url'] = (!empty($show->venue_url)) ? esc_url($show->venue_url) : '';	

	// Shield these fields when we're calling this function from the venues admin screen
	if($scope != 'venue') {
		$dates = gigpress_event_dates($show);
		$showdata['admittance'] = (!empty($show->show_ages) && $show->show_ages != 'Not sure') ? gigpress_public_text_fragment($show->show_ages) : '';
		$showdata['artist'] = (!empty($show->artist_url) && !empty($gpo['artist_link']) && $scope != 'admin') ? '<a href="' . esc_url($show->artist_url) . '"' . gigpress_target($show->artist_url) . '>' . gigpress_public_text_fragment($show->artist_name) . '</a>' : gigpress_public_text_fragment($show->artist_name);
		$showdata['artist_plain'] = wptexturize($show->artist_name);
		$showdata['artist_id'] = $show->artist_id;
		$showdata['artist_url'] = (!empty($show->artist_url)) ? esc_url($show->artist_url) : '';
		$calendarArtist = gigpress_calendar_plain_text($show->artist_name);
		$calendarVenue = gigpress_calendar_plain_text($show->venue_name);
		$showdata['calendar_summary'] = $calendarArtist . ' ' . __("at", "gigpress") . ' ' . $calendarVenue;
		$showdata['calendar_summary_ical'] = str_replace(array(";",","), array('\;','\,'), $showdata['calendar_summary']);
		$showdata['calendar_details'] = '';
			if($show->tour_name) $showdata['calendar_details'] .= $gpo['tour_label'] . ': ' . gigpress_calendar_plain_text($show->tour_name) . '. ';
			if(!empty($show->show_price)) $showdata['calendar_details'] .= __("Price", "gigpress") . ': ' . gigpress_calendar_plain_text($show->show_price) . '. ';
			if(empty($show->show_sale_window) && !empty($show->show_tix_phone)) $showdata['calendar_details'] .= __("Box office", "gigpress") . ': ' . gigpress_calendar_plain_text($show->show_tix_phone) . '. ';
			if(!empty($show->show_venue_phone)) $showdata['calendar_details'] .= __("Venue phone", "gigpress") . ': ' . gigpress_calendar_plain_text($show->venue_phone) . '. ';
			if(!empty($show->show_notes)) $showdata['calendar_details'] .= __("Notes", "gigpress") . ': ' . gigpress_calendar_plain_text($show->show_notes) . ' ';
			if(!empty($show->show_ages) && $show->show_ages != 'Not sure') $showdata['calendar_details'] .= gigpress_calendar_plain_text($show->show_ages);
		$showdata['calendar_details_ical'] = str_replace(array(";",",","\n","\r"), array('\;','\,',' ',' '), $showdata['calendar_details']);
		$showdata['calendar_location'] = $calendarVenue . ", ";
			if(!empty($show->venue_address)) $showdata['calendar_location'] .= gigpress_calendar_plain_text($show->venue_address) . ", ";
			$showdata['calendar_location'] .= gigpress_calendar_plain_text($show->venue_city) . ", " . gigpress_calendar_plain_text($show->venue_country);
		$show->venue_city . ", " . $show->venue_country;
		$showdata['calendar_location_ical'] = str_replace(",", "\,", $showdata['calendar_location']);
		$showdata['calendar_start'] = $dates['google_start'];
		$showdata['calendar_end'] = $dates['google_end'];
		$date_text = gigpress_public_text_fragment(mysql2date($gpo['date_format'], $show->show_date));
		$showdata['date'] = ($show->show_related && !empty($gpo['relatedlink_date']) && $scope == 'public') ? '<a href="' . esc_url(gigpress_related_link($show->show_related, "url")) . '">' . $date_text . '</a>' : $date_text;
		$showdata['date_long'] = mysql2date($gpo['date_format_long'], $show->show_date);		
		$showdata['date_mysql'] = $show->show_date;		
		$showdata['end_date'] = ($show->show_date != $show->show_expire) ? gigpress_public_text_fragment(mysql2date($gpo['date_format'], $show->show_expire)) : '';
		$showdata['end_date_long'] = ($show->show_date != $show->show_expire) ? mysql2date($gpo['date_format_long'], $show->show_expire) : '';
		$showdata['end_date_mysql'] = $show->show_expire;		
		$showdata['external_url'] = (!empty($show->show_external_url)) ? esc_url($show->show_external_url) : '';
		$showdata['external_link'] = ($showdata['external_url'] !== '') ? '<a href="'.esc_url($showdata['external_url']).'"'.gigpress_target($showdata['external_url']).'>' . gigpress_public_text_fragment($gpo['external_link_label']) . '</a>' : '';
		$showdata['ical'] = '<a href="' . esc_url(GIGPRESS_ICAL . '&show_id=' . (int) $show->show_id) . '">' . esc_html__("Download iCal", "gigpress") . '</a>';
		$showdata['id'] = $show->show_id;
		$showdata['iso_date'] = $dates['iso_start'];
		$showdata['iso_end_date'] = $dates['iso_end'];
		$notes = wptexturize((string) ($show->show_notes ?? ''));
		// Block tags already create visual breaks; keep source line breaks inside plain text only.
		$notes = preg_replace('~(<(?:p|div|ul|ol|li|blockquote|pre|h[1-6]|br)\b[^>]*>)\h*\R+|(<\/(?:p|div|ul|ol|li|blockquote|pre|h[1-6])>)\h*\R+~i', '$1$2', $notes);
		$showdata['notes'] = wp_kses_post($notes);
		$showdata['price'] = gigpress_public_text_fragment($show->show_price);
		$showdata['related_id'] = (!empty($show->show_related)) ? $show->show_related : 0;
		$showdata['related_url'] = (!empty($show->show_related)) ? esc_url_raw(gigpress_related_link($show->show_related, 'url')) : '';
		$showdata['related_edit'] = (!empty($show->show_related)) ? gigpress_related_link($show->show_related, 'edit') : '';
		$showdata['related_link'] = (!empty($show->show_related)) ? gigpress_related_link($show->show_related, 'view') : '';
		// RSS requires a timestamp; midnight is a date anchor, not an invented show time.
		$showdata['rss_date'] = ($dates['local_start'] ?? new DateTimeImmutable($show->show_date . ' 00:00:00', gigpress_event_timezone($show)))->format('D, d M Y H:i:s O');
		$showdata['status'] = $show->show_status;
		$showdata['is_upcoming'] = $show->show_expire >= gigpress_public_day($show->show_timezone ?? '');
		switch($showdata['status']) {
			case 'active': $showdata['ticket_link'] = ($show->show_tix_url && $showdata['is_upcoming']) ? '<a href="' . esc_url($show->show_tix_url)  . '"' . gigpress_target($show->show_tix_url) . ' class="gigpress-tickets-link">' . gigpress_public_text_fragment(gigpress_sale_state($show) === 'presale' ? __('Presale tickets', 'gigpress') : $gpo['buy_tickets_label']) . '</a>' : '';
			break;
			case 'soldout' : $showdata['ticket_link'] = '<strong class="gigpress-soldout">' . __("Sold Out", "gigpress") . '</strong>';
			break;
			case 'cancelled' : $showdata['ticket_link'] = '<strong class="gigpress-cancelled">' . __("Cancelled", "gigpress") . '</strong>';
			break;
		}
		$stage = gigpress_sale_stage($show);
		$showdata['sale_state'] = $stage['state'];
		$showdata['sale_notice'] = $stage['notice'];
		$showdata['timed_tickets'] = $stage['state'] !== 'legacy' && $show->show_status === 'active';
		if ($showdata['timed_tickets'] && in_array($scope, array('public', 'related'), true)) {
			$showdata['ticket_link'] = gigpress_sale_action($show, $stage, $showdata['ticket_link']);
		} elseif ($stage['notice'] !== '' && $showdata['ticket_link'] === '') {
			$showdata['ticket_link'] = esc_html($stage['notice']);
		}
		$showdata['ticket_url'] = (!empty($show->show_tix_url)) ? esc_url($show->show_tix_url) : '';
		$showdata['ticket_phone'] = gigpress_public_text_fragment($show->show_tix_phone);
		$showdata['time'] = $dates['untimed'] ? '' : gigpress_public_text_fragment($dates['local_start']->format($gpo['time_format']));
		$showdata['timezone_label'] = esc_html(gigpress_public_timezone_label($show, $dates));
		$showdata['time_with_zone'] = $showdata['time'] . ($showdata['timezone_label'] === '' ? '' : ' ' . $showdata['timezone_label']);
		$showdata['tour'] = gigpress_public_text_fragment($show->tour_name);
		$showdata['tour_id'] = $show->tour_id;
		if($showdata['related_url']) { $showdata['permalink'] = $showdata['related_url']; }
			elseif($gpo['shows_page']) { $showdata['permalink'] = esc_url($gpo['shows_page']); }
			else { $showdata['permalink'] = get_bloginfo('url'); }
		
		// Google Calendar
		$showdata['gcal'] = '<a href="https://www.google.com/calendar/event?action=TEMPLATE'
			. '&amp;text=' . urlencode($showdata['calendar_summary'])
			. '&amp;dates=' . $showdata['calendar_start'] . '/' . $showdata['calendar_end']
			. '&amp;sprop=website:' . urlencode(GIGPRESS_URL)
			. '&amp;sprop=name:' . urlencode($calendarArtist)
			. '&amp;location=' . urlencode($showdata['calendar_location'])
			. '&amp;details=' . urlencode($showdata['calendar_details'])
			. '&amp;trp=true'
			. '"' . gigpress_target() . '>' . esc_html__("Add to Google Calendar", "gigpress") . '</a>';
		$showdata['plain'] = gigpress_prepare_plain_values($show);
	}
		
	return $showdata;
}

/** Bundled views use the same event action and keep the original theme fields available. */
function gigpress_public_calendar_actions(array $showdata): string {
	if (!$showdata['is_upcoming']) return '';
	$cancelled = $showdata['status'] === 'cancelled';
	$label = $cancelled ? __('Download cancellation (iCalendar)', 'gigpress') : __('Download iCalendar', 'gigpress');
	$ical = '<a href="' . esc_url(GIGPRESS_ICAL . '&show_id=' . (int) $showdata['id']) . '">' . esc_html($label) . '</a>';
	return $cancelled ? $ical : $showdata['gcal'] . ' | ' . $ical;
}

/** Return unformatted destination values without changing the source show row. */
function gigpress_prepare_plain_values($show) {
	global $gpo;
	return array(
		'artist' => (string) $show->artist_name,
		'venue' => (string) $show->venue_name,
		'city' => (string) $show->venue_city,
		'country' => (string) $show->venue_country,
		'address' => (string) $show->venue_address,
		'notes' => wp_strip_all_tags((string) $show->show_notes),
		'ticket_label' => gigpress_sale_state($show) === 'presale' ? __('Presale tickets', 'gigpress') : (string) ($gpo['buy_tickets_label'] ?? ''),
		'ticket_url' => esc_url_raw((string) $show->show_tix_url),
		'calendar_title' => (string) $show->artist_name . ' ' . __('at', 'gigpress') . ' ' . (string) $show->venue_name,
		'calendar_description' => wp_strip_all_tags((string) $show->show_notes),
		'calendar_location' => (string) $show->venue_name . ', ' . (string) $show->venue_address . ', ' . (string) $show->venue_city . ', ' . (string) $show->venue_country,
		'tour' => (string) $show->tour_name,
		'price' => (string) $show->show_price,
		'admittance' => ((string) $show->show_ages !== 'Not sure') ? (string) $show->show_ages : '',
		'ticket_phone' => (string) $show->show_tix_phone,
		'venue_phone' => (string) $show->venue_phone,
		'state' => (string) $show->venue_state,
		'postal_code' => (string) $show->venue_postal_code,
	);
}

/** Text fragments remain HTML-compatible while escaping untrusted text. */
function gigpress_public_text_fragment($value) {
	return wptexturize(esc_html((string) $value));
}

/** Convert saved HTML and entities into readable plain text for calendar URLs. */
function gigpress_calendar_plain_text($value) {
	$value = (string) $value;
	$value = preg_replace('~<\s*br\s*/?\s*>|<\s*/\s*(?:p|div|li|ul|ol|blockquote|pre|h[1-6])\s*>~i', "\n", $value);
	$value = preg_replace('~<\s*(?:p|div|li|ul|ol|blockquote|pre|h[1-6])\b[^>]*>~i', "\n", $value);
	$value = wp_strip_all_tags($value);
	$charset = get_bloginfo('charset');
	$value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, $charset ? $charset : 'UTF-8');
	$value = preg_replace('/[ \t]+/', ' ', $value);
	// URL escaping removes encoded CR/LF; replace them with spaces before link generation.
	$value = preg_replace('/[ \t]*\R+[ \t]*/', ' ', $value);
	return trim($value);
}


function gigpress_related_link($postid, $format) {

	if($postid == 0) return;
	
	global $gpo;
	
	switch($format) {
		case 'url':
			$link = get_permalink($postid);
			$output = $link;
			break;
		case 'edit':
			$link = admin_url('post.php?action=edit&amp;post=' . $postid);
			$output = '<a href="' . esc_url($link) . '">' . gigpress_public_text_fragment($gpo['related']) . '</a>';
			break;
		case 'view':
			$link = get_permalink($postid);
			$output = '<a href="' . esc_url($link) . '">' . gigpress_public_text_fragment($gpo['related']) . '</a>';
			break;
	}
		
	return $output;
}


function gigpress_exclude_shows($query) {
	// Excludes the Related Post category from normal listings
	global $wp_query, $gpo;
	
	$categories = array($gpo['related_category']);
	
	if( is_object($wp_query) && !is_category() && !is_single() && !is_tag() && !is_admin() && !is_search() ) { 
		$wp_query->set('category__not_in', $categories); 
	}
}


function gigpress_check_excerpt($excerpt) {
	// This let's us skip adding Related Show info to the_content()
	// when displayed as an excerpt
	global $is_excerpt; $is_excerpt = TRUE;
	return $excerpt;
}


function gigpress_remove_related($postID) {
	// An editor may delete their own article without permission to change a public show.
	global $wpdb;
	if ($postID > 0 && GIGPRESS_SHOWS === $wpdb->prefix . 'gigpress_shows' && gigpress_can_manage_shows()) {
		$eligible = gigpress_publication_sql('s', 'draft');
		if (gigpress_can_publish_shows()) $eligible .= ' OR ' . gigpress_publication_sql('s', 'published');
		$wpdb->query($wpdb->prepare('UPDATE ' . GIGPRESS_SHOWS . ' AS s SET show_related = 0'
			. " WHERE show_related = %d AND ($eligible)"
			. " AND NOT EXISTS (SELECT 1 FROM {$wpdb->posts} WHERE ID = %d)", $postID, $postID));
	}
	return $postID;
}


function add_gigpress_feeds() {
	
	// Tell WP about the shows feed
	add_feed('gigpress','gigpress_feed');
	
	// Add the iCal export as a feed as well, even though it's not technically a feed
	add_feed('gigpress-ical','gigpress_ical');
	add_feed('gigpress-ical-all','gigpress_ical_all');
	add_feed('gigpress-ical-filtered','gigpress_ical_filtered');
	add_feed('gigpress-ical-stable','gigpress_ical_stable');

}

/** Return the canonical query-form URL for the public all-dates calendar. */
function gigpress_ical_all_url() {
	return add_query_arg('feed', 'gigpress-ical-all', home_url('/'));
}

/** Use the normalized ID order so each selection has one subscription URL. */
function gigpress_ical_filtered_url(array $filters): string {
	return add_query_arg(array('feed' => 'gigpress-ical-filtered') + gigpress_ical_filter_values($filters), home_url('/'));
}

/** Opt-in stable-ID feed; never redirect existing subscribers automatically. */
function gigpress_ical_stable_url() {
	return add_query_arg('feed', 'gigpress-ical-stable', home_url('/'));
}

/** Return the stored all-dates title or a site-title-based default. */
function gigpress_ical_all_title(string $selection = '') {
	$settings = get_option('gigpress_settings');
	$title = is_array($settings) && isset($settings['ical_all_title']) && is_scalar($settings['ical_all_title'])
		? (string) $settings['ical_all_title'] : '';
	$suffix = $selection === '' ? '' : ' — ' . $selection;
	if (trim($title) !== '') return $title . $suffix;
	return get_bloginfo('name') . $suffix . ' — ' . __('All dates', 'gigpress');
}


function gigpress_ical_all_shortcode($attributes = array()) {
	$attributes = is_array($attributes) ? $attributes : array();
	$input = $attributes;
	unset($input['text']);
	$text = __('Past and upcoming shows', 'gigpress');
	$url = gigpress_ical_all_url();
	if ($input) {
		// Check the entire selection before shortcode_atts can discard invalid attributes.
		$filters = gigpress_ical_filters($input);
		if ($filters === null) return '';
		try {
			$label = gigpress_ical_filter_label($filters);
		} catch (Throwable $error) {
			error_log('GigPress calendar link unavailable: ' . $error->getMessage());
			return '';
		}
		if ($label === null) return '';
		/* translators: %s: Selected artist, tour or venue. */
		$text = sprintf(__('Past and upcoming shows — %s', 'gigpress'), $label);
		$url = gigpress_ical_filtered_url($filters);
	}
	$attributes = shortcode_atts(array('text' => $text), $attributes, 'gigpress_ical_all');
	return '<a class="gigpress-ical-all" type="text/calendar" href="' . esc_url($url) . '">' . esc_html($attributes['text']) . '</a>';
}


function gigpress_admin_pagination($total_records, $records_per_page, $args) {
	
	$total_pages = ceil($total_records / $records_per_page);
	$current_page = (isset($_GET['gp-page'])) ? $_GET['gp-page'] : 1;
	$r = array();
	
	if($total_pages > 1) {
		$r['output'] = '<div class="tablenav-pages">';
		$page_links = paginate_links( array(
			'total' => $total_pages,
			'current' => $current_page,
			'base' => 'admin.php?%_%',
			'prev_text' => '&laquo;',
			'next_text' => '&raquo;',					
			'format' => 'gp-page=%#%',
			'add_args' => $args
		) );
		// Lifted from edit.php!
		$r['output'] .= sprintf( '<span class="displaying-num">' . __( 'Displaying %s&#8211;%s of %s' ) . '</span> &nbsp; %s',
		number_format_i18n( ( $current_page - 1 ) * $records_per_page + 1 ),
		number_format_i18n( min( $current_page * $records_per_page, $total_records ) ),
		number_format_i18n( $total_records ),
		$page_links);
		$r['output'] .= '</div>';
		$r['offset'] = ($current_page - 1) * $records_per_page;
		$r['records_per_page'] = $records_per_page;		
		return $r;
	}
}


function gigpress_db_in($value, $strip_tags = TRUE) {
	$value = is_scalar($value) ? (string) $value : '';
	$value = stripslashes(trim($value));
	if($strip_tags == TRUE) {
		$value = sanitize_text_field($value, TRUE);
	} else {
		$value = wp_kses_post($value);
	}
	return $value;
}


function gigpress_db_out($value) {
	$value = is_scalar($value) ? (string) $value : '';
	return htmlspecialchars(stripslashes(trim($value)), ENT_QUOTES);
}


function gigpress_intl() {
	load_plugin_textdomain('gigpress', NULL, '/gigpress/langs/');
}


function register_gigpress_settings() {
	register_setting('gigpress', 'gigpress_settings', array('sanitize_callback' => 'gigpress_sanitize_settings'));
}

/* Only the Settings API form owns editable controls. Other callers, including
 * migrations and sticky show defaults, supply trusted programmatic updates. */
function gigpress_sanitize_settings($submitted) {
	$stored = get_option('gigpress_settings', array());
	$stored = is_array($stored) ? $stored : array();
	if (!is_array($submitted)) {
		add_settings_error('gigpress_settings', 'gigpress-settings-shape', __('Settings could not be saved. Please use the settings form and try again.', 'gigpress'));
		return $stored;
	}
	$is_form = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
		&& ($_POST['option_page'] ?? null) === 'gigpress' && ($_POST['action'] ?? null) === 'update';
	if (!$is_form) return array_replace($stored, $submitted);

	$flags = array('alternate_clock', 'display_country', 'artist_link', 'target_blank', 'autocreate_post', 'category_exclude',
		'relatedlink_date', 'relatedlink_city', 'relatedlink_notes', 'rss_head', 'display_subscriptions', 'load_jquery', 'disable_css', 'disable_js', 'uninstall_remove_data');
	$text = array('date_format', 'date_format_long', 'time_format', 'noupcoming', 'nopast', 'artist_label', 'tour_label',
		'external_link_label', 'buy_tickets_label', 'age_restrictions', 'related_heading', 'related', 'rss_title', 'ical_all_title');
	$choices = array('country_view' => array('', 'long'), 'related_position' => array('before', 'after', 'nowhere'),
		'output_schema_json' => array('y', 'n'), 'user_level' => array('activate_plugins', 'edit_published_posts', 'publish_posts', 'edit_posts'));
	$editable = array_merge($flags, $text, array_keys($choices), array('shows_page', 'rss_limit', 'related_category', 'ical_all_past_limit'));
	foreach ($editable as $key) {
		if (!array_key_exists($key, $submitted)) continue;
		$value = $submitted[$key];
		$valid = is_scalar($value) && !is_float($value);
		/* Preserve exact existing types as well as uncommon current choices on an
		 * unchanged submission. An arbitrary new unsupported choice is rejected. */
		if ($valid && array_key_exists($key, $stored) && is_scalar($stored[$key]) && (string) $value === (string) $stored[$key]) continue;
		if ($valid && in_array($key, $flags, true) && array_key_exists($key, $stored) && is_scalar($stored[$key])
			&& empty($stored[$key]) && (string) $value === '0') continue;
		if ($valid) {
			$value = (string) $value;
			if (in_array($key, $flags, true)) {
				$valid = in_array($value, array('0', '1'), true);
				$value = (int) $value;
			} elseif (isset($choices[$key])) {
				$valid = in_array($value, $choices[$key], true);
			} elseif ($key === 'rss_limit' || $key === 'related_category' || $key === 'ical_all_past_limit') {
				if (($key === 'rss_limit' || $key === 'ical_all_past_limit') && $value === '') {
					$stored[$key] = '';
					continue;
				}
				$valid = preg_match('/^[0-9]+$/D', $value) === 1;
				if ($valid && $key === 'ical_all_past_limit') {
					/* Compare decimal strings to avoid float rounding above PHP_INT_MAX. */
					$normalized = ltrim($value, '0');
					if ($normalized === '') $normalized = '0';
					$maximum = (string) PHP_INT_MAX;
					$valid = strlen($normalized) < strlen($maximum)
						|| (strlen($normalized) === strlen($maximum) && strcmp($normalized, $maximum) <= 0);
				} elseif ($valid) {
					$valid = (float) $value <= PHP_INT_MAX;
				}
				if ($valid && $key === 'related_category') $valid = (bool) term_exists((int) $value, 'category');
				$value = (int) $value;
			} elseif ($key === 'shows_page') {
				$parts = wp_parse_url($value);
				$valid = $value === '' || (is_array($parts) && !empty($parts['host']) && isset($parts['scheme'])
					&& in_array(strtolower($parts['scheme']), array('http', 'https'), true) && esc_url_raw($value) === $value);
			} else {
				$valid = strpos($value, "\0") === false;
			}
		}
		if ($valid) {
			$stored[$key] = $value;
		} else {
			/* No option writes here: WordPress may sanitize more than once. */
			$label = $key === 'ical_all_past_limit' ? __('Past shows to include', 'gigpress') : str_replace('_', ' ', $key);
			add_settings_error('gigpress_settings', 'gigpress-settings-' . $key,
				sprintf(__('The value for %s could not be saved. Its previous value has been kept.', 'gigpress'), $label));
		}
	}
	return $stored;
}


function gigpress_favorites($actions) {
	global $gpo;
	$level = "level_" . $gpo['user_level']; 
	$actions['admin.php?page=gigpress/gigpress.php'] = array('Add a show', $level);
    return $actions;
}


function custom_menu_order($menu_order) {
	if(!is_array($menu_order) || !empty($GLOBALS['gigpress_menu_order_conflict'])) {
		return $menu_order;
	}

	$required_slugs = array('edit-comments.php', 'separator-gp', 'gigpress/gigpress.php');
	foreach($required_slugs as $required_slug) {
		if(count(array_keys($menu_order, $required_slug, true)) !== 1) {
			return $menu_order;
		}
	}

	$new_menu_order = array();
	foreach($menu_order as $menu_item) {
		if($menu_item !== 'separator-gp' && $menu_item !== 'gigpress/gigpress.php') {
			$new_menu_order[] = $menu_item;
		}
	}

	$comments_position = array_search('edit-comments.php', $new_menu_order, true);
	if($comments_position === false) {
		return $menu_order;
	}

	array_splice($new_menu_order, $comments_position + 1, 0, array('separator-gp', 'gigpress/gigpress.php'));
	return $new_menu_order;
}


function add_upload_ext($mimes='') {
	$mimes['csv']='text/csv';
	return $mimes;
}

function gigpress_reorder_artist_rows() {
	return gigpress_with_data_lock('gigpress_reorder_artist_operation', 'gigpress_artist_order_busy');
}

function gigpress_artist_order_busy() {
	return new WP_Error('artist_order_busy', __('Another GigPress change is in progress. Try again.', 'gigpress'));
}

function gigpress_reorder_artist_operation() {
	global $wpdb;
	$settings = get_option('gigpress_settings', array());
	if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !gigpress_can_publish_shows()) return new WP_Error('artist_order_forbidden', __('You cannot change artist order.', 'gigpress'));
	$nonce = $_POST['_ajax_nonce'] ?? '';
	if (!is_string($nonce) || !wp_verify_nonce($nonce, 'gigpress-reorder-artists')) return new WP_Error('artist_order_nonce', __('The security check failed. Reload and retry.', 'gigpress'));
	$ready = function_exists('gigpress_db_bootstrap') ? gigpress_db_bootstrap() : array();
	if (($ready['status'] ?? '') !== 'ready' || ($settings['db_version'] ?? null) !== GIGPRESS_DB_VERSION) return new WP_Error('artist_order_readiness', __('GigPress data upgrade is paused. Resolve it before changing artist order.', 'gigpress'));
	$received = $_POST['artist'] ?? null;
	if (!is_array($received) || !$received || count($received) > 10000) return new WP_Error('artist_order_ids', __('Select valid artists to reorder.', 'gigpress'));
	$ids = array();
	foreach ($received as $id) {
		if ((!is_int($id) && !is_string($id)) || !preg_match('/\A[1-9][0-9]{0,17}\z/', (string) $id)) return new WP_Error('artist_order_ids', __('Select valid artists to reorder.', 'gigpress'));
		$ids[(int) $id] = (int) $id;
	}
	$ids = array_values($ids);
	$placeholders = implode(',', array_fill(0, count($ids), '%d'));
	$found = $wpdb->get_col($wpdb->prepare('SELECT artist_id FROM ' . GIGPRESS_ARTISTS . ' WHERE artist_id IN (' . $placeholders . ')', $ids));
	if (count($found) !== count($ids)) return new WP_Error('artist_order_missing', __('An artist no longer exists. Reload and retry.', 'gigpress'));
	$sql = 'UPDATE ' . GIGPRESS_ARTISTS . ' SET artist_order = CASE artist_id ';
	foreach ($ids as $order => $id) $sql .= $wpdb->prepare('WHEN %d THEN %d ', $id, $order);
	$sql .= $wpdb->prepare('ELSE artist_order END WHERE artist_id IN (' . $placeholders . ')', $ids);
	if ($wpdb->query($sql) === false) return new WP_Error('artist_order_write', __('Artist order could not be updated. Reload and retry.', 'gigpress'));
	$rows = $wpdb->get_results($wpdb->prepare('SELECT artist_id, artist_order FROM ' . GIGPRESS_ARTISTS . ' WHERE artist_id IN (' . $placeholders . ')', $ids), OBJECT_K);
	foreach ($ids as $order => $id) {
		if (!isset($rows[$id]) || (int) $rows[$id]->artist_order !== $order) return new WP_Error('artist_order_write', __('Artist order could not be verified. Reload and retry.', 'gigpress'));
	}
	return array('message' => __('Artist order updated.', 'gigpress'));
}

function gigpress_reorder_artists() {
	$result = gigpress_reorder_artist_rows();
	if (is_wp_error($result)) wp_send_json_error(array('message' => $result->get_error_message()), 400);
	wp_send_json_success($result);
}

/** Keyboard/no-script moves derive the full order on the server, then use the same guarded writer. */
function gigpress_move_artist_rows() {
	return gigpress_with_data_lock('gigpress_move_artist_operation', 'gigpress_artist_order_busy');
}

function gigpress_move_artist_operation() {
	if (!gigpress_can_publish_shows()) return new WP_Error('artist_order_forbidden', gigpress_publication_denied());
	$id = $_POST['artist_id'] ?? null; $direction = $_POST['direction'] ?? null;
	if (!is_string($id) || !preg_match('/\A[1-9][0-9]{0,17}\z/D', $id) || !in_array($direction, array('up', 'down'), true)) return new WP_Error('artist_move_invalid', __('Choose an artist and an available direction.', 'gigpress'));
	$ids = array_map(function ($artist) { return (int) $artist->artist_id; }, (array) fetch_gigpress_artists(public_only: false));
	$index = array_search((int) $id, $ids, true); $next = $index === false ? -1 : $index + ($direction === 'up' ? -1 : 1);
	if ($index === false || !isset($ids[$next])) return new WP_Error('artist_move_boundary', __('This artist cannot move further in that direction.', 'gigpress'));
	list($ids[$index], $ids[$next]) = array($ids[$next], $ids[$index]);
	$previousPost = $_POST;
	try { $_POST['artist'] = array_map('strval', $ids); return gigpress_reorder_artist_operation(); }
	finally { $_POST = $previousPost; }
}

function gigpress_move_artist() {
	$result = gigpress_move_artist_rows();
	$args = array('page' => 'gigpress-artists', 'order_result' => is_wp_error($result) ? 'error' : 'updated');
	if (!is_wp_error($result)) { $args['artist_focus'] = (int) $_POST['artist_id']; $args['order_direction'] = $_POST['direction']; }
	wp_safe_redirect(add_query_arg($args, admin_url('admin.php')));
	exit;
}


function gigpress_export() {
	if (!gigpress_csv_export_authorized()) {
		echo '<p>' . esc_html(__('You are not authorized to export shows, or the request expired. Reload the page and try again.', 'gigpress')) . '</p>';
		return false;
	}
	$state = gigpress_csv_export_state($_POST);
	$selection = gigpress_csv_export_selection($state, true, ($_POST['csv_format'] ?? '') === 'zones');
	if (!empty($selection['error']) || empty($selection['count']) || !gigpress_csv_download_allowed($selection)) {
		$args = array('page' => 'gigpress-import-export', 'artist_id' => $state['artist_id'], 'tour_id' => $state['tour_id'], 'scope' => $state['scope'],
			'export_notice' => !empty($selection['error']) ? 'error' : (empty($selection['count']) ? 'no_matches' : 'timezone'));
		wp_safe_redirect(add_query_arg($args, admin_url('admin.php')));
		return false;
	}
	gigpress_csv_emit_download($selection);
}


function gigpress_export_nopriv() {
	echo('<p>' . __('You are not authorized to do that. Try logging-in first.', 'gigpress') . '</p>');
}

/*
function gigpress_save_settings()
{
	print_r($gpo); exit();
	global $wpdb, $default_settings;
	if($existing = $wpdb->get_var("SELECT gigpress_settings FROM ".$wpdb->prefix."options LIMIT 1"))
	{
		$new = array_merge(unserialize($existing), $_POST['gigpress_settings'])
	}
}
*/

/** Legacy themes use these helpers without arguments. Only the workspace can request private names. */
function fetch_gigpress_artists(bool $public_only = true) {
	global $wpdb;
	$source = ($public_only || !gigpress_can_manage_shows()) ? gigpress_public_artists_sql() : ' FROM ' . GIGPRESS_ARTISTS;
	return $wpdb->get_results('SELECT *' . $source . ' ORDER BY artist_order ASC,artist_alpha ASC');
}

function fetch_gigpress_tours(bool $public_only = true) {
	global $wpdb;
	$filter = ($public_only || !gigpress_can_manage_shows()) ? ' AND ' . gigpress_public_entity_sql('tour') : '';
	return $wpdb->get_results('SELECT * FROM ' . GIGPRESS_TOURS . " AS directory WHERE tour_status = 'active'" . $filter . ' ORDER BY tour_name ASC');
}

function fetch_gigpress_venues(bool $public_only = true) {
	global $wpdb;
	$filter = ($public_only || !gigpress_can_manage_shows()) ? ' WHERE ' . gigpress_public_entity_sql('venue') : '';
	return $wpdb->get_results('SELECT * FROM ' . GIGPRESS_VENUES . ' AS directory' . $filter . ' ORDER BY venue_name ASC, venue_city ASC');
}

register_activation_hook(__FILE__,'gigpress_install');
register_uninstall_hook(__FILE__, 'gigpress_uninstall');

add_action('init', 'gigpress_register_shows_block');
add_action('rest_api_init', 'gigpress_register_shows_routes');
add_action('init','add_gigpress_feeds');
add_action('init', 'gigpress_calendar_initialize', 20);
foreach (array('admin_email', 'timezone_string', 'gmt_offset', 'home', 'siteurl') as $calendar_option) {
	add_filter('pre_update_option_' . $calendar_option, 'gigpress_calendar_preserve_before_option_change', 10, 2);
}
add_action('init','gigpress_intl');
add_action('admin_init', 'register_gigpress_settings'); 
add_action('admin_menu', 'gigpress_admin_menu');
add_action('deleted_post', 'gigpress_remove_related');
add_action('admin_enqueue_scripts', 'gigpress_enqueue_admin_assets');
if(!empty($gpo['category_exclude'])) {
	add_action('pre_get_posts','gigpress_exclude_shows');
}
add_action('template_redirect', 'gigpress_js');
add_action('wp_head', 'gigpress_head');
add_action('admin_post_gigpress_export', 'gigpress_export');
add_action('admin_post_gigpress_csv_report', 'gigpress_csv_report_download');
add_action('admin_post_gigpress_csv_template', 'gigpress_csv_template_download');
add_action('gigpress_csv_expire_preview', 'gigpress_csv_expire_preview');
add_action('gigpress_permanent_expire', 'gigpress_permanent_expire');
add_action('gigpress_bulk_expire', 'gigpress_bulk_expire');
add_action('admin_post_nopriv_gigpress_export', 'gigpress_export_nopriv');
add_action('admin_post_gigpress_move_artist', 'gigpress_move_artist');
add_action('wp_ajax_gigpress_reorder_artists', 'gigpress_reorder_artists');
add_action('wp_ajax_gigpress_export_preview', 'gigpress_export_preview');
add_action('wp_ajax_gigpress_calendar_preview', 'gigpress_calendar_preview');
add_action('wp_ajax_gigpress_preview_time', 'gigpress_preview_time');
add_action('wp_ajax_gigpress_listing_preview', 'gigpress_listing_preview');

add_filter('custom_menu_order', '__return_true');
add_filter('menu_order', 'custom_menu_order');
add_filter('upload_mimes','add_upload_ext');
add_filter('favorite_actions', 'gigpress_favorites');
if($gpo['related_position'] != "nowhere") {
	add_filter('get_the_excerpt', 'gigpress_check_excerpt', 1);
	add_filter('the_content', 'gigpress_show_related_auto');
}

add_action('widgets_init', 'gigpress_load_widgets');

add_shortcode('gigpress_shows','gigpress_shows');
add_shortcode('gigpress_menu','gigpress_menu');
add_shortcode('gigpress_upcoming','gigpress_upcoming');
add_shortcode('gigpress_archive','gigpress_archive');
add_shortcode('gigpress_related_shows','gigpress_show_related');
add_shortcode('gigpress_ical_all','gigpress_ical_all_shortcode');

// We're forced to bed, but we're free to dream.

}
?>
