<?php
require_once dirname(__DIR__) . '/lib/feed-response.php';

/** Remove characters forbidden by XML 1.0 while preserving legal whitespace. */
function gigpress_feed_xml_chars($value) {
	$value = wp_check_invalid_utf8((string) $value, true);
	$clean = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value);
	return is_string($clean) ? $clean : '';
}

/** Encode a value for XML text or an XML quoted attribute. */
function gigpress_feed_xml($value) {
	$charset = get_bloginfo('charset');
	$encoded = htmlspecialchars(gigpress_feed_xml_chars($value), ENT_QUOTES | ENT_XML1, $charset ? $charset : 'UTF-8');
	return str_replace("\r", '&#13;', $encoded);
}

/** Keep rich notes as a safe HTML fragment while protecting the enclosing CDATA. */
function gigpress_feed_cdata($value) {
	$value = str_replace(']]>', ']]]]><![CDATA[>', gigpress_feed_xml_chars($value));
	$value = str_replace("\r", ']]>&#13;<![CDATA[', $value);
	return '<![CDATA[' . $value . ']]>';
}

/** Return an escaped HTML fragment suitable for the rich RSS item description. */
function gigpress_feed_description($showdata, $show) {
	$plain = isset($showdata['plain']) && is_array($showdata['plain']) ? $showdata['plain'] : array();
	$html = '<ul>';
	if (!empty($showdata['sale_notice'])) $html .= '<li>' . esc_html($showdata['sale_notice']) . '</li>';
	if (in_array($showdata['status'], array('cancelled', 'soldout'), true)) $html .= '<li>' . $showdata['ticket_link'] . '</li>';
	$html .= '<li><strong>' . esc_html((string) $GLOBALS['gpo']['artist_label']) . ':</strong> ' . esc_html($plain['artist'] ?? '') . '</li>';
	if (!empty($plain['tour'])) $html .= '<li><strong>' . esc_html((string) $GLOBALS['gpo']['tour_label']) . ':</strong> ' . esc_html($plain['tour']) . '</li>';
	$html .= '<li><strong>' . esc_html__('Date', 'gigpress') . ':</strong> ' . esc_html(mysql2date($GLOBALS['gpo']['date_format_long'], $show->show_date));
	if ($show->show_expire !== $show->show_date) $html .= ' - ' . esc_html(mysql2date($GLOBALS['gpo']['date_format_long'], $show->show_expire));
	$html .= '</li>';
	if (!empty($showdata['time_with_zone'])) $html .= '<li><strong>' . esc_html__('Time', 'gigpress') . ':</strong> ' . esc_html($showdata['time_with_zone']) . '</li>';
	$city = (string) ($plain['city'] ?? '');
	if (!empty($plain['state'])) $city .= ', ' . $plain['state'];
	$html .= '<li><strong>' . esc_html__('City', 'gigpress') . ':</strong> ' . esc_html($city) . '</li>';
	$html .= '<li><strong>' . esc_html__('Venue', 'gigpress') . ':</strong> ' . esc_html($plain['venue'] ?? '') . '</li>';
	if (!empty($plain['address'])) $html .= '<li><strong>' . esc_html__('Address', 'gigpress') . ':</strong> ' . esc_html($plain['address']) . '</li>';
	if (!empty($plain['venue_phone'])) $html .= '<li><strong>' . esc_html__('Venue phone', 'gigpress') . ':</strong> ' . esc_html($plain['venue_phone']) . '</li>';
	$html .= '<li><strong>' . esc_html__('Country', 'gigpress') . ':</strong> ' . esc_html($plain['country'] ?? '') . '</li>';
	if (!empty($plain['price'])) $html .= '<li><strong>' . esc_html__('Admission', 'gigpress') . ':</strong> ' . esc_html($plain['price']) . '</li>';
	if (!empty($plain['admittance'])) $html .= '<li><strong>' . esc_html__('Age restrictions', 'gigpress') . ':</strong> ' . esc_html($plain['admittance']) . '</li>';
	if (!empty($plain['ticket_phone'])) $html .= '<li><strong>' . esc_html__('Box office', 'gigpress') . ':</strong> ' . esc_html($plain['ticket_phone']) . '</li>';
	if ($showdata['status'] === 'active' && $showdata['is_upcoming'] && !empty($plain['ticket_url'])) {
		$html .= '<li><a href="' . esc_url($plain['ticket_url']) . '">' . esc_html($plain['ticket_label'] ?? '') . '</a></li>';
	}
	if (!empty($showdata['external_url'])) {
		$html .= '<li><a href="' . esc_url($showdata['external_url']) . '">' . esc_html($GLOBALS['gpo']['external_link_label']) . '</a></li>';
	}
	if (!empty($show->show_notes)) {
		$html .= '<li><strong>' . esc_html__('Notes', 'gigpress') . ':</strong> ' . wp_kses_post((string) $show->show_notes) . '</li>';
	}
	if (!empty($showdata['related_url'])) {
		$html .= '<li><a href="' . esc_url($showdata['related_url']) . '">' . esc_html($GLOBALS['gpo']['related']) . '</a></li>';
	}
	$actions = gigpress_public_calendar_actions($showdata);
	if ($actions !== '') $html .= '<li>' . $actions . '</li>';
	return $html . '</ul>';
}

function gigpress_feed() {
	gigpress_feed_response('gigpress_feed_body', 'text/xml; charset=' . get_bloginfo('charset'));
}

function gigpress_feed_body() {
	global $gpo;
	$charset = get_bloginfo('charset');
	echo '<?xml version="1.0" encoding="' . gigpress_feed_xml($charset) . '"?>' . "\n";

	$filters = array_intersect_key($_GET, array_flip(array('artist', 'tour', 'venue')));
	$shows = gigpress_ical_upcoming_rows($filters, gigpress_ical_upcoming_limit());

	$channelTitle = (string) ($gpo['rss_title'] ?? '');
	$channelDescription = $channelTitle;
	if ($shows) {
		$firstData = gigpress_prepare($shows[0], 'feed');
		$firstPlain = $firstData['plain'] ?? array();
		if (isset($_GET['artist'])) $channelTitle .= ': ' . ($firstPlain['artist'] ?? '');
		if (isset($_GET['tour'])) $channelTitle .= ': ' . ($firstPlain['tour'] ?? '');
		if (isset($_GET['venue'])) $channelTitle .= ': ' . ($firstPlain['venue'] ?? '');
		$channelDescription = $channelTitle;
	}

	$self = GIGPRESS_RSS;
	foreach (array('artist', 'tour', 'venue') as $key) {
		if (isset($_GET[$key])) $self .= '&' . rawurlencode($key) . '=' . rawurlencode((string) absint($_GET[$key]));
	}
	echo "<rss version=\"2.0\" xmlns:atom=\"http://www.w3.org/2005/Atom\">\n<channel>\n";
	echo '<title>' . gigpress_feed_xml($channelTitle) . "</title>\n";
	echo '<description>' . gigpress_feed_xml($channelDescription) . "</description>\n";
	echo '<atom:link href="' . gigpress_feed_xml($self) . '" rel="self" type="application/rss+xml" />' . "\n";
	echo '<link>' . gigpress_feed_xml(GIGPRESS_URL) . "</link>\n";
	foreach ($shows as $show) {
		$showdata = gigpress_prepare($show, 'feed');
		$plain = isset($showdata['plain']) && is_array($showdata['plain']) ? $showdata['plain'] : array();
		$date = mysql2date($gpo['date_format'], $show->show_date);
		$itemTitle = (string) ($plain['artist'] ?? '') . ' ' . __('in', 'gigpress') . ' ' . (string) ($plain['city'] ?? '') . ' ' . __('on', 'gigpress') . ' ' . $date;
		$description = gigpress_feed_description($showdata, $show);
		echo "<item>\n";
		echo '<title>' . gigpress_feed_xml($itemTitle) . "</title>\n";
		echo '<description>' . gigpress_feed_cdata($description) . "</description>\n";
		$itemUrl = !empty($showdata['related_url']) ? $showdata['related_url'] : (!empty($gpo['shows_page']) ? $gpo['shows_page'] : get_bloginfo('url'));
		echo '<link>' . gigpress_feed_xml(esc_url_raw($itemUrl)) . "</link>\n";
		echo '<guid isPermaLink="false">' . gigpress_feed_xml('#show-' . (int) $show->show_id) . "</guid>\n";
		echo '<pubDate>' . gigpress_feed_xml($showdata['rss_date'] ?? '') . "</pubDate>\n";
		echo "</item>\n";
	}
	echo "</channel>\n</rss>\n";
}
