<?php
/** Live WordPress list tests. Compare membership, ordering and total independently. */
function gigpress_management_filters() {
    global $wpdb;
    $fixture = gigpress_administration_list_seed(26);
    $ids = $fixture['ids'];
    $base = array_replace($fixture['state'], array('limit' => 50, 'sort' => 'asc'));
    $first = $base['artist_id'];
    $second = gigpress_administration_list_seed(0)['state'];
    $third = gigpress_administration_list_seed(0)['state'];
    $wpdb->update(GIGPRESS_ARTISTS, array('artist_name' => 'Band 50%_A & B'), array('artist_id' => $first));
    $wpdb->update(GIGPRESS_ARTISTS, array('artist_name' => 'Band 50XXA'), array('artist_id' => $second['artist_id']));
    $wpdb->update(GIGPRESS_VENUES, array('venue_name' => 'The Dock', 'venue_city' => 'Linz'), array('venue_id' => $base['venue_id']));
    $wpdb->update(GIGPRESS_TOURS, array('tour_name' => 'Summer tour'), array('tour_id' => $base['tour_id']));
    $change = static function ($i, $values) use ($wpdb, $ids) {
        $wpdb->update(GIGPRESS_SHOWS, $values, array('show_id' => $ids[$i]));
    };
    $change(0, array('show_artist_id' => $second['artist_id'], 'show_status' => 'soldout'));
    $change(1, array('show_artist_id' => $third['artist_id'], 'show_status' => 'cancelled'));
    $change(2, array('show_date' => '2032-05-01', 'show_expire' => '2032-05-09', 'show_multi' => 1));
    $change(3, array('show_status' => 'deleted'));
    $change(4, array('show_notes' => 'Private soundcheck'));
    $query = static function ($args) use ($base) {
        $state = gigpress_list_state(array_replace($base, $args));
        $result = gigpress_list_query($state);
        $rows = array_map('intval', array_column($result['rows'], 'show_id'));
        if ($result['count'] !== count($rows)) return null;
        return $rows;
    };
    $own = array_merge(array($ids[2]), array_slice($ids, 4));
    $allArtists = array('artist_id' => -1);
    $checks = array();
    foreach (array('50%_', 'The Dock', 'Linz', 'Summer tour') as $n => $needle) {
        $checks['search_field_' . $n] = $query(array('gp_search' => $needle)) === $own;
    }
    $checks['literal_wildcards'] = $query($allArtists + array('gp_search' => '50%_')) === $own;
    $checks['exclude_notes'] = $query(array('gp_search' => 'Private soundcheck')) === array();
    $checks['exact_show_number'] = $query(array('gp_search' => '#' . $ids[4])) === array($ids[4]);
    $checks['number_respects_filters'] = $query(array('gp_search' => '#' . $ids[0])) === array();
    $checks['number_excludes_trash'] = $query(array('gp_search' => '#' . $ids[3])) === array();
    $checks['status_union'] = $query($allArtists + array('gp_status' => array('soldout', 'cancelled'))) === array($ids[0], $ids[1]);
    $checks['status_active'] = $query($allArtists + array('gp_status' => 'active')) === $own;
    $checks['inclusive_lower'] = $query(array('gp_from' => '2032-05-09')) === array($ids[2]);
    $checks['inclusive_upper'] = $query(array('gp_through' => '2032-05-01')) === array($ids[2]);
    $checks['spanning_range'] = $query(array('gp_from' => '2032-05-03', 'gp_through' => '2032-05-04')) === array($ids[2]);
    $checks['date_excludes_ended'] = $query(array('gp_from' => '2032-05-10')) === array();
    $checks['date_and_status'] = $query($allArtists + array('gp_from' => '2032-05-07', 'gp_status' => 'soldout')) === array();
    $checks['direct_show'] = $query(array('view_show_id' => $ids[0], 'gp_search' => 'other', 'gp_status' => 'cancelled', 'gp_from' => '2033-01-01')) === array($ids[0]);

    $pair = array('artist_id' => array($second['artist_id'], $first));
    $expected = array_merge(array($ids[2], $ids[0]), array_slice($ids, 4));
    $checks['single_checked_artist'] = $query(array('artist_id' => array($first))) === $own;
    $checks['two_artists_exact_24'] = count($expected) === 24 && $query($pair) === $expected;
    $checks['scalar_link_union'] = $query(array('artist_id' => "$first,$first," . $second['artist_id'])) === $expected;
    $change(5, array('show_venue_id' => $second['venue_id']));
    $change(6, array('show_tour_id' => $second['tour_id']));
    $change(7, array('show_venue_id' => $third['venue_id']));
    $change(8, array('show_tour_id' => $third['tour_id']));
    $combined = $pair + array('venue_id' => array($base['venue_id'], $second['venue_id']),
        'tour_id' => array($base['tour_id'], $second['tour_id']));
    $checks['three_groups_intersect'] = $query($combined) === array_values(array_diff($expected, array($ids[7], $ids[8])));
    $checks['valid_empty_intersection'] = $query($pair + array('venue_id' => $third['venue_id'], 'tour_id' => $third['tour_id'])) === array();
    $wpdb->update(GIGPRESS_TOURS, array('tour_status' => 'deleted'), array('tour_id' => $second['tour_id']));
    $checks['inactive_tour_rejects_group'] = $query($combined) === array();
    foreach (array(
        array('gp_search' => array('unexpected')), array('gp_search' => '#0'),
        array('gp_from' => '2031-02-29'), array('gp_from' => '2032-05-05', 'gp_through' => '2032-05-04'),
        array('gp_status' => 'deleted'), array('gp_status' => array('active', 'bogus')),
        array('artist_id' => array($first, 99999999)), array('tour_id' => '1,,2'),
        array('venue_id' => array(array($base['venue_id']))), array('artist_id' => array_fill(0, 26, $first)),
    ) as $index => $bad) $checks['invalid_never_widens_' . $index] = $query($bad) === array();
    $request = array_replace($base, $pair, array('gp_search' => '50%_A & B+#', 'gp_from' => '2032-05-06',
        'gp_status' => array('active', 'cancelled')));
    $state = gigpress_list_state($request);
    parse_str(wp_parse_url(gigpress_list_url($state), PHP_URL_QUERY), $again);
    $checks['encoded_return'] = ($again['gp_search'] ?? '') === $request['gp_search'] && gigpress_list_state($again) === $state;
    $checks['reset_complete'] = gigpress_list_state($request + array('reset_filters' => '1')) ===
        gigpress_list_state(array('scope' => 'all', 'limit' => 50));
    return $checks;
}
