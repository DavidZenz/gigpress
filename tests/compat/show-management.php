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

    $change(0, array('show_publication' => 'draft'));
    $change(2, array('show_publication' => 'draft'));
    $change(3, array('show_publication' => 'draft'));
    $visible = $allArtists + array('gp_search' => 'Dock', 'gp_from' => '2032-05-06', 'gp_through' => '2032-05-06');
    $checks['publication_intersection'] = $query($visible + array('gp_visibility' => 'draft', 'gp_status' => 'soldout')) === array($ids[0])
        && $query($visible + array('gp_visibility' => 'draft')) === array($ids[2], $ids[0])
        && $query($visible + array('gp_visibility' => 'published', 'gp_status' => 'soldout,cancelled')) === array($ids[1])
        && $query($visible + array('gp_visibility' => 'all')) === $query($visible);
    $checks['publication_invalid_closed'] = !$query(array('gp_visibility' => 'private')) && !$query(array('gp_visibility' => array('draft')));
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
    $tooMany = gigpress_list_state(array('artist_id' => range(1, 26)));
    parse_str(wp_parse_url(gigpress_list_url($tooMany), PHP_URL_QUERY), $roundTrip);
    $fix = gigpress_administration_list_request(array(), $roundTrip, true, 'GET');
    $checks['over_limit_names_correctable'] = gigpress_list_state($roundTrip) === $tooMany && !$fix['outcome']['ids']
        && gigpress_administration_list_document($fix['html'])->query('//input[@name="artist_id[]" and @checked]')->length === 26;
    $request = array_replace($base, $pair, array('gp_visibility' => 'draft', 'gp_search' => '50%_A & B+#', 'gp_from' => '2032-05-06',
        'gp_status' => array('active', 'cancelled')));
    $state = gigpress_list_state($request);
    parse_str(wp_parse_url(gigpress_list_url($state), PHP_URL_QUERY), $again);
    $checks['encoded_return'] = ($again['gp_search'] ?? '') === $request['gp_search'] && gigpress_list_state($again) === $state;
    $checks['reset_complete'] = gigpress_list_state($request + array('reset_filters' => '1')) ===
        gigpress_list_state(array('scope' => 'all', 'limit' => 50));
    return $checks;
}

/** Exercise the same native request boundary used before the admin list is rendered. */
function gigpress_management_selection() {
    global $wpdb;
    $fixture = gigpress_administration_list_seed(26);
    $ids = $fixture['ids'];
    $start = gigpress_list_state(array_replace($fixture['state'], array('sort' => 'asc')));
    $checks = array();
    $form = static function ($state, $action, $checked = array()) {
        $page = gigpress_list_page($state);
        return array('gp_action' => $action, 'gp_complete' => '1', 'show_id' => array_map('strval', $checked),
            'gp_page_nonce' => wp_create_nonce(gigpress_list_page_action($state, $page)),
            '_wpnonce' => wp_create_nonce('gigpress-action'));
    };
    $send = static function ($state, $action, $checked = array(), $fields = array()) use ($form) {
        return gigpress_list_submit($state, $form($state, $action, $checked) + $fields);
    };
    $selection = static function ($state) { return gigpress_list_page($state)['selected']; };
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $snapshot = gigpress_administration_list_snapshot();
    $page2 = $send($start, 'page-2', array($ids[1], $ids[4]))['state'];
    $checks['page_two_keeps_first'] = $page2['gp-page'] === 2 && $selection($page2) === array($ids[1], $ids[4]);
    $stale = $form($page2, 'page-1', array($ids[10]));
    $page3 = $send($page2, 'page-3', array($ids[13]))['state'];
    $three = array($ids[1], $ids[4], $ids[13]);
    $checks['reject_older_tab'] = is_wp_error(gigpress_list_submit($page2, $stale)) && $selection($page3) === $three;
    $last = $send($page3, 'select-page')['state'];
    $checks['only_visible_page'] = $selection($last) === array_merge($three, array_slice($ids, 20));
    $last = $send($last, 'clear-page', array_slice($ids, 20))['state'];
    $checks['clear_visible_only'] = $selection($last) === $three;
    $first = $send($last, 'page-1')['state'];
    $kept = array($ids[4], $ids[13]);
    $display = $send($first, 'apply', array($ids[4]), array_replace($start, array('sort' => 'desc', 'limit' => '25')))['state'];
    $checks['sort_limit_and_deselect'] = $display['limit'] === 25 && $display['sort'] === 'desc' && $selection($display) === $kept;
    $review = $send($display, 'review', $kept)['state'];
    $checks['review_exact_rows'] = array_map('intval', array_column(gigpress_list_page($review)['rows'], 'show_id')) === array_reverse($kept);
    $display = $send($review, 'back', $kept)['state'];
    $checks['review_back'] = !isset($display['gp_review']) && $selection($display) === $kept;
    foreach (array('scope-past', 'reset', 'apply') as $action) {
        $warning = $send($display, $action, $kept, $start + array('gp_search' => '#123'));
        $checks['warn_' . $action] = $warning['kind'] === 'warning' && $selection($warning['state']) === $kept;
    }
    ob_start();
    gigpress_list_confirm_change($warning);
    $dialog = gigpress_administration_list_document(ob_get_clean());
    $confirm = array('gp_action' => 'confirm-filter');
    foreach ($dialog->query('//form//input') as $field) $confirm[$field->getAttribute('name')] = $field->getAttribute('value');
    parse_str(parse_url($dialog->query('//a[@href]')->item(0)->getAttribute('href'), PHP_URL_QUERY), $cancel);
    $checks['cancel_keeps_checked_rows'] = gigpress_list_state($cancel) === $display && $selection($display) === $kept;
    $tampered = array_replace($confirm, array('gp_search' => '#2'));
    $checks['recheck_change_target'] = is_wp_error(gigpress_list_submit($display, $tampered)) && $selection($display) === $kept;
    $checks['new_list_is_independent'] = !$selection($start);
    $bad = $form($display, 'page-2', $kept);
    foreach (array('gp_complete' => '', 'gp_page_nonce' => 'old', 'show_id' => array($ids[0]), 'gp_action' => 'refresh-all') as $key => $value) {
        $checks['blocked_' . $key] = is_wp_error(gigpress_list_submit($display, array_replace($bad, array($key => $value))))
            && $selection($display) === $kept;
    }
    $owner = get_current_user_id();
    $other = get_user_by('login', 'list-preferences');
    wp_set_current_user($other->ID);
    $checks['private_selection'] = !$selection($display) && is_wp_error(gigpress_list_submit($display, $bad));
    wp_set_current_user(0);
    $checks['permission_required'] = is_wp_error(gigpress_list_submit($start, $form($start, 'page-2')));
    wp_set_current_user($owner);
    $wpdb->update(GIGPRESS_SHOWS, array('show_status' => 'deleted'), array('show_id' => $ids[19]));
    $checks['shifted_page_rejected'] = is_wp_error(gigpress_list_submit($display, $bad)) && $selection($display) === $kept;
    $wpdb->update(GIGPRESS_SHOWS, array('show_status' => 'active'), array('show_id' => $ids[19]));
    $miss = $send($start, 'review', array($ids[1]))['state'];
    $key = gigpress_list_selection_key($miss['gp_selection']);
    $record = get_transient($key);
    set_transient($key, array_replace($record, array('site' => get_current_blog_id() + 1)), 60);
    $checks['other_site_cannot_recall'] = !$selection($miss);
    set_transient($key, array_replace($record, array('expires' => time() - 1)), 60);
    $checks['expired_unavailable'] = !$selection($miss) && is_wp_error($send($miss, 'save'));
    delete_transient($key);
    $checks['cache_eviction'] = !$selection($miss) && is_wp_error($send($miss, 'save'));
    $checks['missing_member_rechecked'] = !$selection(array_replace($display, array('scope' => 'past')));
    $checks['selection_only_no_writes'] = $snapshot === gigpress_administration_list_snapshot();
    $change = gigpress_list_submit($display, $confirm);
    $checks['apply_confirmed_only'] = ($change['state']['gp_search'] ?? '') === '#123'
        && !isset($change['state']['gp_selection']) && !$selection($display) && is_wp_error(gigpress_list_submit($display, $confirm));
    $display = $send($start, 'save', array($ids[4]))['state'];
    $bad = $form($display, 'save', array($ids[4]));
    $cleared = $send($display, 'clear', array($ids[4]))['state'];
    $checks['clear_invalidates_old_reference'] = !$selection($cleared) && !$selection($display) && is_wp_error(gigpress_list_submit($display, $bad));
    // A second tab may update the selection after a warning is requested, before the dialog is drawn.
    $saved = $send($start, 'save', array($ids[1]))['state'];
    $warning = $send($saved, 'scope-past', array($ids[1]));
    $tab = $send($saved, 'save', array($ids[1], $ids[4]))['state'];
    ob_start(); gigpress_list_confirm_change($warning); $dialog = gigpress_administration_list_document(ob_get_clean());
    $confirm = array('gp_action' => 'confirm-filter');
    foreach ($dialog->query('//form//input') as $field) $confirm[$field->getAttribute('name')] = $field->getAttribute('value');
    $checks['dialog_cannot_clear_newer_checks'] = is_wp_error(gigpress_list_submit($tab, $confirm))
        && $selection($tab) === array($ids[1], $ids[4]);
    $send($tab, 'clear');
    $wpdb->query('UPDATE ' . GIGPRESS_SHOWS . " SET show_publication = 'draft' WHERE show_id IN (" . implode(',', array_slice($ids, 0, 12)) . ')');
    $drafts = gigpress_list_state($start + array('gp_visibility' => 'draft'));
    $next = $send($drafts, 'page-2', array($ids[1]))['state'];
    $descending = $send($next, 'apply', array($ids[10]), array_replace($drafts, array('sort' => 'desc')))['state'];
    $chosen = array($ids[1], $ids[10]);
    $warning = $send($descending, 'apply', array($ids[10]), $start + array('gp_visibility' => 'published'));
    $checks['publication_selection_pages'] = $selection($descending) === $chosen && gigpress_list_page($descending)['count'] === 12
        && ($warning['kind'] ?? '') === 'warning' && $selection($warning['state']) === $chosen
        && !$selection(array_replace($descending, array('gp_visibility' => 'published')));
    $send($descending, 'clear');
    // Exercise the real Shows submission and presentation boundaries with a mixed selection.
    $ready = $send($start, 'clear')['state'];
    $all = gigpress_list_state(array_replace($ready, array('limit' => 50)));
    $wpdb->update(GIGPRESS_SHOWS, array('show_notes' => 'Private preview marker <img src="https://example.org/pixel">',
        'show_status' => 'soldout'), array('show_id' => $ids[1]));
    $before = gigpress_administration_list_snapshot();
    $public = gigpress_shows(array('scope' => 'all'));
    $mixed = array($ids[1], $ids[10], $ids[16]);
    $payload = $form($all, 'preview-drafts', $mixed);
    $first = gigpress_list_submit($all, $payload);
    $render = static function ($submission) {
        global $gigpress_show_submission;
        $gigpress_show_submission = $submission;
        ob_start();
        try { gigpress_admin_shows(); return ob_get_contents(); }
        finally { ob_end_clean(); unset($gigpress_show_submission); }
    };
    $preview = is_wp_error($first) ? '' : $render($first);
    $checks['draft_preview_exact'] = str_contains($preview, 'Private preview') && str_contains($preview, 'gigpress-table')
        && str_contains($preview, 'Private preview marker') && str_contains($preview, 'gigpress-event-status')
        && str_contains($preview, 'data-show-id="' . $ids[10] . '"') && !str_contains($preview, 'data-show-id="' . $ids[16] . '"')
        && !str_contains($preview, 'data-show-id="' . $ids[0] . '"') && str_contains($preview, '1 selected show skipped')
        && $selection($first['state']) === $mixed;
    $checks['draft_preview_isolated'] = $preview !== '' && !preg_match('/<script|ld\+json|<img|webcal|\/calendar\/|gigpress-calendar-actions|feed=|Download iCal/i', $preview)
        && $public === gigpress_shows(array('scope' => 'all')) && !str_contains($public, 'Private preview marker')
        && $before === gigpress_administration_list_snapshot();
    $user = get_current_user_id();
    $other = wp_insert_user(array('user_login' => 'different-gp-preview', 'user_pass' => wp_generate_password(), 'role' => 'editor'));
    foreach (array('other' => $other, 'visitor' => 0) as $kind => $account) {
        wp_set_current_user($account);
        $checks['draft_preview_denies_' . $kind] = is_wp_error(gigpress_list_submit($all, $payload))
            && !is_wp_error($first) && !str_contains($render($first), 'Private preview marker');
    }
    wp_set_current_user($user);
    $payload['gp_page_nonce'] = 'bad';
    $checks['draft_preview_post_only'] = is_wp_error(gigpress_list_submit($all, $payload))
        && is_wp_error($send($all, 'preview-drafts')) && is_wp_error($send($all, 'preview-drafts', array(9999999)));
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $checks['draft_preview_post_only'] = $checks['draft_preview_post_only'] && is_wp_error($send($all, 'preview-drafts', $mixed));
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $publicOnly = $send($all, 'preview-drafts', array($ids[16]));
    $checks['draft_preview_empty'] = !is_wp_error($publicOnly) && str_contains($render($publicOnly), 'No selected drafts');
    $checks += gigpress_management_large_trash($send, $selection);
    return $checks;
}

/** Exercise two real pages and the compact forms used for a selection larger than the largest page. */
function gigpress_management_large_trash($send, $selection) {
    global $wpdb;
    $fixture = gigpress_administration_list_seed(303);
    $ids = $fixture['ids'];
    $start = gigpress_list_state(array_replace($fixture['state'], array('sort' => 'asc', 'limit' => 300)));
    foreach (array(0 => 'soldout', 301 => 'cancelled') as $index => $status) {
        $wpdb->update(GIGPRESS_SHOWS, array('show_status' => $status), array('show_id' => $ids[$index]));
    }
    $before = gigpress_administration_list_snapshot();
    $first = array_slice($ids, 0, 300);
    $last = array($ids[301]);
    $checked = array_merge($first, $last);
    $page2 = $send($start, 'page-2', $first)['state'];
    $preview = static function ($post) use ($page2) {
        global $gigpress_show_submission;
        $gigpress_show_submission = $post;
        try {
            return gigpress_administration_list_request(array('_wpnonce' => wp_create_nonce('gigpress-action')), $page2, true);
        } finally { $gigpress_show_submission = null; }
    };
    $single = $preview($send($page2, 'trash', $last, array('trash_single_id' => $ids[302])));
    $checks['row_trash_is_independent'] = ($single['outcome']['ids'] ?? array()) === array($ids[302]);
    $cancel = gigpress_administration_list_confirmation($single, array($ids[302]), $page2, 'cancel');
    $cancelled = gigpress_administration_list_request($cancel);
    $checks['cancel_preserves_large_selection'] = $selection($cancelled['outcome']['state']) === $checked
        && $before === gigpress_administration_list_snapshot();
    $bulk = $preview($send($page2, 'trash', $last));
    $dialog = gigpress_administration_list_document($bulk['html']);
    $post = array('trash_stage' => 'confirm');
    foreach ($dialog->query('//form//input') as $field) $post[$field->getAttribute('name')] = $field->getAttribute('value');
    $checks['large_preview_compact'] = !isset($post['show_id[]']) && ($post['trash_batch'] ?? '') === implode(',', $checked);
    $tampered = array_replace($post, array('trash_batch' => implode(',', $first)));
    $rejected = gigpress_administration_list_request($tampered);
    $checks['large_preview_rejects_partial'] = $rejected['outcome']['status'] === 'blocked' && $before === gigpress_administration_list_snapshot();
    $result = gigpress_administration_list_request($post);
    $checks['large_exact_trash'] = ($result['outcome']['changed_ids'] ?? array()) === $checked
        && !isset($result['outcome']['state']['gp_selection']) && !$selection($page2)
        && gigpress_trash_row($ids[300])['show_status'] === 'active' && gigpress_trash_row($ids[302])['show_status'] === 'active';
    $undo = gigpress_administration_list_document($result['html']);
    $form = $undo->query('//form[@method="post" and contains(@action,"gpaction=undo")]')->item(0);
    $fields = array();
    if ($form) {
        parse_str(parse_url($form->getAttribute('action'), PHP_URL_QUERY), $args);
        foreach ($undo->query('.//input', $form) as $field) $fields[$field->getAttribute('name')] = $field->getAttribute('value');
        gigpress_administration_list_request($fields, $args, true);
    }
    $checks['large_undo_all_original_statuses'] = ($fields['show_id'] ?? '') === implode(',', $checked)
        && $before === gigpress_administration_list_snapshot();
    return $checks;
}
