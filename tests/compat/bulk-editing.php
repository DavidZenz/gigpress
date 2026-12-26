<?php
/** Drive the same commands as the native Shows forms and compare real database rows. */
function gigpress_bulk_test_list($state, $ids, $command = 'bulk') {
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $page = gigpress_list_page($state);
    return gigpress_list_submit($state, array('gp_action' => $command, 'gp_complete' => '1',
        'show_id' => array_map('strval', $ids), 'gp_page_nonce' => wp_create_nonce(gigpress_list_page_action($state, $page))));
}

function gigpress_bulk_test_post($page, $command, $changes = array()) {
    $record = $page['record'];
    $post = array('gp_bulk' => $record['token'], 'gp_complete' => '1',
        'gp_command' => array($command => wp_create_nonce(gigpress_bulk_action($command, $record['token']))));
    if ($command === 'review') {
        $post['gp_modes'] = array_fill_keys(array('show_status', 'show_tour_id', 'show_venue_id', 'show_price', 'show_tix_url', 'show_tix_phone'), 'keep');
        $post['gp_values'] = array_fill_keys(array_keys($post['gp_modes']), '');
        foreach ($changes as $field => $value) {
            $post['gp_modes'][$field] = $value === null ? 'clear' : 'set';
            $post['gp_values'][$field] = $value ?? '';
        }
    }
    return $post;
}

function gigpress_bulk_test_send($page, $command, $changes = array()) {
    return gigpress_bulk_submit(gigpress_bulk_test_post($page, $command, $changes));
}

function gigpress_bulk_test_snapshot() {
    global $wpdb;
    return gigpress_administration_list_snapshot() + array('posts' => $wpdb->get_results("SELECT * FROM {$wpdb->posts} ORDER BY ID", ARRAY_A));
}

function gigpress_bulk_test_html($page) {
    ob_start();
    gigpress_bulk_screen($page);
    return ob_get_clean();
}

function gigpress_bulk_review_checks() {
    global $wpdb;
    $fixture = gigpress_administration_list_seed(13);
    $ids = $fixture['ids'];
    $state = gigpress_list_state(array_replace($fixture['state'], array('sort' => 'asc')));
    $wpdb->update(GIGPRESS_SHOWS, array('show_price' => '12 & tax'), array('show_id' => $ids[1]));
    $before = gigpress_bulk_test_snapshot();
    $checks = array('bulk_empty_selection_refused' => is_wp_error(gigpress_bulk_test_list($state, array())));
    $second = gigpress_bulk_test_list($state, array($ids[1]), 'page-2')['state'];
    $draft = gigpress_bulk_test_list($second, array($ids[12]));
    $selected = array($ids[1], $ids[12]);
    $checks['bulk_exact_checked_ids'] = is_array($draft) && ($draft['record']['ids'] ?? null) === $selected;
    if (!$checks['bulk_exact_checked_ids']) return $checks;
    $html = gigpress_bulk_test_html($draft);
    $checks['bulk_editor_defaults'] = gigpress_administration_list_document($html)->query('//select/option[@value="keep" and @selected]')->length === 6
        && str_contains($html, 'Review changes');
    $review = gigpress_bulk_test_send($draft, 'review', array('show_price' => '24'));
    $rows = $review['record']['rows'];
    $html = gigpress_bulk_test_html($review);
    $checks['bulk_review_exact_differences'] = array_keys($rows) === $selected
        && $rows[$ids[1]]['original'] === array('show_price' => '12 & tax') && $rows[$ids[12]]['original'] === array('show_price' => null)
        && str_contains($html, '12 &amp; tax') && str_contains($html, 'List &lt;Band&gt;') && str_contains($html, '2032-05-06')
        && !str_contains($html, 'List <Band>') && str_contains($html, '24');
    $checks['bulk_review_read_only'] = $before === gigpress_bulk_test_snapshot() && $review['record']['expires'] <= time() + 900;
    $cancel = gigpress_bulk_test_send($review, 'cancel');
    $back = $cancel['state'];
    $checks['bulk_cancel_restores_state'] = $cancel['kind'] === 'navigate' && $back === $second && gigpress_list_page($back)['selected'] === $selected;
    $checks['bulk_cancel_consumes_review'] = is_wp_error(gigpress_bulk_test_send($review, 'cancel')) && $before === gigpress_bulk_test_snapshot();
    return $checks;
}
