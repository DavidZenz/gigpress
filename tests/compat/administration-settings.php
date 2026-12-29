<?php
/* Real Settings API callback/update/read-back cases; HTTP options.php is a separate browser gate. */
function gigpress_administration_settings_render($settings) {
    $GLOBALS['gpo'] = $settings;
    require_once WP_PLUGIN_DIR . '/gigpress/admin/settings.php';
    ob_start();
    gigpress_settings();
    return ob_get_clean();
}

function gigpress_administration_settings_form_context($enabled = true) {
    $_SERVER['REQUEST_METHOD'] = $enabled ? 'POST' : 'GET';
    $_POST = $enabled ? array('option_page' => 'gigpress', 'action' => 'update') : array();
    $_REQUEST = $_POST;
}

function gigpress_administration_settings_dom($html) {
    $dom = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    return new DOMXPath($dom);
}

function gigpress_administration_settings_all_dates_title_checks($baseline) {
    $checks = array();
    $original_settings = get_option('gigpress_settings');
    $original_blogname = get_option('blogname');
    $original_post = $_POST;
    $original_request = $_REQUEST;
    $original_method_exists = array_key_exists('REQUEST_METHOD', $_SERVER);
    $original_method = $_SERVER['REQUEST_METHOD'] ?? null;
    $original_errors = $GLOBALS['wp_settings_errors'] ?? array();

    try {
        $legacy = $baseline;
        unset($legacy['ical_all_title']);
        $merged = gigpress_db_merge_settings($legacy);
        $checks['all_dates_title_missing_default_blank'] = array_key_exists('ical_all_title', $merged) && $merged['ical_all_title'] === '';
        $checks['all_dates_title_merge_idempotent'] = gigpress_db_merge_settings($merged) === $merged;

        gigpress_administration_settings_form_context(false);
        delete_option('gigpress_settings');
        update_option('gigpress_settings', $legacy);
        update_option('blogname', 'GigPress Dynamic Title One');
        $checks['all_dates_title_missing_key_uses_current_site_title'] = gigpress_ical_all_title() === 'GigPress Dynamic Title One — ' . __('All dates', 'gigpress');

        gigpress_administration_settings_form_context(true);
        update_option('gigpress_settings', array('ical_all_title' => ''));
        $blank = get_option('gigpress_settings');
        $checks['all_dates_title_blank_sentinel_stored'] = array_key_exists('ical_all_title', $blank) && $blank['ical_all_title'] === '';
        update_option('blogname', 'GigPress Dynamic Title Two');
        $checks['all_dates_title_blank_tracks_site_title_changes'] = gigpress_ical_all_title() === 'GigPress Dynamic Title Two — ' . __('All dates', 'gigpress');
        $stored = get_option('gigpress_settings');
        $checks['all_dates_title_derived_value_not_stored'] = array_key_exists('ical_all_title', $stored) && $stored['ical_all_title'] === '';

        update_option('gigpress_settings', array('ical_all_title' => 'Custom All-Dates Calendar'));
        $stored = get_option('gigpress_settings');
        $checks['all_dates_title_custom_override_saved'] = array_key_exists('ical_all_title', $stored) && $stored['ical_all_title'] === 'Custom All-Dates Calendar'
            && gigpress_ical_all_title() === 'Custom All-Dates Calendar';
        update_option('blogname', 'GigPress Dynamic Title Three');
        $checks['all_dates_title_custom_override_survives_site_title_change'] = gigpress_ical_all_title() === 'Custom All-Dates Calendar';

        update_option('gigpress_settings', array('ical_all_title' => ''));
        $stored = get_option('gigpress_settings');
        $checks['all_dates_title_reset_restores_dynamic_default'] = array_key_exists('ical_all_title', $stored) && $stored['ical_all_title'] === ''
            && gigpress_ical_all_title() === 'GigPress Dynamic Title Three — ' . __('All dates', 'gigpress');

        update_option('gigpress_settings', array('ical_all_title' => 'Retained Custom Title'));
        $prior = get_option('gigpress_settings');
        $GLOBALS['wp_settings_errors'] = array();
        update_option('gigpress_settings', array('ical_all_title' => array('invalid')));
        $non_scalar_errors = get_settings_errors('gigpress_settings');
        $checks['all_dates_title_non_scalar_retains_prior_with_text_error'] = get_option('gigpress_settings') === $prior
            && count($non_scalar_errors) === 1 && is_string($non_scalar_errors[0]['message'] ?? null) && $non_scalar_errors[0]['message'] !== '';

        $GLOBALS['wp_settings_errors'] = array();
        update_option('gigpress_settings', array('ical_all_title' => "Invalid\0Title"));
        $nul_errors = get_settings_errors('gigpress_settings');
        $checks['all_dates_title_nul_retains_prior_with_text_error'] = get_option('gigpress_settings') === $prior
            && count($nul_errors) === 1 && is_string($nul_errors[0]['message'] ?? null) && $nul_errors[0]['message'] !== '';
        $checks['all_dates_title_rss_title_independent'] = (get_option('gigpress_settings')['rss_title'] ?? null) === ($legacy['rss_title'] ?? null);
        $checks['all_dates_title_preserves_unknown_and_falsey_settings'] = get_option('gigpress_settings')['unknown_nested'] === $legacy['unknown_nested']
            && get_option('gigpress_settings')['unknown_false'] === false
            && get_option('gigpress_settings')['unknown_zero'] === 0
            && get_option('gigpress_settings')['unknown_empty'] === '';
    } finally {
        gigpress_administration_settings_form_context(false);
        update_option('blogname', $original_blogname);
        if (is_array($original_settings)) update_option('gigpress_settings', $original_settings);
        else delete_option('gigpress_settings');
        $_POST = $original_post;
        $_REQUEST = $original_request;
        if ($original_method_exists) $_SERVER['REQUEST_METHOD'] = $original_method;
        else unset($_SERVER['REQUEST_METHOD']);
        $GLOBALS['wp_settings_errors'] = $original_errors;
    }

    return $checks;
}

function gigpress_administration_settings_all_dates_past_limit_checks($baseline) {
    global $gpo;
    $checks = array();
    $old_gpo = $gpo;
    $old_settings = get_option('gigpress_settings');
    $old_errors = $GLOBALS['wp_settings_errors'] ?? array();

    try {
        $legacy = $baseline;
        unset($legacy['ical_all_past_limit']);
        $merged = gigpress_db_merge_settings($legacy);
        $checks['all_dates_past_limit_missing_default_blank'] = array_key_exists('ical_all_past_limit', $merged)
            && $merged['ical_all_past_limit'] === '';
        $checks['all_dates_past_limit_merge_idempotent'] = gigpress_db_merge_settings($merged) === $merged;

        gigpress_administration_settings_form_context(false);
        $xpath = gigpress_administration_settings_dom(gigpress_administration_settings_render($legacy));
        $input = $xpath->query('//section[@aria-labelledby="gp-settings-feeds"]//input[@id="gp-setting-ical_all_past_limit"]')->item(0);
        $label = $xpath->query('//label[@for="gp-setting-ical_all_past_limit"]')->item(0);
        $help = $xpath->query('//*[@id="gp-setting-ical_all_past_limit-help"]')->item(0);
        $checks['all_dates_past_limit_blank_accessible_number_control'] = $input
            && $input->getAttribute('name') === 'gigpress_settings[ical_all_past_limit]'
            && $input->getAttribute('type') === 'number'
            && $input->getAttribute('value') === ''
            && $input->getAttribute('min') === '0'
            && $input->getAttribute('step') === '1'
            && strpos($input->getAttribute('aria-describedby'), 'gp-setting-ical_all_past_limit-help') !== false;
        $checks['all_dates_past_limit_locked_label_and_helper'] = $label && $help
            && trim($label->textContent) === 'Past shows to include'
            && trim($help->textContent) === 'Leave blank or enter 0 to include all past shows. Ongoing and future shows are always included.';
        $checks['all_dates_past_limit_follows_title_and_url'] = $xpath->query(
            '//tr[@id="gp-setting-row-ical_all_title"]/following-sibling::tr[1][@id="gp-setting-row-ical_all_url"]'
        )->length === 1 && $xpath->query(
            '//tr[@id="gp-setting-row-ical_all_url"]/following-sibling::tr[1][@id="gp-setting-row-ical_all_past_limit"]'
        )->length === 1;

        $prior = array_replace($baseline, array(
            'ical_all_past_limit' => '', 'rss_limit' => 0,
            'unknown_nested' => array('zero' => 0, 'false' => false, 'empty' => '', 'list' => array(1, '2')),
            'unknown_false' => false, 'unknown_zero' => 0, 'unknown_empty' => '', 'unknown_null' => null,
            'relatedlink_date' => false, 'relatedlink_city' => '',
        ));
        gigpress_administration_settings_form_context(false);
        update_option('gigpress_settings', $prior);
        foreach (array(array('', ''), array('0', 0), array('1', 1), array('25', 25), array((string) PHP_INT_MAX, PHP_INT_MAX)) as $valid_case) {
            $submitted = $valid_case[0];
            $expected_value = $valid_case[1];
            gigpress_administration_settings_form_context(true);
            $GLOBALS['wp_settings_errors'] = array();
            update_option('gigpress_settings', array('ical_all_past_limit' => $submitted));
            $expected = array_replace($prior, array('ical_all_past_limit' => $expected_value));
            $saved = get_option('gigpress_settings');
            $suffix = $submitted === '' ? 'blank' : $submitted;
            $checks['all_dates_past_limit_round_trip_' . $suffix] = ($saved['ical_all_past_limit'] ?? null) === $expected_value;
            $saved_unrelated = $saved;
            $expected_unrelated = $expected;
            unset($saved_unrelated['ical_all_past_limit'], $expected_unrelated['ical_all_past_limit']);
            ksort($saved_unrelated);
            ksort($expected_unrelated);
            $checks['all_dates_past_limit_preserves_complete_settings_' . $suffix] = $saved_unrelated === $expected_unrelated;
            $checks['all_dates_past_limit_preserves_rss_limit_' . $suffix] = ($saved['rss_limit'] ?? null) === 0;
            $checks['all_dates_past_limit_no_settings_error_' . $suffix] = count(get_settings_errors('gigpress_settings')) === 0;
            $prior = $expected;
        }

        $prior = array_replace($prior, array('ical_all_past_limit' => 9));
        gigpress_administration_settings_form_context(false);
        update_option('gigpress_settings', $prior);
        gigpress_administration_settings_form_context(true);
        update_option('gigpress_settings', array('ical_all_past_limit' => '9'));
        $valid_snapshot = get_option('gigpress_settings');
        ksort($valid_snapshot);
        ksort($prior);
        $checks['all_dates_past_limit_repeated_valid_submission_idempotent'] = $valid_snapshot === $prior;

        gigpress_administration_settings_form_context(false);
        update_option('gigpress_settings', array('programmatic_marker' => 'retained'));
        $programmatic = get_option('gigpress_settings');
        $checks['all_dates_past_limit_programmatic_merge_preserves_value'] = ($programmatic['ical_all_past_limit'] ?? null) === 9
            && ($programmatic['programmatic_marker'] ?? null) === 'retained';

        $prior = array_replace($programmatic, array('ical_all_past_limit' => 7));
        gigpress_administration_settings_form_context(false);
        update_option('gigpress_settings', $prior);
        $max_text = (string) PHP_INT_MAX;
        $last_digit = (int) substr($max_text, -1);
        $oversized = substr($max_text, 0, -1) . (string) ($last_digit + 1);
        $invalid_values = array(
            'array' => array('nested'), 'float' => 3.5, 'negative' => '-1', 'decimal' => '1.5',
            'alphabetic' => 'not-a-number', 'whitespace' => ' 2 ', 'above_php_int_max' => $oversized,
        );
        foreach ($invalid_values as $kind => $invalid) {
            gigpress_administration_settings_form_context(true);
            $GLOBALS['wp_settings_errors'] = array();
            update_option('gigpress_settings', array('ical_all_past_limit' => $invalid));
            $after = get_option('gigpress_settings');
            $errors = get_settings_errors('gigpress_settings');
            $checks['all_dates_past_limit_invalid_preserves_snapshot_' . $kind] = $after === $prior;
            $checks['all_dates_past_limit_invalid_reports_one_cap_error_' . $kind] = count($errors) === 1
                && ($errors[0]['code'] ?? null) === 'gigpress-settings-ical_all_past_limit'
                && is_string($errors[0]['message'] ?? null) && $errors[0]['message'] !== '';
            $checks['all_dates_past_limit_error_uses_visible_label_' . $kind] = $label
                && str_contains($errors[0]['message'] ?? '', trim($label->textContent))
                && !str_contains($errors[0]['message'] ?? '', 'ical all past limit');
            $prior = $after;
        }
    } finally {
        gigpress_administration_settings_form_context(false);
        delete_option('gigpress_settings');
        if (is_array($old_settings)) update_option('gigpress_settings', $old_settings);
        $gpo = $old_gpo;
        $GLOBALS['wp_settings_errors'] = $old_errors;
    }

    return $checks;
}

function gigpress_administration_settings_all_dates_controls_checks($baseline) {
    global $gpo;
    $checks = array();
    $old_gpo = $gpo;
    $old_blogname = get_option('blogname');
    $old_settings = get_option('gigpress_settings');

    try {
        gigpress_administration_settings_form_context(false);
        update_option('gigpress_settings', array_replace((array) $old_settings, array('ical_all_title' => '')));
        update_option('blogname', 'GigPress Admin Dynamic Title');
        foreach (array(0, 1) as $display_subscriptions) {
            $settings = array_merge($baseline, array('display_subscriptions' => $display_subscriptions, 'ical_all_title' => ''));
            $xpath = gigpress_administration_settings_dom(gigpress_administration_settings_render($settings));
            $suffix = '_subscriptions_' . $display_subscriptions;
            $feeds = $xpath->query('//section[@aria-labelledby="gp-settings-feeds"]')->item(0);
            $url = $xpath->query('//input[@id="gigpress-ical-all-url"]')->item(0);
            $url_label = $xpath->query('//label[@for="gigpress-ical-all-url"]')->item(0);
            $url_help = $xpath->query('//*[@id="gigpress-ical-all-url-help"]')->item(0);
            $title = $xpath->query('//input[@id="gp-setting-ical_all_title"]')->item(0);
            $title_label = $xpath->query('//label[@for="gp-setting-ical_all_title"]')->item(0);
            $title_help = $xpath->query('//*[@id="gp-setting-ical_all_title-help"]')->item(0);
            $copy = $xpath->query('//button[@id="gigpress-ical-all-copy"]')->item(0);
            $status = $xpath->query('//*[@id="gigpress-ical-all-copy-status"]')->item(0);

            $checks['all_dates_admin_url_visible' . $suffix] = $feeds && $url && $url->getAttribute('value') === gigpress_ical_all_url();
            $checks['all_dates_admin_url_readonly_selectable' . $suffix] = $url && $url->getAttribute('type') === 'text'
                && $url->hasAttribute('readonly') && !$url->hasAttribute('disabled') && !$url->hasAttribute('name');
            $checks['all_dates_admin_url_label_help' . $suffix] = $url_label && $url_help
                && trim($url_label->textContent) !== '' && strpos($url->getAttribute('aria-describedby'), 'gigpress-ical-all-url-help') !== false;
            $checks['all_dates_admin_url_status_association' . $suffix] = $url
                && strpos($url->getAttribute('aria-describedby'), 'gigpress-ical-all-copy-status') !== false;
            $checks['all_dates_admin_title_raw_blank_not_computed' . $suffix] = $title && $title->getAttribute('name') === 'gigpress_settings[ical_all_title]'
                && $title->getAttribute('value') === '' && $title_label && $title_help
                && trim($title_label->textContent) !== ''
                && strpos($title->getAttribute('aria-describedby'), 'gp-setting-ical_all_title-help') !== false
                && gigpress_ical_all_title() === 'GigPress Admin Dynamic Title — ' . __('All dates', 'gigpress');
            $checks['all_dates_admin_copy_keyboard_status' . $suffix] = $copy && $copy->getAttribute('type') === 'button'
                && $status && $status->getAttribute('role') === 'status' && $status->getAttribute('aria-live') === 'polite'
                && trim($status->textContent) !== '';
            $values = gigpress_administration_settings_values($xpath);
            $checks['all_dates_admin_form_posts_only_override' . $suffix] = ($values['ical_all_title'] ?? null) === ''
                && !in_array(gigpress_ical_all_url(), $values, true)
                && $xpath->query('//form//input[@name="gigpress_settings[ical_all_url]"]')->length === 0;
        }

        $hostile_title = '"><script id="all-dates-title-injected">alert(88)</script>&';
        $hostile_xpath = gigpress_administration_settings_dom(gigpress_administration_settings_render(
            array_merge($baseline, array('ical_all_title' => $hostile_title))
        ));
        $hostile_input = $hostile_xpath->query('//input[@id="gp-setting-ical_all_title"]')->item(0);
        $checks['all_dates_admin_title_attribute_is_encoded'] = $hostile_input && $hostile_input->getAttribute('value') === $hostile_title
            && $hostile_xpath->query('//script | //*[@onclick]')->length === 0;

        $script = file_get_contents(WP_PLUGIN_DIR . '/gigpress/scripts/gigpress-admin.js');
        $checks['all_dates_admin_copy_script_is_guarded_and_scoped'] = is_string($script)
            && strpos($script, 'gigpress-ical-all-url') !== false
            && strpos($script, 'gigpress-ical-all-copy') !== false
            && strpos($script, 'gigpress-ical-all-copy-status') !== false;
        $checks['all_dates_admin_copy_script_has_clipboard_fallback'] = is_string($script)
            && strpos($script, 'navigator.clipboard') !== false
            && strpos($script, "execCommand('copy')") !== false
            && strpos($script, '.textContent') !== false;
    } finally {
        update_option('blogname', $old_blogname);
        if (is_array($old_settings)) update_option('gigpress_settings', $old_settings);
        else delete_option('gigpress_settings');
        $gpo = $old_gpo;
    }

    return $checks;
}

function gigpress_administration_settings_all_dates_discovery_checks($baseline) {
    global $gpo;
    $checks = array();
    $old_gpo = $gpo;
    $old_settings = get_option('gigpress_settings');
    $hostile_title = '"><script id="all-dates-title-injected">alert(88)</script>&';

    try {
        foreach (array(0, 1) as $rss_head) {
            foreach (array(0, 1) as $display_subscriptions) {
                $settings = array_merge($baseline, array(
                    'rss_head' => $rss_head,
                    'display_subscriptions' => $display_subscriptions,
                    'rss_title' => 'Legacy RSS Calendar',
                    'ical_all_title' => $hostile_title,
                ));
                update_option('gigpress_settings', $settings);
                $gpo = $settings;
                ob_start();
                gigpress_head();
                $xpath = gigpress_administration_settings_dom(ob_get_clean());
                $suffix = '_rss_head_' . $rss_head . '_subscriptions_' . $display_subscriptions;
                $all = $xpath->query('//link[@rel="alternate"][@type="text/calendar"]');
                $rss = $xpath->query('//link[@rel="alternate"][@type="application/rss+xml"]');
                $expected_count = $rss_head ? 1 : 0;
                $expected_title = gigpress_ical_all_title();

                $checks['all_dates_metadata_gate_follows_rss_head' . $suffix] = $all->length === $expected_count;
                $checks['all_dates_metadata_ignores_legacy_visibility' . $suffix] = $all->length === $expected_count;
                if ($rss_head) {
                    $link = $all->item(0);
                    $legacy = $rss->item(0);
                    $checks['all_dates_metadata_uses_canonical_url_and_effective_title' . $suffix] = $link
                        && $link->getAttribute('href') === gigpress_ical_all_url()
                        && $link->getAttribute('title') === $expected_title;
                    $checks['all_dates_metadata_hostile_title_is_attribute_only' . $suffix] = $link
                        && $link->getAttribute('title') === $hostile_title
                        && $xpath->query('//script | //*[@onclick]')->length === 0;
                    $checks['all_dates_metadata_preserves_legacy_rss_alternate' . $suffix] = $rss->length === 1 && $legacy
                        && $legacy->getAttribute('href') === GIGPRESS_RSS
                        && $legacy->getAttribute('title') === 'Legacy RSS Calendar';
                } else {
                    $checks['all_dates_metadata_suppresses_both_alternates' . $suffix] = $rss->length === 0;
                }
            }
        }
    } finally {
        if (is_array($old_settings)) update_option('gigpress_settings', $old_settings);
        else delete_option('gigpress_settings');
        $gpo = $old_gpo;
    }

    return $checks;
}

/* Serialize successful controls in document order, including explicit unchecked
 * hidden values. This observes markup; it is not an HTTP/browser submission. */
function gigpress_administration_settings_values($xpath, $uncheck = false) {
    $values = array();
    foreach ($xpath->query('//form//input | //form//select') as $control) {
        if ($control->hasAttribute('disabled') || !preg_match('/^gigpress_settings\[([^]]+)\]$/', $control->getAttribute('name'), $match)) continue;
        $type = $control->getAttribute('type');
        if (($type === 'checkbox' && ($uncheck || !$control->hasAttribute('checked'))) || ($type === 'radio' && !$control->hasAttribute('checked'))) continue;
        $value = $control->getAttribute('value');
        if ($control->nodeName === 'select') {
            $options = $xpath->query('./option[@selected]', $control);
            if (!$options->length) $options = $xpath->query('./option', $control);
            if (!$options->length) continue;
            $value = $options->item(0)->getAttribute('value');
        }
        $values[$match[1]] = $value;
    }
    return $values;
}

function gigpress_administration_settings_sections($baseline) {
    $checks = array();
    $groups = array(
        'display-formatting' => array('Display & formatting', array('date_format','date_format_long','time_format','alternate_clock','display_country','country_view')),
        'show-labels-links' => array('Show labels & links', array('shows_page','noupcoming','nopast','artist_label','tour_label','external_link_label','buy_tickets_label','age_restrictions','artist_link','target_blank')),
        'related-posts' => array('Related posts', array('related_position','related_heading','autocreate_post','related_category','category_exclude','relatedlink_date','relatedlink_city','relatedlink_notes','related')),
        'feeds' => array('Feeds', array('rss_head','display_subscriptions','rss_title','rss_limit','ical_all_title','ical_all_past_limit')),
        'permissions' => array('Permissions', array('user_level')),
        'advanced' => array('Advanced', array('output_schema_json','load_jquery','disable_css','disable_js')),
    );
    $baseline['artist_label'] = '\" autofocus><script>alert(1)</script>&';
    $baseline['date_format'] = '\\<\\b\\>Y\\<\\/\\b\\>';
    $baseline['related_position'] = 'custom \"/><script>alert(2)</script>';
    $baseline['output_schema_json'] = 'custom-schema';
    $baseline['user_level'] = 'custom_capability';
    $baseline['related_category'] = 'gone \"/><script>alert(3)</script>';
    $baseline['country_view'] = 'custom-country';
    $hostile_category = function ($title) { return '<img src=x onerror="alert(4)">' . $title; };
    add_filter('the_title', $hostile_category);
    $html = gigpress_administration_settings_render($baseline);
    remove_filter('the_title', $hostile_category);
    $xpath = gigpress_administration_settings_dom($html);
    $checks['six_visible_sections'] = $xpath->query('//section[contains(@class,"gp-settings-section")]')->length === 6;
    $checks['one_options_form'] = $xpath->query('//form[@action="options.php"]')->length === 1;
    $checks['one_save_action'] = $xpath->query('//form[@action="options.php"]//*[@type="submit" and not(@form)]')->length === 1;
    $checks['builder_uses_separate_get_form'] = $xpath->query('//form[@id="gp-calendar-form" and @method="get" and not(ancestor::form)]')->length === 1
        && $xpath->query('//form[@id="gp-preset-form" and @method="post" and not(ancestor::form)]//input[@name="gp_preset_nonce"]')->length === 1
        && $xpath->query('//*[@id="gp-calendar-builder"]//*[@name or @type="submit"][not(@form="gp-calendar-form" or @form="gp-preset-form")]')->length === 0;
    $checks['jump_navigation_label'] = strpos($html, 'Jump to section') !== false;
    foreach ($groups as $slug => $group) {
        $id = 'gp-settings-' . $slug;
        $headings = $xpath->query('//h2[@id="' . $id . '"]');
        $checks['heading_' . $slug] = $headings->length === 1 && trim($headings->item(0)->textContent) === $group[0];
        $checks['jump_' . $slug] = $xpath->query('//nav//a[@href="#' . $id . '"]')->length === 1;
        $checks['visible_' . $slug] = $xpath->query('//section[@aria-labelledby="' . $id . '"][@hidden or @style] | //details//h2[@id="' . $id . '"]')->length === 0;
        foreach ($group[1] as $key) {
            $controls = $xpath->query('//section[@aria-labelledby="' . $id . '"]//input[@name="gigpress_settings[' . $key . ']" and @type!="hidden"] | //section[@aria-labelledby="' . $id . '"]//select[@name="gigpress_settings[' . $key . ']"]');
            $checks['grouped_' . $key] = $controls->length > 0;
            $labels = $controls->length > 0;
            $help = $controls->length > 0;
            foreach ($controls as $control) {
                $control_id = $control->getAttribute('id');
                $help_id = $control->getAttribute('aria-describedby');
                $labels = $labels && $control_id !== '' && $xpath->query('//label[@for="' . $control_id . '"]')->length === 1;
                $help = $help && $help_id !== '' && $xpath->query('//*[@id="' . $help_id . '"]')->length === 1;
            }
            $checks['associated_label_' . $key] = $labels;
            $checks['associated_help_' . $key] = $help;
            $checks['semantic_row_' . $key] = $xpath->query('//tr[@id="gp-setting-row-' . $key . '"]/th[@scope="row"]')->length === 1;
        }
    }
    foreach (array('related_position', 'output_schema_json') as $key) {
        $checks['radio_fieldset_' . $key] = $xpath->query('//tr[@id="gp-setting-row-' . $key . '"]//fieldset/legend')->length === 1;
    }
    foreach (array('country_view','related_position','output_schema_json','user_level','related_category') as $key) {
        $values = gigpress_administration_settings_values($xpath);
        $checks['unknown_choice_represented_' . $key] = ($values[$key] ?? null) === $baseline[$key];
    }
    $checks['hostile_attributes_encoded'] = $xpath->query('//input[@name="gigpress_settings[artist_label]"]')->item(0)->getAttribute('value') === $baseline['artist_label'] && $xpath->query('//script | //*[@autofocus]')->length === 0;
    $checks['format_example_encoded'] = strpos($html, '&lt;b&gt;') !== false && $xpath->query('//p[contains(@class,"description")]//b')->length === 0;
    $checks['format_guidance_link'] = $xpath->query('//a[@href="https://wordpress.org/documentation/article/customize-date-and-time-format/"]')->length > 0;
    $checks['category_titles_encoded'] = $xpath->query('//select[@name="gigpress_settings[related_category]"]//img')->length === 0 && strpos($html, '&lt;img') !== false;
    $checks['no_duplicate_ids'] = true;
    $seen = array();
    foreach ($xpath->query('//div[contains(@class,"gp-options")]//*[@id]') as $node) {
        $id = $node->getAttribute('id');
        if (isset($seen[$id])) {
            $checks['no_duplicate_ids'] = false;
            $checks['duplicate_id_' . $id] = false;
        }
        $seen[$id] = true;
    }
    $checks = array_merge($checks, gigpress_administration_settings_legacy_controls($baseline));
    $old_gpo = $GLOBALS['gpo'];
    $GLOBALS['gpo'] = array_merge($baseline, array('disable_css' => 1, 'rss_head' => 1, 'rss_title' => '"><script>alert(99)</script>&'));
    ob_start(); gigpress_head(); $feed_html = ob_get_clean();
    $feed_dom = gigpress_administration_settings_dom($feed_html);
    $feed_link = $feed_dom->query('//link[@type="application/rss+xml"]')->item(0);
    $checks['feed_discovery_title_is_encoded_attribute'] = $feed_link && $feed_link->getAttribute('title') === $GLOBALS['gpo']['rss_title'] && $feed_dom->query('//script')->length === 0;
    $GLOBALS['gpo'] = $old_gpo;
    $checks = array_merge($checks, gigpress_administration_settings_all_dates_title_checks($baseline));
    $checks = array_merge($checks, gigpress_administration_settings_all_dates_past_limit_checks($baseline));
    $checks = array_merge($checks, gigpress_administration_settings_all_dates_controls_checks($baseline));
    $checks = array_merge($checks, gigpress_administration_settings_all_dates_discovery_checks($baseline));
    require_once __DIR__ . '/administration-calendar.php';
    $checks += gigpress_administration_calendar_checks();
    require_once __DIR__ . '/administration-listing.php';
    $checks += gigpress_administration_listing_checks();
    return $checks;
}

function gigpress_administration_settings_legacy_controls($baseline) {
    $checks = array();
    foreach (array('legacy' => array('shows_page' => '/shows/', 'rss_limit' => ' 25 '),
        'native' => array('shows_page' => 'https://example.com/shows/', 'rss_limit' => '25')) as $kind => $values) {
        $settings = array_merge($baseline, $values);
        $xpath = gigpress_administration_settings_dom(gigpress_administration_settings_render($settings));
        foreach ($values as $key => $value) {
            $control = $xpath->query('//input[@name="gigpress_settings[' . $key . ']"]')->item(0);
            $expected_type = $kind === 'legacy' ? 'text' : ($key === 'shows_page' ? 'url' : 'number');
            $checks[$kind . '_exact_control_' . $key] = $control && $control->getAttribute('type') === $expected_type && $control->getAttribute('value') === $value;
        }
    }
    return $checks;
}

function gigpress_administration_settings_order_checks($baseline) {
    global $wpdb;
    $checks = array();
    if (!function_exists('gigpress_reorder_artist_rows')) return array('artist_order_guarded_operation_available' => false);
    $checks['artist_order_guarded_operation_available'] = true;
    $old_post = $_POST; $old_request = $_REQUEST; $old_method = $_SERVER['REQUEST_METHOD']; $old_user = get_current_user_id();
    gigpress_administration_settings_form_context(false);
    $configured = array_merge($baseline, array('user_level' => 'manage_options'));
    update_option('gigpress_settings', $configured);
    $ids = array();
    foreach (array(70, 71, 72) as $order) {
        $wpdb->insert(GIGPRESS_ARTISTS, array('artist_name' => 'Order guard ' . $order, 'artist_alpha' => 'order ' . $order, 'artist_url' => '', 'artist_order' => $order));
        $ids[] = (int) $wpdb->insert_id;
    }
    $snapshot = function () use ($wpdb) { return $wpdb->get_results('SELECT * FROM ' . GIGPRESS_ARTISTS . ' ORDER BY artist_id', ARRAY_A); };
    $before = $snapshot();
    $subscriber = wp_insert_user(array('user_login' => 'order-guard-subscriber', 'user_pass' => 'synthetic-only', 'role' => 'subscriber'));
    $invoke = function ($artist, $nonce, $method = 'POST') {
        $_SERVER['REQUEST_METHOD'] = $method; $_POST = array('artist' => $artist, '_ajax_nonce' => $nonce); $_REQUEST = $_POST;
        return gigpress_reorder_artist_rows();
    };
    wp_set_current_user((int) $subscriber);
    $r = $invoke(array($ids[1], $ids[0]), wp_create_nonce('gigpress-reorder-artists'));
    $checks['artist_order_subscriber_denied_snapshot'] = is_wp_error($r) && $snapshot() === $before;
    wp_set_current_user($old_user);
    foreach (array('invalid_nonce' => array(array($ids[1]), 'bad', 'POST'), 'get' => array(array($ids[1]), wp_create_nonce('gigpress-reorder-artists'), 'GET'),
        'empty' => array(array(), wp_create_nonce('gigpress-reorder-artists'), 'POST'), 'nested' => array(array(array($ids[0])), wp_create_nonce('gigpress-reorder-artists'), 'POST'),
        'missing' => array(array(999999999), wp_create_nonce('gigpress-reorder-artists'), 'POST')) as $kind => $args) {
        $r = $invoke($args[0], $args[1], $args[2]);
        $checks['artist_order_' . $kind . '_denied_snapshot'] = is_wp_error($r) && $snapshot() === $before;
    }
    gigpress_administration_settings_form_context(false);
    update_option('gigpress_settings', array_merge($configured, array('db_version' => '999')));
    $r = $invoke(array($ids[1]), wp_create_nonce('gigpress-reorder-artists'));
    $checks['artist_order_readiness_denied_snapshot'] = is_wp_error($r) && $snapshot() === $before;
    gigpress_administration_settings_form_context(false); update_option('gigpress_settings', $configured);
    $r = $invoke(array($ids[1], $ids[0], $ids[1]), wp_create_nonce('gigpress-reorder-artists'));
    $expected = $before;
    foreach ($expected as &$row) {
        if ((int) $row['artist_id'] === $ids[1]) $row['artist_order'] = '0';
        if ((int) $row['artist_id'] === $ids[0]) $row['artist_order'] = '1';
    } unset($row);
    $checks['artist_order_subset_deduplicated_and_omitted_preserved'] = !is_wp_error($r) && $snapshot() === $expected;
    $r = $invoke(array($ids[1], $ids[0]), wp_create_nonce('gigpress-reorder-artists'));
    $checks['artist_order_unchanged_order_succeeds'] = !is_wp_error($r) && $snapshot() === $expected;
    gigpress_administration_settings_form_context(false); update_option('gigpress_settings', $baseline);
    wp_set_current_user($old_user); $_POST = $old_post; $_REQUEST = $old_request; $_SERVER['REQUEST_METHOD'] = $old_method;
    return $checks;
}

function gigpress_administration_settings_case($case) {
    global $wp_registered_settings;
    register_gigpress_settings();
    $checks = array();
    $baseline = get_option('gigpress_settings');
    $baseline = array_merge($baseline, array(
        'unknown_scalar' => 'extension setting', 'unknown_nested' => array('zero' => 0, 'false' => false, 'empty' => '', 'list' => array(1, '2')),
        'unknown_false' => false, 'unknown_zero' => 0, 'unknown_empty' => '', 'unknown_null' => null,
        'relatedlink_date' => false, 'relatedlink_city' => '', 'rss_limit' => 0,
        'default_date' => '2033-03-04', 'default_time' => '19:17:00', 'default_artist' => 42, 'default_venue' => 43,
        'default_ages' => '', 'default_title' => 'Stored title', 'welcome' => 'no', 'related_date' => 'now',
    ));
    gigpress_administration_settings_form_context(false);
    update_option('gigpress_settings', $baseline);
    if ($case === 'settings-sections') return array('case' => $case, 'checks' => gigpress_administration_settings_sections($baseline));
    $html = gigpress_administration_settings_render($baseline);
    $checks['registered_sanitize_callback'] = ($wp_registered_settings['gigpress_settings']['sanitize_callback'] ?? null) === 'gigpress_sanitize_settings';
    $checks['existing_option_group'] = ($wp_registered_settings['gigpress_settings']['group'] ?? null) === 'gigpress';
    $checks['rendered_real_label'] = strpos($html, 'name="gigpress_settings[artist_label]"') !== false;
    $checks['real_options_form'] = strpos($html, 'action="options.php"') !== false && preg_match('/name=[\x22\x27]option_page[\x22\x27] value=[\x22\x27]gigpress[\x22\x27]/', $html) === 1;
    gigpress_administration_settings_form_context();
    $submitted = array('artist_label' => 'Performers', 'db_version' => '0', 'welcome' => 'forged', 'default_date' => '1990-01-01', 'unknown_nested' => array('forged' => true));
    update_option('gigpress_settings', $submitted);
    $expected = $baseline;
    $expected['artist_label'] = 'Performers';
    $saved = get_option('gigpress_settings');
    $checks['editable_label_saved_and_reloaded'] = ($saved['artist_label'] ?? null) === 'Performers';
    $checks['exact_baseline_owned_keys_preserved'] = $saved === $expected;
    update_option('gigpress_settings', $submitted);
    $checks['repeated_registered_save_idempotent'] = get_option('gigpress_settings') === $expected;
    $GLOBALS['wp_settings_errors'] = array();
    update_option('gigpress_settings', 'malformed');
    $checks['malformed_array_preserves_storage'] = get_option('gigpress_settings') === $expected;
    $checks['malformed_array_text_error'] = count(get_settings_errors('gigpress_settings')) > 0;
    $GLOBALS['wp_settings_errors'] = array();
    update_option('gigpress_settings', array('artist_label' => array('invalid'), 'rss_limit' => '-2', 'shows_page' => 'javascript:alert(1)'));
    $checks['invalid_editables_preserve_storage'] = get_option('gigpress_settings') === $expected;
    $checks['invalid_editables_text_errors'] = count(get_settings_errors('gigpress_settings')) === 3;
    gigpress_administration_settings_form_context(false);
    update_option('gigpress_settings', array('default_date' => '2034-06-07', 'default_time' => '00:00:01', 'welcome' => 'yes'));
    $expected['default_date'] = '2034-06-07';
    $expected['default_time'] = '00:00:01';
    $expected['welcome'] = 'yes';
    $checks['programmatic_sticky_welcome_update_and_reload'] = get_option('gigpress_settings') === $expected;
    $checks['absent_programmatic_controls_preserved'] = (get_option('gigpress_settings')['artist_link'] ?? null) === $baseline['artist_link'];
    $unknown = array('country_view' => 'regional', 'related_position' => 'custom-position', 'output_schema_json' => 'custom-schema', 'user_level' => 'custom_cap', 'related_category' => 'retired-category');
    update_option('gigpress_settings', $unknown);
    $expected = array_replace($expected, $unknown);
    $values = gigpress_administration_settings_values(gigpress_administration_settings_dom(gigpress_administration_settings_render($expected)));
    gigpress_administration_settings_form_context();
    update_option('gigpress_settings', $values);
    $checks['unchanged_complete_form_exact_storage'] = get_option('gigpress_settings') === $expected;
    update_option('gigpress_settings', $values);
    $checks['repeated_complete_form_idempotent'] = get_option('gigpress_settings') === $expected;
    $checks['known_falsey_types_unchanged'] = get_option('gigpress_settings')['relatedlink_date'] === false && get_option('gigpress_settings')['relatedlink_city'] === '' && get_option('gigpress_settings')['rss_limit'] === 0;
    foreach ($unknown as $key => $value) $checks['untouched_unknown_' . $key] = (get_option('gigpress_settings')[$key] ?? null) === $value;
    $GLOBALS['wp_settings_errors'] = array();
    update_option('gigpress_settings', array('user_level' => 'arbitrary-cap', 'country_view' => 'arbitrary-country', 'related_position' => 'arbitrary-position', 'output_schema_json' => 'arbitrary-schema', 'related_category' => 'arbitrary-category'));
    $checks['new_unknown_choices_rejected'] = get_option('gigpress_settings') === $expected && count(get_settings_errors('gigpress_settings')) === 5;
    $flags = array('alternate_clock','display_country','artist_link','target_blank','autocreate_post','category_exclude','relatedlink_date','relatedlink_city','relatedlink_notes','rss_head','display_subscriptions','load_jquery','disable_css','disable_js');
    update_option('gigpress_settings', array_fill_keys($flags, '1'));
    foreach ($flags as $key) $expected[$key] = 1;
    $unchecked = gigpress_administration_settings_values(gigpress_administration_settings_dom(gigpress_administration_settings_render($expected)), true);
    update_option('gigpress_settings', $unchecked);
    foreach ($flags as $key) {
        $expected[$key] = 0;
        $checks['unchecked_' . $key] = (get_option('gigpress_settings')[$key] ?? null) === 0;
    }
    $checks['unchecked_preserves_other_storage'] = get_option('gigpress_settings') === $expected;
    $supported = array('country_view' => '', 'related_position' => 'before', 'output_schema_json' => 'n', 'user_level' => 'activate_plugins', 'related_category' => (int) get_option('default_category'));
    update_option('gigpress_settings', $supported);
    $expected = array_replace($expected, $supported);
    $checks['supported_replacements_exact_storage'] = get_option('gigpress_settings') === $expected;
    foreach (array('country_view' => array('long',''), 'related_position' => array('before','after','nowhere'), 'output_schema_json' => array('y','n'), 'user_level' => array('activate_plugins','edit_published_posts','publish_posts','edit_posts')) as $key => $choices) {
        foreach ($choices as $choice) {
            update_option('gigpress_settings', array($key => $choice));
            $expected[$key] = $choice;
            $checks['supported_' . $key . '_' . ($choice === '' ? 'empty' : $choice)] = get_option('gigpress_settings') === $expected;
        }
    }
    foreach (array('', '0', '1', '250') as $limit) {
        update_option('gigpress_settings', array('rss_limit' => $limit));
        $expected['rss_limit'] = $limit === '' ? '' : (int) $limit;
        $checks['supported_feed_limit_' . ($limit === '' ? 'empty' : $limit)] = get_option('gigpress_settings') === $expected;
    }
    $GLOBALS['wp_settings_errors'] = array();
    gigpress_administration_settings_form_context(false);
    require_once WP_PLUGIN_DIR . '/gigpress/admin/handlers.php';
    require_once WP_PLUGIN_DIR . '/gigpress/tests/compat/administration-entry.php';
    $GLOBALS['gpo'] = $expected;
    $request = gigpress_administration_entry_base();
    $request['show_notes'] = 'Settings sticky integration';
    $private = gigpress_administration_entry_request($request);
    $checks['private_entry_keeps_published_defaults'] = $private['outcome']['status'] === 'saved' && get_option('gigpress_settings') === $expected;
    $created = gigpress_administration_entry_request(array('gp_publication' => 'publish', 'gp_entry_ticket' => gigpress_entry_ticket(null)) + $request);
    $expected = array_replace($expected, array('default_date' => '2032-05-06', 'default_time' => '00:00:01', 'default_ages' => 'Not sure',
        'default_artist' => $request['show_artist_id'], 'default_venue' => $request['show_venue_id'], 'default_tour' => 0));
    $checks['real_show_handler_sticky_defaults_and_unknown_baseline'] = ($created['outcome']['status'] ?? null) === 'saved' && get_option('gigpress_settings') === $expected;
    $checks = array_merge($checks, gigpress_administration_settings_order_checks($expected));
    return array('case' => $case, 'checks' => $checks);
}
