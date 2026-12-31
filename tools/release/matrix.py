"""One inventory for both execution and review of a GigPress release."""
import argparse
from concurrent.futures import ThreadPoolExecutor, as_completed
from datetime import date, datetime
import json
import os
from pathlib import Path
import re
import shutil
import subprocess as sp
import sys
import tempfile
import time
from zipfile import ZipFile

import release
from release import ROOT, digest, require

BASELINE = json.loads((ROOT / 'docs/audits/2.4.5-validation.json').read_text())
PHP = ('8.3', '8.4', '8.5', '8.6')
FLOOR = {'7.0': '7.0.9', '7.1': '7.1.5'}
UPGRADES = [('7.1.5', '8.3'), ('7.0.9', '8.6')]
RUN = ['bash', 'tests/compat/run.sh']
LISTING_CHECKS = (
    'listing_exact_artist_membership', 'listing_combined_membership', 'listing_invalid_whole_selection',
    'listing_valid_empty', 'listing_upcoming_helper', 'listing_group_limits', 'listing_flat_limits',
    'listing_tour_headings', 'listing_schema_parity', 'listing_legacy_aliases', 'listing_archive_alias',
    'listing_date_selected', 'listing_date_legacy', 'listing_date_reset', 'listing_date_error_once',
    'listing_invalid_menu', 'listing_selection_calendar', 'listing_single_calendar', 'listing_hidden_subscription',
) + tuple(f'listing_{period}_{scope}' for period in ('monthly', 'yearly')
          for scope in ('upcoming', 'past', 'today', 'all'))
OVERRIDE_CHECKS = ('owner_selection_context', 'owner_selection_footer')
BLOCK_CHECKS = (
    'block_registered', 'block_upcoming_default', 'block_shortcode_parity', 'block_rejects_invalid',
    'block_valid_empty', 'block_independent_dates', 'block_sibling_dates', 'block_invalid_date_isolated',
    'block_ignores_classic_date', 'block_unique_headings', 'block_writer_preview', 'block_writer_names',
    'block_names_validation', 'block_preview_validation', 'block_other_post_denied', 'block_anonymous_denied',
)
BLOCK_OVERRIDES = ('block_owner_complete', 'block_owner_partial', 'block_owner_footer')
VISITOR_CHECKS = (
    'visitor_artist', 'visitor_query', 'visitor_reset',
    'visitor_duplicate_key', 'visitor_legacy_isolation', 'visitor_outside_scope',
    'visitor_intersection', 'visitor_monthly', 'visitor_yearly',
    'visitor_date_scope', 'visitor_fixed_period', 'visitor_valid_empty',
    'visitor_empty_recovery', 'visitor_accessible_controls', 'visitor_disabled_fields',
    'visitor_reject_invalid', 'visitor_invalid_settings', 'visitor_calendar_exact',
    'visitor_calendar_groups', 'visitor_calendar_all', 'visitor_calendar_note',
    'visitor_calendar_disabled', 'visitor_block_scoping', 'visitor_mixed_menus',
)
VISITOR_OVERRIDES = ('visitor_owner_templates', 'visitor_owner_footer')
INSTALLED_BROWSERS = {
    'block': ('shows-block.cjs', 'PASS: native block insertion, author permissions, live preview, reopening, '
              'mixed date menus and show changes'),
    'visitor': ('visitor-filters.cjs', 'PASS: visitor filters, stable shared links, keyboard recovery '
                'and exact calendar subscriptions'),
    'publication': ('publication-tour.cjs', None),
}
BUILDER_CHECKS = {
    'public-publishing': (
        'builder_default_shortcode', 'builder_canonical_shortcode', 'builder_rejects_bad_options',
        'builder_preview_group_limit', 'builder_preview_flat_limit', 'builder_preview_group_reverse',
        'builder_preview_alphabetical', 'builder_preview_unlimited', 'builder_preview_single',
        'builder_preview_combined', 'builder_preview_past', 'builder_preview_today', 'builder_preview_all',
        'builder_preview_empty', 'builder_preview_status', 'builder_count_failure',
        'builder_visitor_settings', 'builder_visitor_defaults',
    ),
    'administration-workflows': (
        'builder_editor_access', 'builder_preview_rejects_bad_nonce', 'builder_preview_rejects_partial_form',
        'builder_native_shortcode', 'builder_native_labels', 'builder_native_retains_missing',
        'builder_native_retains_excess', 'builder_preview_read_only', 'builder_preview_post_only',
        'builder_rechecks_permission', 'builder_preset_rechecks_permission', 'builder_preset_post_only',
        'builder_preset_nonce', 'builder_preset_settings_only', 'builder_preset_collision',
        'builder_preset_user_isolation', 'builder_preset_reopens', 'builder_preset_stale', 'builder_preset_updates',
        'builder_preset_renames', 'builder_preset_unavailable', 'builder_preset_confirm', 'builder_preset_deletes',
        'builder_preset_other_preferences', 'builder_visitor_form',
    ),
    'hardening': ('listing_presets_retained_by_default', 'listing_presets_cleanup_scoped_to_site'),
}


BULK_CHECKS = {
    'administration-workflows': {
        'list-bulk': (
            'bulk_exact_checked_ids', 'bulk_editor_defaults', 'bulk_six_choices', 'bulk_explicit_clears',
            'bulk_review_exact_differences', 'bulk_cancel_restores_state', 'bulk_correct_revokes_old_review',
            'bulk_correction_abandonment_read_only', 'bulk_invalid_blank', 'bulk_missing_mode', 'bulk_site_boundary',
            'bulk_permission_rechecked', 'bulk_foreign_confirmation_denied', 'bulk_expired_confirm_denied',
            'bulk_confirm_once', 'bulk_preserves_all_other_data', 'bulk_stale_venue', 'bulk_stale_tour',
            'bulk_mixed_outcomes', 'bulk_visible_outcomes', 'bulk_readback_and_zero_writes',
            'bulk_history_failure_at_insert', 'bulk_history_rollback_insert', 'bulk_history_failure_at_update',
            'bulk_history_rollback_update', 'bulk_retry_only_failed', 'bulk_retry_claimed_once',
            'bulk_retry_skips_intervening_edit', 'bulk_private_history', 'bulk_history_multiple_operations',
            'bulk_undo_preserves_later_edit', 'bulk_undo_only_failed', 'bulk_undo_once', 'bulk_undo_journal_rollback',
            'bulk_undo_original_venue_gone', 'bulk_undo_separate_from_trash', 'bulk_trash_recovers_own_status',
            'bulk_expiry_precedes_cleanup', 'bulk_expired_cleanup', 'bulk_large_preview_compact',
            'bulk_large_exact_ids', 'bulk_large_undo', 'bulk_requires_rollback_support', 'bulk_busy_preserves_review',
            'bulk_unverifiable_rollback_aborts', 'bulk_isolates_failed_readback', 'bulk_linked_post_unchanged',
            'bulk_calendar_identity_and_revision',
        ),
    },
    'hardening': {
        'uninstall': ('bulk_history_retained_by_default', 'bulk_owned_cleanup'),
        'permanent-delete': ('bulk_purge_removes_only_deleted_history',),
    },
}

SCHEDULE_CHECKS = {
    'administration-workflows': {
        'entry-create': (
            'dates_entry_link', 'dates_separate_form', 'dates_individual_ordered', 'dates_private_review',
            'dates_cancel_revokes', 'dates_twelve_fridays', 'dates_reject_empty', 'dates_reject_invalid',
            'dates_reject_missing_end', 'dates_reject_backwards', 'dates_reject_days', 'dates_reject_excluded',
            'dates_reject_oversize', 'dates_reject_new_artist', 'dates_reject_new_post', 'dates_reject_new_tour',
            'dates_reject_new_venue', 'dates_reject_zero_length', 'dates_reject_overflow',
            'dates_reject_reserved', 'dates_limit_and_leap', 'dates_clock_gaps_and_folds',
            'dates_weekdays_and_autumn', 'dates_all_previews_read_only', 'dates_repeated_proposal',
            'dates_override_editor', 'dates_matinee_and_evening', 'dates_separate_venues',
            'dates_shared_correction', 'dates_override_by_occurrence', 'dates_reset_one_override',
            'dates_correction_read_only', 'dates_existing_and_trash', 'dates_different_clock',
            'dates_reject_truncated', 'dates_scope_command', 'dates_foreign_review', 'dates_permission',
            'dates_expired_review', 'dates_clean_review', 'dates_explicit_confirm', 'dates_saved_twelve',
            'dates_exact_overrides', 'dates_discard_completed_details', 'dates_shared_columns',
            'dates_related_unchanged', 'dates_existing_links', 'dates_notes_like_add', 'dates_edit_links',
            'dates_confirm_once', 'dates_copy_unchanged', 'dates_independent_edit', 'dates_retire_stale_link',
            'dates_late_duplicate', 'dates_never_promote_skipped', 'dates_unavailable_destination',
            'dates_keep_corrections_on_change', 'dates_reject_modified_confirmation', 'dates_busy_review',
            'dates_transactional_storage', 'dates_timezone_recheck', 'dates_history_rollback_insert',
            'dates_history_rollback_update', 'dates_match_read_failure', 'dates_partial_failure',
            'dates_report_lifetime', 'dates_failed_readback', 'dates_history_open', 'dates_history_multiple',
            'dates_private_results', 'dates_wrong_site_refused', 'dates_retry_cancel', 'dates_retry_only_failed',
            'dates_retry_failed_claim_rollback', 'dates_retry_preserves_success', 'dates_retry_discards_details',
            'dates_retry_claimed_once', 'dates_retry_rechecks', 'dates_retry_late_match', 'dates_history_expires',
            'dates_expired_cleanup',
        ),
    },
    'hardening': {
        'uninstall': ('dates_history_retained_by_default', 'dates_owned_cleanup'),
        'permanent-delete': ('dates_purge_preserves_survivors',),
    },
}

RESCHEDULING_CHECKS = {
    'administration-workflows': {
        'list-bulk': (
            'move_checked_pages', 'move_native_entry', 'move_strict_offset', 'move_duplicate_proposals',
            'move_scoped_review', 'move_correction', 'move_cancel', 'move_clock_boundaries', 'move_local_dates',
            'move_compact_confirmation', 'move_calendar_limits', 'move_dependency_chain', 'move_exact_occupants',
            'move_reject_changed_request', 'move_owner_only', 'move_changed_timezone', 'move_confirm',
            'move_labelled_errors', 'move_post_only', 'move_permission_rechecked', 'move_site_boundary',
            'move_unverified_rollback', 'move_transactional_storage', 'move_transactional_undo',
            'move_exact_dates_only', 'move_cold_calendar_identity', 'move_visible_results', 'move_full_undo',
            'move_group_late', 'move_group_changed', 'move_group_write', 'move_group_undo_write',
            'move_retry_failed_undo', 'move_group_undo_late', 'move_group_undo_changed',
            'move_never_promotes_conflict', 'move_result_rollback', 'move_match_read_rollback',
            'move_undo_result_rollback', 'move_private_history', 'move_selection_independent', 'move_expired_review',
            'move_cleanup_review', 'move_expired_report', 'move_cleanup_report', 'move_large_chain',
            'move_large_restore',
        ),
    },
    'hardening': {
        'calendar-identities': ('move_before_first_new_feed_preserves_original_uid',),
        'uninstall': ('move_history_retained_by_default', 'move_owned_cleanup'),
        'permanent-delete': ('move_purge_protects_linked_dates',),
    },
}

TIMEZONE_CHECKS = {
    'administration-workflows': {
        'entry-create': (
            'clock_preview_is_read_only', 'clock_preview_utc_site_and_offset',
            'clock_preview_requires_nonce', 'clock_review_missing', 'clock_review_wrong',
            'clock_review_clock', 'clock_review_zone', 'inline_default_saved_once',
            'related_post_follows_instant', 'venue_edit_independent',
            'old_form_preserves_choice_across_venue_switch', 'edit_selected_stored_zone',
            'copy_selected_stored_zone', 'stale_venue_preview_requires_review',
            'reapply_default_preserves_ticket', 'existing_related_post_unchanged',
            'explicit_reset_to_site', 'named_override', 'clear_venue_default_only',
            'bad_show_zone_0', 'bad_venue_zone_0', 'bad_show_zone_1', 'bad_venue_zone_1',
            'bad_show_zone_2', 'bad_venue_zone_2', 'bad_show_zone_3', 'bad_venue_zone_3',
            'bad_show_zone_4', 'bad_venue_zone_4', 'bad_show_zone_5', 'bad_venue_zone_5',
            'invalid_inline_zone_no_side_effects', 'bad_local_boundary_0', 'bad_local_boundary_1',
            'bad_local_boundary_2', 'bad_local_boundary_3', 'bad_local_boundary_4',
            'bad_local_boundary_5', 'preview_each_boundary_offset', 'precise_clock_20',
            'precise_clock_00', 'precise_clock_na', 'clock_retry_preserves_related_records',
            'unchanged_legacy_overlap_editable', 'copy_requires_unambiguous_time',
            'clock_preview_requires_permission',
        ),
        'list-bulk': (
            'legacy_bulk_and_undo_still_match', 'named_zone_invalidates_pending_edit',
            'legacy_bulk_destination_still_matches', 'new_destination_zone_stales_review',
            'old_schedule_stamp_valid', 'venue_default_change_stales_review',
        ),
    },
    'hardening': {
        'time-calendar': (
            'clock_Europe_Vienna', 'clock_Europe_London', 'clock_America_New_York',
            'clock_Asia_Kathmandu', 'clock_UTC', 'zoned_start_20270327T190000Z',
            'zoned_start_20271030T180000Z', 'zoned_start_20270327', 'zoned_start_20270714T220000Z',
            'zoned_start_20270715T173001Z', 'named_zone_independent_of_site',
            'empty_zone_uses_manual_site_offset', 'missing_zone_uses_manual_site_offset',
            'explicit_zone_contract', 'named_zone_allowed_UTC', 'named_zone_allowed_Europe_Vienna',
            'named_zone_allowed_America_Argentina_Buenos_Aires', 'unsupported_zone_rejected',
            'invalid_stored_zone_does_not_use_site', 'proposed_clock_0', 'proposed_clock_1',
            'proposed_clock_2', 'proposed_clock_3', 'proposed_clock_4', 'proposed_clock_5',
            'proposed_clock_6', 'proposed_clock_7', 'proposed_clock_8', 'proposed_clock_9',
            'proposed_clock_10', 'historical_overlap_readable',
        ),
    },
}

INTERNATIONAL_TOUR_CHECKS = {
    'administration-workflows': {
        'entry-create': (
            'dates_venue_zone_transitions', 'dates_zone_correction', 'dates_zone_end_fold',
            'dates_zone_reject_invalid', 'dates_zone_mixed_review', 'dates_zone_rollback',
            'dates_zone_retry_exact', 'dates_zone_venue_recheck', 'dates_zone_site_recheck',
            'dates_zone_partial_gap', 'dates_zone_manual_site',
        ),
        'list-bulk': (
            'bulk_zone_keep_preview', 'bulk_zone_keep_on_move', 'bulk_zone_undo_venue',
            'bulk_zone_copy_preview', 'bulk_zone_resolved_write', 'bulk_zone_undo_later_edit',
            'bulk_zone_each_venue', 'bulk_zone_choose_site', 'bulk_zone_no_abbreviations',
            'bulk_zone_stale_site', 'bulk_zone_retry_one', 'bulk_zone_stale_destination',
            'bulk_zone_upgrade_form', 'bulk_zone_undo_stale_site',
            'move_zone_dst_dates', 'move_zone_boundary_previews', 'move_zone_exact_rows',
            'move_zone_exact_undo', 'move_zone_linked_stale_site', 'move_zone_independent_undo',
            'move_zone_linked_undo_site',
        ),
    },
    'csv-workflows': {
        'import-rows': (
            'csv_zone_header', 'csv_zone_encode_exact', 'csv_zone_width', 'csv_zone_identifiers',
            'csv_zone_preview', 'csv_zone_save_selected', 'csv_zone_report', 'csv_zone_conflict_existing',
            'csv_zone_site_changed', 'csv_zone_late_conflict', 'csv_zone_venue_unchanged', 'csv_zone_mapped',
            'csv_zone_mapped_exact', 'csv_zone_loss_count', 'csv_zone_prevent_loss', 'csv_zone_exported',
            'csv_zone_acknowledged_legacy', 'csv_zone_stale_warning',
        ),
    },
}

PUBLIC_TIMEZONE_CHECKS = {
    'hardening': {
        'time-calendar': (
            'day_today_local', 'day_upcoming_local', 'day_past_local', 'day_all_and_tickets',
            'day_limit_before_display', 'day_reverse_ties', 'day_menu_counts', 'day_visitor_period',
            'day_builder_before_limit', 'day_sidebar_limit', 'day_sidebar_groups', 'day_related',
            'day_sql_jul', 'day_sql_new_year', 'day_sql_new_york', 'day_sql_before_cutoff',
            'day_sql_cutoff', 'day_all_zones', 'label_Europe_Vienna', 'label_Europe_London',
            'label_America_New_York', 'label_Asia_Kathmandu', 'label_America_Argentina_Buenos_Aires',
            'label_UTC', 'label_site', 'label_both_offsets', 'label_unknown', 'label_midnight',
            'label_view_list', 'label_view_block', 'label_view_sidebar', 'label_view_related',
            'label_cancel_list', 'label_cancel_block', 'label_cancel_related', 'label_author_samples',
            'feed_day_sample', 'feed_day_counts', 'feed_day_filtered_cap', 'feed_day_ical_limit',
            'feed_day_single', 'feed_day_rss_limit', 'feed_day_order', 'feed_day_unlimited',
            'feed_clock_xml', 'feed_calendar_span', 'feed_schema_span', 'feed_rss_span',
            'feed_calendar_vienna', 'feed_schema_vienna', 'feed_rss_vienna', 'feed_calendar_london',
            'feed_schema_london', 'feed_rss_london', 'feed_calendar_newyork', 'feed_schema_newyork',
            'feed_rss_newyork', 'feed_calendar_midnight', 'feed_schema_midnight', 'feed_rss_midnight',
            'feed_calendar_dates', 'feed_schema_dates', 'feed_rss_dates', 'feed_rss_clock_label',
            'feed_rss_cancelled', 'feed_schema_cancelled',
        ),
        'calendar-identities': (
            'revision_venue_default', 'revision_venue_only', 'revision_undo_venue',
            'revision_initial', 'revision_equivalent', 'revision_zone', 'revision_move',
            'revision_cancel', 'revision_restore', 'revision_undo_move', 'revision_undo_zone',
            'revision_repeat', 'revision_route_identities', 'revision_tied_pages',
            'revision_page_boundaries', 'revision_tied_http', 'revision_tied_cancellations',
        ),
    },
}

# Independently encoded canonical export for the 24-field fixture, ordered newest first.
ZONE_CSV_SHA256 = '3aff676d4da52d8e2cd01d9c11d5268af149b95c8b11a05aaac3abf823d3d05b'

PUBLICATION_CHECKS = {
    'administration-workflows': {
        'entry-create': (
            'publication_multiple_confirm_blocked', 'publication_multiple_public',
            'publication_multiple_retry_blocked',
        ),
        'entry-controls': (
            'publication_primary_action', 'publication_default_private', 'publication_missing_ticket',
            'publication_rejects_fields', 'publication_no_access', 'publication_contributor_actions',
            'publication_cannot_force_live', 'publication_private_created', 'publication_private_article',
            'publication_private_labels', 'publication_refuses_escalation', 'publication_no_private_title',
            'publication_edit_draft', 'publication_rejects_stale_review', 'publication_rechecks_management',
            'publication_rechecks_publish', 'publication_invalid_save', 'publication_same_id',
            'publication_rejects_repeated_release', 'publication_live_actions', 'publication_no_downgrade',
            'publication_changed_directory', 'publication_post_cleanup_draft_only',
            'publication_failed_write_private', 'publication_retry_keeps_article',
            'publication_keeps_existing_post', 'publication_post_cleanup_public',
            'publication_preview_live', 'publication_rechecks_after_article', 'publication_cancel_keeps_live',
            'publication_cannot_edit_live', 'publication_explicit_post_show',
            'publication_rejects_duplicate_show', 'publication_explicit_post_now',
            'publication_rejects_duplicate_now', 'publication_custom_manager', 'publication_custom_publisher',
        ),
        'settings-save': (
            'private_entry_keeps_published_defaults',
        ),
        'list-bulk': (
            'publication_bulk_retry_denied', 'publication_edit_confirm_rechecks_access',
            'publication_edit_preserves_publication', 'publication_edit_undo_rechecks_access',
            'publication_edit_authorized_restore', 'publication_edit_draft_only',
            'publication_edit_draft_was_published', 'publication_edit_stale_for_publisher',
            'publication_move_confirm_rechecks_access', 'publication_move_preserves_publication',
            'publication_move_undo_rechecks_access', 'publication_move_authorized_restore',
            'publication_move_draft_only', 'publication_move_draft_was_published',
            'publication_move_stale_for_publisher',
        ),
    },
    'hardening': {
        'public-inputs': (
            'publication_empty_label', 'publication_linked_draft', 'publication_limit_and_menu',
            'publication_directory_artist', 'publication_directory_venue', 'publication_directory_tour',
            'publication_public_directories',
            'publication_hidden_related', 'publication_empty_upcoming', 'publication_names_artist',
            'publication_private_artist', 'publication_names_tour', 'publication_private_tour',
            'publication_names_venue', 'publication_private_venue', 'publication_sidebar_0',
            'publication_sidebar_1', 'publication_calendar_direct', 'publication_feed_limit',
            'publication_history_cap', 'publication_calendar_total', 'publication_appears_once',
            'publication_visible_listing', 'publication_visible_related', 'publication_released_label',
            'publication_unchanged_control',
        ),
        'permissions-dates': (
            'publication_standalone_artist', 'publication_private_edit_artist',
            'publication_standalone_venue', 'publication_private_edit_venue', 'publication_standalone_tour',
            'publication_private_edit_tour', 'publication_protects_public_directory',
            'publication_trash_draft', 'publication_restore_draft', 'publication_trash_public_review',
            'publication_shared_artist', 'publication_shared_venue', 'publication_shared_tour',
            'publication_forbidden_tour_trash', 'publication_forbidden_reorder', 'publication_forbidden_move',
            'publication_protected_list', 'publication_refuses_mixed_trash',
            'publication_trash_rechecks_access', 'publication_undo_rechecks_access',
            'publication_undo_restores_public_cancelled', 'publication_preupgrade_public_undo',
            'publication_undo_rejects_changed_visibility',
        ),
        'import-preview': (
            'publication_import_rechecks_access', 'publication_direct_import_blocked',
            'publication_import_public',
        ),
    },
    'csv-workflows': {
        'export-filters': (
            'publication_export_excludes_drafts',
        ),
        'conversion-confirm': (
            'publication_conversion_rechecks_authority',
        ),
        'conversion-retry': (
            'publication_conversion_rechecks_authority', 'publication_conversion_private',
            'publication_conversion_retry_blocked',
        ),
    },
}

DRAFT_MANAGEMENT_CHECKS = {
    'administration-workflows': {
        'entry-controls': (
            'copy_private_form', 'copy_intent_bound', 'copy_correction_keeps_intent',
            'copy_detached_once', 'copy_manager_can_prepare',
        ),
        'list-navigation': (
            'publication_intersection', 'publication_invalid_closed', 'publication_selection_pages',
            'draft_preview_exact', 'draft_preview_isolated', 'draft_preview_denies_other',
            'draft_preview_denies_visitor', 'draft_preview_post_only', 'draft_preview_empty',
        ),
        'list-bulk': (
            'publish_manager_denied', 'publish_selection_page', 'publish_exact_pages',
            'publish_excludes_ineligible', 'publish_access_rechecked', 'publish_closed_payload',
            'publish_review_owner', 'publish_atomic_report', 'publish_report_saved',
            'publish_only_reviewed', 'publish_consumed_once', 'publish_retry_access',
            'publish_retry_fixed', 'publish_retry_once', 'publish_review_details',
            'publish_private_history', 'publish_report_details', 'publish_no_eligible',
            'publish_cancel', 'publish_date_change', 'publish_shared_change',
            'publish_site_zone_change', 'publish_changed_failure', 'publish_expired_review',
            'publish_cleanup_review', 'publish_expired_report', 'publish_cleanup_report',
            'publish_erasure',
        ),
    },
    'hardening': {
        'import-preview': (
            'csv_mapped_draft_intent', 'csv_profile_no_elevation', 'csv_paged_draft_intent',
            'legacy_pending_review_confirms_without_new_fields', 'csv_private_default',
            'csv_private_mode_locked', 'csv_private_manager', 'csv_private_names_staged',
            'csv_private_replay', 'csv_private_no_elevation',
        ),
    },
    'csv-workflows': {
        'import-retry': ('csv_retry_stays_private',),
        'export-filters': ('csv_excluded_drafts', 'csv_excluded_drafts_filtered', 'csv_excluded_drafts_ajax'),
    },
}

ANNOUNCEMENT_CHECKS = {
    'administration-workflows': {
        'list-bulk': (
            'announcement_cutoff_s', 'announcement_cutoff_past_s',
            'announcement_cutoff_booking', 'announcement_legacy_country',
            'announcement_effective_filter', 'announcement_effective_permissions',
            'announcement_export_cutoff', 'announcement_vienna_clock',
            'announcement_clock_validation', 'announcement_wall_gap',
            'announcement_wall_fold', 'announcement_occurrence_0',
            'announcement_occurrence_1', 'announcement_half_hour_fold',
            'announcement_fixed_site_zone', 'announcement_publisher_only',
            'announcement_exact_selection', 'announcement_correct_without_reselection',
            'announcement_eligibility', 'announcement_closed_confirmation',
            'announcement_private_review', 'announcement_correct_review',
            'announcement_abandon_review', 'announcement_stale_selection',
            'announcement_rollback_members', 'announcement_rollback_result',
            'announcement_committed', 'announcement_durable_group',
            'announcement_only_intended_members', 'announcement_concurrent_schedule',
            'announcement_pending_visibility', 'announcement_manage_requires_access',
            'announcement_shared_pending', 'announcement_later_only',
            'announcement_postpone_rollback', 'announcement_postpone_atomic',
            'announcement_prior_revision_rejected', 'announcement_cancel_private',
            'announcement_cancel_status_unchanged', 'announcement_stale_after_cancel',
            'announcement_blocks_immediate', 'announcement_blocks_old_publish',
            'announcement_guard_entry_trash', 'announcement_blocks_shared_artist',
            'announcement_blocks_shared_venue', 'announcement_blocks_shared_tour',
            'announcement_blocks_conversion', 'announcement_edit_target_bound',
            'announcement_edit_clock_bound', 'announcement_edit_compares',
            'announcement_changed_target_rejected', 'announcement_edit_rollback',
            'announcement_edit_confirm', 'announcement_reviewed_venue_only',
            'announcement_old_undo_after_cancellation', 'announcement_expired_decision_rejected',
            'announcement_unexpected_member', 'announcement_deadline_during_write',
        ),
    },
    'hardening': {
        'uninstall': ('announcements_retained_by_default', 'announcements_owned_cleanup'),
        'permanent-delete': ('announcement_purge_rollback', 'announcement_purge_membership'),
    },
}

ADMIN_CHECKS = {
    'scheduled_announcements': ANNOUNCEMENT_CHECKS,
    'draft_management': DRAFT_MANAGEMENT_CHECKS,
    'publication': PUBLICATION_CHECKS,
    'bulk_editing': BULK_CHECKS,
    'multiple_date_scheduling': SCHEDULE_CHECKS,
    'rescheduling': RESCHEDULING_CHECKS,
    'timezones': TIMEZONE_CHECKS,
    'international_tours': INTERNATIONAL_TOUR_CHECKS,
    'public_timezones': PUBLIC_TIMEZONE_CHECKS,
}


def admin_evidence(workflow, scenario, cases):
    evidence = {}
    for case, checks in ADMIN_CHECKS[workflow][scenario].items():
        matches = [item['checks'] for item in cases if item['case'] == case]
        require(len(matches) == 1 and all(matches[0].get(key) is True for key in checks),
                'missing ' + workflow.replace('_', ' ') + ' checks in ' + case)
        evidence[case] = len(checks)
    return evidence


def command(args, **kwargs):
    return sp.check_output(args, cwd=ROOT, text=True, **kwargs).strip()


def inventory():
    """The first 101 names match the 2.4.5 inventory, including old CI pins."""
    jobs = {}

    def add(name, *args):
        require(name not in jobs, 'duplicate ' + name)
        jobs[name] = args

    def cell(wp, branch, scenario, case='', position=''):
        suffix = '-' + case if case and case != 'all' else ''
        add(f'{wp}-{branch}-{scenario}' + suffix + ('-' + position if position else ''),
            'cell', wp, branch, scenario, case, position)

    for branch in PHP:
        add('lint-' + branch, 'lint', branch)
    cell('7.1.3', '8.3', 'hardening', 'archive-bench')
    cell('7.1.5', '8.3', 'public-publishing', 'ical-query-evidence')
    for scenario in ('hardening', 'full-workflows', 'csv-workflows', 'administration-workflows',
                     'public-publishing', 'upgrade-preservation', 'admin-menu', 'activation-menu', 'csv-roundtrip'):
        case = '' if scenario in ('full-workflows', 'admin-menu', 'activation-menu', 'csv-roundtrip') else 'all'
        for wp in FLOOR.values():
            for branch in PHP:
                cell(wp, branch, scenario, case)
        if scenario in ('hardening', 'full-workflows'):
            for wp in ('7.1.3', '7.0.7'):
                for branch in PHP[:-1]:
                    cell(wp, branch, scenario, case)
        elif case:
            cell('7.1.3', '8.3', scenario, case)
    for position in ('before', 'after'):
        cell('7.1.5', '8.3', 'admin-menu', position=position)
    for target, path in [('plugin', 'gigpress/gigpress.php'), ('fixture', 'tests/compat/fixtures/php-floor-plugin.php')]:
        add('floor-' + target, *RUN, 'runtime-floor', '--' + target, path, '--wp-lines', '7.0,7.1',
            '--supported-php', '8.3', '--diagnostic-php', '8.2')
    for case in ('permanent', 'csv', 'all'):
        add('browser-' + case, 'smoke', case)
    require(len(jobs) == BASELINE['local_jobs'] == 101, 'incomplete 2.4.5 baseline')
    for wp in ('7.0.7', '7.1.3'):
        cell(wp, '8.6', 'hardening', 'all')
        cell(wp, '8.6', 'full-workflows')
    for script in ('gigpress-admin.js', 'gigpress.js'):
        add(script, 'node', '--check', 'scripts/' + script)
    for check in ('self-test', 'browser-contract-test', 'browser-cleanup-contract-test',
                  'public-contract-test', 'administration-contract-test'):
        add(check, *RUN, check)
    add('metadata', *RUN, 'metadata', '--expect-wp-min', '7.0', '--expect-php-min', '8.3',
        '--allow-tested-up-to-from', 'readme.txt')
    add('menu-contract', *RUN, 'menu-contract', '--wp', '7.1.2', '--php', '8.3', '--cases',
        'preferred,index-zero,missing,duplicate,empty,single,order-conflict,no-global-mutation')
    add('diagnostics', 'diagnostics')
    for wp, branch in UPGRADES:
        cell(wp, branch, 'public-publishing', 'ical-all-contract')
        add('upgrade-' + wp, 'upgrade', wp, branch)
    for branch in PHP:
        add('updater-' + branch, 'updater', branch)
    for kind in INSTALLED_BROWSERS:
        for wp in FLOOR.values():
            add(kind + '-' + wp, kind, wp, '8.3')
    add('calendar-builder', 'calendar')
    add('spreadsheet-roundtrip', 'spreadsheet')
    return jobs


def resolve(work, cached):
    pins = {}
    tags = {p: f'wordpress:php{p}-apache' for p in ('8.2',) + PHP}
    tags.update(db='mariadb:11.4.5', menu='wordpress:7.1.2-php8.3-apache')
    for key, tag in tags.items():
        if not cached:
            sp.run(['docker', 'pull', tag], check=True)
        image = command(['docker', 'image', 'inspect', '--format', '{{.Id}}', tag])
        require(re.fullmatch('sha256:[a-f0-9]{64}', image), 'bad image ' + tag)
        pins[key] = dict(tag=tag, image=image)
        if key != 'db':
            version = command(['docker', 'run', '--rm', '--network', 'none', image, 'php', '-r', 'echo PHP_VERSION;'])
            require(version.startswith(('8.3' if key == 'menu' else key) + '.'), tag)
            pins[key]['php'] = version
    for name, checksum in BASELINE['wordpress_archives_sha256'].items():
        if cached:
            shutil.copyfile(cached / name, work / name)
        else:
            sp.run(['curl', '-fsSL', '--retry', '3', 'https://wordpress.org/' + name,
                    '-o', work / name], check=True)
        require(digest(work / name) == checksum, 'WordPress checksum ' + name)
    return pins


def check_runtime(data, wp, pin, commit):
    require(data['status'] == 'PASS' and data['source_revision'] == commit and
            data['image_id'] == pin['image'] and data['php_version'] == pin['php'] and
            data['wordpress_version'] == wp and not data.get('plugin_errors') and
            not data.get('fatal') and not data.get('menu_warnings'), 'runtime mismatch')


def execute(args, env, pins, commit, log):
    def run(*cmd):
        return command(cmd, env=env, stderr=log)

    kind, *params = args
    if kind == 'cell':
        wp, branch, scenario, case, position = params
        pin = pins[branch]
        cmd = RUN + ['cell', '--wp', wp, '--php', branch, '--image-id', pin['image'], '--scenario', scenario]
        if case:
            cmd += ['--case', case]
        if position:
            cmd += ['--conflict-fixture', 'tests/compat/fixtures/menu-conflict-plugin.php',
                    '--conflict-mode', 'order-only', '--conflict-position', position]
        data = json.loads(run(*cmd))
        check_runtime(data, wp, pin, commit)
        row = dict(wordpress=wp, php=pin['php'])
        if case == 'all' and scenario in BUILDER_CHECKS:
            checks = BUILDER_CHECKS[scenario]
            cases = data[scenario.replace('-', '_')]['cases']
            require(any(all(c['checks'].get(key) is True for key in checks) for c in cases),
                    'missing listing builder checks in ' + scenario)
            row['builder_assertions'] = len(checks)
        if case == 'all':
            for workflow, required in ADMIN_CHECKS.items():
                if scenario in required:
                    row[workflow] = admin_evidence(workflow, scenario, data[scenario.replace('-', '_')]['cases'])
        if scenario == 'public-publishing' and case in ('all', 'ical-all-contract'):
            result = data['public_publishing']
            if case == 'all':
                cases = {c['case']: c for c in result['cases']}
                listing = cases['layout-main']['checks']
                overrides = cases['override-priority']['checks']
                require(all(listing.get(key) is True for key in LISTING_CHECKS)
                        and all(overrides.get(key) is True for key in OVERRIDE_CHECKS),
                        'missing public listing or template checks')
                row['listing_assertions'] = len(LISTING_CHECKS) + len(OVERRIDE_CHECKS)
                require(all(listing.get(key) is True for key in BLOCK_CHECKS)
                        and all(overrides.get(key) is True for key in BLOCK_OVERRIDES),
                        'missing native block or template checks')
                row['block_assertions'] = len(BLOCK_CHECKS) + len(BLOCK_OVERRIDES)
                require(all(listing.get(key) is True for key in VISITOR_CHECKS)
                        and all(overrides.get(key) is True for key in VISITOR_OVERRIDES),
                        'missing visitor filter or template checks')
                row['visitor_assertions'] = len(VISITOR_CHECKS) + len(VISITOR_OVERRIDES)
                result = cases['ical-all-contract']
            require(all(result['checks'].get(check) is True for check in (
                'filtered_selection_does_not_change_show_or_settings', 'filtered_multi_exact_once',
                'filtered_multi_cap_spans_tied_pages', 'filtered_multi_shortcode_canonical')),
                'missing multi-selection calendar checks')
            if case != 'all':
                proof = result['evidence']
                require(len(proof['expected_ids']) == 217 and proof['read_ids'] == [proof['expected_ids']] * 5,
                        'first reads disagree')
        if scenario == 'administration-workflows':
            require(any(all(c['checks'].get(check) is True for check in (
                        'calendar_get_preserves_filter_selection', 'calendar_multi_parity_limited',
                        'calendar_multi_parity_unlimited', 'calendar_preset_user_isolation',
                        'calendar_preset_reopens', 'calendar_preset_deletes_last_key'))
                        for c in data['administration_workflows']['cases']),
                    'missing calendar builder or preset checks')
        core = (data.get('http_csv_workflow') or {}).get('core_deprecations')
        if core:
            row['core_deprecations'] = core
        if scenario == 'public-publishing' and case in ('all', 'ical-all-contract'):
            row['calendar_assertions'] = result['assertion_count']
        return row
    if kind == 'smoke':
        rows = run(*RUN, 'browser-fixture', '--action', 'smoke', '--wp', '7.1.2',
                   '--php', '8.3', '--case', *params).splitlines()
        data = json.loads(rows[0])
        check_runtime(data, '7.1.2', pins['8.3'], commit)
        require(json.loads(rows[-1])['cleanup'] == 'PASS', 'cleanup failed')
        return dict(assertions=data['assertion_count'])
    if kind in ('lint', 'updater'):
        pin = pins[params[0]]
        docker = ['docker', 'run', '--rm', '--network', 'none', '-v', str(ROOT) + ':/workspace:ro',
                  '-w', '/workspace', pin['image']]
        if kind == 'lint':
            files = command(['git', 'ls-files', '-z', '*.php']).strip('\0').split('\0')
            output = run(*docker, 'sh', '-ec', 'for f do php -l "$f"; done', 'lint', *files)
            require(output.count('No syntax errors detected') == len(files) and
                    'Warning:' not in output and 'Deprecated:' not in output, 'lint failed')
            mapping = run(*docker, 'php', '-d', 'error_reporting=-1', 'tests/compat/csv-mapping.php')
            match = re.fullmatch(r'PASS ([1-9][0-9]*) custom CSV checks', mapping)
            require(match, 'custom CSV checks failed')
            return dict(files=len(files), mapping_assertions=int(match.group(1)))
        result = json.loads(run(*docker, 'php', 'tests/compat/updates/contracts.php'))
        require(result['status'] == 'PASS' and result['php'] == pin['php'] and result['count'] > 0, 'updater')
        return dict(assertions=result['count'])
    if kind == 'diagnostics':
        run(sys.executable, 'tools/release/diagnostics.py', env['COMPAT_CORE_DIR'], pins['8.6']['image'])
    elif kind in INSTALLED_BROWSERS:
        wp, branch = params
        target = env['GIGPRESS_TARGET']
        evidence = {}
        if target:
            folder = Path(env['GIGPRESS_CANDIDATE_DIR'])
            archive, manifest = release.assets(target)
            data = release.verify_pair(folder, target)
            with ZipFile(folder / archive) as package:
                package.extractall(Path(env['COMPAT_RESULT_DIR']) / 'installed')
            evidence.update(sha256=data['sha256'], manifest_sha256=digest(folder / manifest))
        start = run(*RUN, 'browser-fixture', '--action', 'start', '--case', kind, '--wp', wp, '--php', branch)
        session = json.loads(start)['session']
        try:
            site = json.loads(Path(session).read_text())
            require(site['wp'] == wp and site['php'] == branch and site['image_id'] == pins[branch]['image']
                    and site['source_revision'] == commit, kind + ' browser runtime mismatch')
            if kind == 'visitor':
                # The public workflow changes show data. Exercise the original admin list first.
                result = run('node', 'tests/compat/show-management.cjs', session)
                require(result == 'PASS: Shows search, filters, cross-page selection, row return '
                        'and reviewed Trash with and without scripts', 'installed Shows browser checks')
                evidence['show_management_browser'] = True
                result = run('node', 'tests/compat/bulk-editing.cjs', session)
                require(result == 'PASS: bulk edit review, correction, cancellation, private history '
                        'and Undo with and without scripts', 'installed bulk editing browser checks')
                evidence['bulk_editing_browser'] = True
            script, expected = INSTALLED_BROWSERS[kind]
            output = run('node', 'tests/compat/' + script, session)
            if kind == 'publication':
                proof = json.loads(output)
                ticket = proof.pop('ticketTour', None)
                validate_tickets(ticket, wp, commit, target, evidence.get('sha256'), evidence.get('manifest_sha256'))
                evidence['ticket_tour'] = ticket
                validate_publication(proof, wp, commit, target, evidence.get('sha256'), evidence.get('manifest_sha256'))
                evidence['publication_tour'] = proof
            else:
                require(output == expected, kind + ' browser checks')
            if kind == 'visitor':
                # Create the independent shows after the public count checks, then move them on the same site.
                result = run('node', 'tests/compat/multiple-date-scheduling.cjs', session)
                require(result == 'PASS: independent twelve-date tour, overrides, conflicts and history '
                        'with and without scripts', 'installed multiple date scheduling browser checks')
                evidence['multiple_date_scheduling_browser'] = True
                result = run('node', 'tests/compat/rescheduling.cjs', session)
                require(result == 'PASS: twelve-show rescheduling, Undo, published listings and repeated calendar '
                        'refreshes with and without scripts', 'installed rescheduling browser checks')
                evidence['rescheduling_browser'] = True
                result = run('node', 'tests/compat/timezones.cjs', session)
                require(result == 'PASS: venue defaults, show timezones, local clock preview and recovery '
                        'with and without scripts', 'installed timezone browser checks')
                evidence['timezones_browser'] = True
                result = run('node', 'tests/compat/international-tours.cjs', session)
                require(result == 'PASS: international tour scheduling, zone changes, moves, Undo and CSV '
                        'with and without scripts', 'installed international tour browser checks')
                evidence['international_tours_browser'] = True
                result = run('node', 'tests/compat/public-timezones.cjs', session)
                require(result == 'PASS: public show clocks, statuses and keyboard calendar downloads '
                        'in four views with and without scripts', 'installed public timezone browser checks')
                evidence['public_timezones_browser'] = True
                result = run('node', 'tests/compat/publication.cjs', session)
                require(result.splitlines() == [
                    'PASS: shared drafts, public visibility, independent posts, cancellation and Undo with and without scripts',
                    'PASS: private copies, preview, publication, CSV correction and filtered exports with and without scripts',
                ], 'installed publication and draft management browser checks')
                evidence['publication_browser'] = True
                evidence['draft_management_browser'] = True
                # Run clock-controlled fixtures last on the disposable site.
                result = run('node', 'tests/compat/announcements.cjs', session)
                require(result.splitlines() == [
                    'PASS: scheduled announcement review, changes, postponement and cancellation with and without scripts',
                    'PASS: 30 international dates, fresh origin boundary, paged feeds and independent controls with WP-Cron disabled',
                ], 'installed scheduled announcements browser checks')
                evidence['scheduled_announcements_browser'] = True
                result = run('node', 'tests/compat/sales.cjs', session)
                require(result.splitlines() == ['PASS ticket sale windows with and without JavaScript'],
                        'installed ticket sale browser checks')
                evidence['ticket_sales_browser'] = True
                result = run('node', 'tests/compat/presales.cjs', session)
                require(result == 'PASS presales, private timeline and reviewed tour sales with and without JavaScript',
                        'installed presale and tour sale browser checks')
                evidence['presales_browser'] = True
                result = run('node', 'tests/compat/public-tickets.cjs', session)
                require(result == 'PASS public tickets, live boundaries, feeds and three transfer paths',
                        'installed public ticket experience')
                evidence['public_tickets_browser'] = True
        finally:
            stop = json.loads(run(*RUN, 'browser-fixture', '--action', 'stop', '--session', session))
            require(stop['cleanup'] == 'PASS', kind + ' fixture cleanup failed')
        evidence[kind + '_browser'] = True
        return dict(wordpress=wp, php=pins[branch]['php'], **evidence)
    elif kind == 'calendar':
        start = run(*RUN, 'browser-fixture', '--action', 'start', '--wp', '7.1.5', '--php', '8.3')
        session = json.loads(start)['session']
        try:
            listing = run('node', 'tests/compat/public-listings.cjs', session)
            require('PASS: public listing counts, keyboard navigation, reset and selection calendar' in listing,
                    'public listing browser checks')
            result = run('node', 'tests/compat/calendar-builder.cjs', session)
            require('PASS: calendar builder private presets, multi-selection previews' in result, 'calendar builder')
            builder = run('node', 'tests/compat/listing-builder.cjs', session)
            require('PASS: listing builder editor access, native and live previews, keyboard selection, '
                    'public shortcode parity and private presets' in builder, 'listing builder')
        finally:
            run(*RUN, 'browser-fixture', '--action', 'stop', '--session', session)
        return dict(listing_browser=True, builder_browser=True)
    elif kind == 'spreadsheet':
        return dict(csv=json.loads(run(sys.executable, '-B', 'tools/release/spreadsheet.py')))
    elif kind == 'upgrade':
        wp, branch = params
        env['UPDATES_IMAGE'] = pins[branch]['image']
        rows = [json.loads(line) for line in run('bash', 'tests/compat/updates/run.sh', wp, branch, 'both').splitlines()]
        return dict(sites=rows)
    else:
        run(*args)
    return {}


TOUR_HISTORY = (
    ('baseline', 0), ('upgrade', 0), ('defaults', 0), ('zoned', 9), ('transfer', 0), ('edit', 1),
    ('editUndo', 1), ('move', 3), ('moveUndo', 3), ('cancel', 1), ('cancelUndo', 1),
)
TOUR_CSV_2027 = '6cc6de4c4c4ab05b12dcace9c2f0995fd45c3c84468ce2c3ff8d1429b46f656e'


# Friday, July 2, 2027, 10:00 in Vienna. The fixture clock advances during a paged request.
ANNOUNCEMENT_UTC = 1814515200
PUBLICATION_STAGES = (
    ('baseline', -172800, 1, 3), ('draft', -172800, 1, 6), ('edited', -172800, 1, 6),
    ('pending', -172800, 1, 6), ('old', -86400, 1, 6), ('before', -1, 1, 33),
    ('due', 0, 31, 33), ('after', 705600, 31, 6), ('move', 705600, 31, 6), ('cancel', 705600, 31, 6),
)


# July 10 UTC. Columns after the time are presales, general, in a gap, cancelled,
# sold out and revised events. The opening cohorts contain 19, 5 and 4 eligible dates
# before the second cancellation and sell-out. The control show has no sale.
TICKET_STAGES = (
    ('scheduled', '12:00:00', 0, 0, 0, 1, 1, 0),
    ('advance', '12:00:00', 0, 0, 0, 1, 1, 1),
    ('early-before', '14:59:59', 0, 0, 0, 1, 1, 0),
    ('early', '15:00:00', 1, 0, 0, 1, 1, 1),
    ('original-before', '15:59:59', 1, 0, 0, 1, 1, 0),
    ('original', '16:00:00', 19, 0, 0, 1, 1, 18),
    ('postpone', '16:00:00', 18, 0, 0, 1, 1, 1),
    ('move', '16:00:00', 18, 0, 0, 1, 1, 1),
    ('sell-out', '16:00:00', 17, 0, 0, 1, 2, 1),
    ('cancel', '16:00:00', 16, 0, 0, 2, 2, 1),
    ('delayed-before', '16:29:59', 16, 0, 0, 2, 2, 0),
    ('delayed', '16:30:00', 17, 0, 0, 2, 2, 1),
    ('london-before', '16:59:59', 17, 0, 0, 2, 2, 0),
    ('london', '17:00:00', 22, 0, 0, 2, 2, 5),
    ('new-york-before', '21:59:59', 22, 0, 0, 2, 2, 0),
    ('new-york', '22:00:00', 26, 0, 0, 2, 2, 4),
    ('gap-before', '22:29:59', 26, 0, 0, 2, 2, 0),
    ('gap', '22:30:00', 12, 0, 14, 2, 2, 14),
    ('general-before', '22:59:59', 12, 0, 14, 2, 2, 0),
    ('general', '23:00:00', 0, 26, 0, 2, 2, 26),
    ('close-before', '23:29:59', 0, 26, 0, 2, 2, 0),
    ('close', '23:30:00', 0, 0, 0, 2, 2, 26),
)


def ticket_expectation(wp, commit, target, checksum, manifest_checksum):
    history = []
    for stage, clock, pre, general, gap, cancelled, soldout, changes in TICKET_STAGES:
        instant = datetime.fromisoformat('2027-07-10T' + clock + '+00:00')
        history.append(dict(stage=stage, clock=int(instant.timestamp()), presale=pre, general=general,
                            gap=gap, cancelled=cancelled, soldout=soldout, changes=changes, downloads=30))
    expected = dict(wordpress=wp, commit=commit, target=target, shows=30, cronDisabled=True, history=history)
    if target:
        expected.update(sha256=checksum, manifest_sha256=manifest_checksum)
    return expected


def validate_tickets(proof, wp, commit, target, checksum, manifest_checksum):
    expected = ticket_expectation(wp, commit, target, checksum, manifest_checksum)
    require(json.dumps(proof, sort_keys=True) == json.dumps(expected, sort_keys=True),
            'incomplete installed ticket journey for ' + wp)


def validate_publication(proof, wp, commit, target, checksum, manifest_checksum):
    history = [dict(stage=stage, clock=ANNOUNCEMENT_UTC + offset, shows=shows, downloads=downloads,
                    changes=int(stage in ('move', 'cancel')), cancelled=int(stage == 'cancel'))
               for stage, offset, shows, downloads in PUBLICATION_STAGES]
    expected = dict(wordpress=wp, commit=commit, target=target, imported=30, previewed=30, scheduled=30,
                    deadline=ANNOUNCEMENT_UTC, history=history)
    if target:
        expected.update(sha256=checksum, manifest_sha256=manifest_checksum)
    require(json.dumps(proof, sort_keys=True) == json.dumps(expected, sort_keys=True),
            'incomplete installed publication journey for ' + wp)


def validate_calendar_upgrade(sites, source, target, wp, php, checksum, manifest_checksum):
    counts = dict(upcoming=26, all=26, stable=26, filtered=26, distinct=78, reads=24)
    require(isinstance(sites, list) and all(isinstance(s, dict) for s in sites)
            and [s.get('mode') for s in sites] == ['single', 'network'], 'missing site')
    for site in sites:
        routes = site.get('subscriptionRoutes')
        require(routes == counts and all(type(value) is int for value in routes.values()),
                'missing calendar route comparisons')
    tour = sites[0].get('tour')
    require(isinstance(tour, dict) and 'tour' not in sites[1], 'expected one installed tour on the single site')
    year, transfer = tour.get('year'), tour.get('transfer')
    # The fixture advances to the next matching spring and autumn transition weekends.
    require(type(year) is int and 2027 <= year <= 9999 and date(year, 3, 14).weekday() == 6, 'invalid tour year')
    require(isinstance(transfer, dict) and isinstance(transfer.get('sha256'), str)
            and re.fullmatch('[a-f0-9]{64}', transfer['sha256']), 'invalid tour transfer')
    if year == 2027:
        require(transfer['sha256'] == TOUR_CSV_2027, 'unexpected tour CSV')
    expected = dict(source=source, target=target, wordpress=wp, php=php, year=year, shows=12,
                    sha256=checksum, manifest_sha256=manifest_checksum,
                    history=[dict(stage=s, changes=n, cancelled=int(s == 'cancel')) for s, n in TOUR_HISTORY],
                    transfer=dict(columns=24, existing=12, imported=12, reexported=True, sha256=transfer['sha256']))
    # Comparing dictionaries alone treats True, 1 and 1.0 as interchangeable.
    require(json.dumps(tour, sort_keys=True) == json.dumps(expected, sort_keys=True), 'incomplete installed tour')
    return year, transfer['sha256']


def validate(report, commit, checksum, manifest_checksum, *, rehearsal=None):
    expected = inventory()
    pin = release.baseline()
    target = rehearsal or release.version()
    release.check_target(target)
    require(report['purpose'] == ('rehearsal' if rehearsal else 'release'), 'wrong report purpose')
    require(report['version'] == target and report['builds'] == 2 and report['baseline'] == pin
            and report['manifest_sha256'] == manifest_checksum, 'unexpected release metadata')
    require(report['commit'] == commit and report['sha256'] == checksum and report['status'] == 'PASS',
            'unapproved candidate or failed matrix')
    require(report['expected'] == list(expected) and report['archives'] == BASELINE['wordpress_archives_sha256'],
            'unexpected inventory or core archive')
    require(not report['missing'] and not report['failed'], 'incomplete results')
    rows = report['results']
    require(sorted(r['name'] for r in rows) == sorted(expected), 'missing, extra or duplicate jobs')
    pins = report['pins']
    require(set(pins) == {'menu', 'db', '8.2', *PHP} and
            all(re.fullmatch('sha256:[a-f0-9]{64}', pin['image']) for pin in pins.values()),
            'missing runtime pins')
    tours = set()
    for row in rows:
        require(row['status'] == 'PASS' and row['commit'] == commit, 'failed or stale ' + row['name'])
        kind, *params = expected[row['name']]
        if kind == 'lint':
            require(row.get('mapping_assertions', 0) > 0, 'missing custom CSV checks')
        if kind in INSTALLED_BROWSERS:
            wp, branch = params
            if kind == 'visitor':
                require(row.get('public_tickets_browser') is True, 'missing installed visitor public ticket experience')
                require(row.get('presales_browser') is True, 'missing installed visitor presale evidence')
                require(row.get('ticket_sales_browser') is True, 'missing installed visitor ticket sale evidence')
                require(row.get('show_management_browser') is True, 'missing installed Shows browser evidence')
                for workflow in ADMIN_CHECKS:
                    require(row.get(workflow + '_browser') is True,
                            'missing installed ' + workflow.replace('_', ' ') + ' browser evidence')
            if kind == 'publication':
                validate_tickets(row.get('ticket_tour'), wp, commit, target, checksum, manifest_checksum)
                validate_publication(row.get('publication_tour'), wp, commit, target, checksum, manifest_checksum)
            require(row.get(kind + '_browser') is True and row.get('wordpress') == wp
                    and row.get('php') == pins[branch]['php'] and row.get('sha256') == checksum
                    and row.get('manifest_sha256') == manifest_checksum, 'missing installed ' + kind + ' evidence')
        if kind == 'calendar':
            require(row.get('listing_browser') is True, 'missing public listing browser evidence')
            require(row.get('builder_browser') is True, 'missing listing builder browser evidence')
        if kind == 'cell' and params[3] == 'all' and params[2] in BUILDER_CHECKS:
            require(row.get('builder_assertions') == len(BUILDER_CHECKS[params[2]]), 'missing listing builder evidence')
        if kind == 'cell' and params[3] == 'all':
            for workflow, required in ADMIN_CHECKS.items():
                if params[2] not in required:
                    continue
                counts = {case: len(keys) for case, keys in required[params[2]].items()}
                observed = row.get(workflow)
                require(observed == counts and all(type(value) is int for value in observed.values()),
                        'missing ' + workflow.replace('_', ' ') + ' evidence')
        if kind == 'cell' and params[2:4] == ['public-publishing', 'all']:
            require(row.get('listing_assertions') == len(LISTING_CHECKS) + len(OVERRIDE_CHECKS),
                    'missing public listing evidence')
            require(row.get('block_assertions') == len(BLOCK_CHECKS) + len(BLOCK_OVERRIDES),
                    'missing native block evidence')
            require(row.get('visitor_assertions') == len(VISITOR_CHECKS) + len(VISITOR_OVERRIDES),
                    'missing visitor filter evidence')
        if kind == 'spreadsheet':
            csv = row['csv']
            require(csv['sites'] == 3 and csv['fields'] == 23 and csv['formulas'] == 0
                    and csv.get('selection_rows') == 5000 and csv.get('mapped_sha256') == csv['sha256']
                    and csv['sha256'] == BASELINE['csv_confirmation']['reexport_sha256'],
                    'spreadsheet evidence mismatch')
            zones = csv.get('timezones')
            counts = dict(sites=2, fields=24, formulas=0, imported=4, rejected=2, conflicts=1, unselected=1)
            require(isinstance(zones, dict)
                    and all(type(zones.get(k)) is int and zones[k] == v for k, v in counts.items())
                    and zones.get('sha256') == zones.get('reexport_sha256') == ZONE_CSV_SHA256,
                    'missing timezone spreadsheet evidence')
        if kind in ('cell', 'upgrade'):
            wp, branch = params[:2]
            php = report['pins'][branch]['php']
            require(php.startswith(branch + '.'), 'wrong PHP')
            if kind == 'cell':
                require(row['wordpress'] == wp and row['php'] == php, 'wrong runtime')
            else:
                tours.add(validate_calendar_upgrade(row.get('sites'), pin['version'], target, wp, php,
                                                    checksum, manifest_checksum))
                for site in row['sites']:
                    tickets = dict(source=pin['version'], checked=3, legacy=1, draft=1, scheduled=1)
                    require(json.dumps(site.get('ticketRecovery'), sort_keys=True) == json.dumps(tickets, sort_keys=True),
                            'missing ticket recovery checks')
                    recovery = dict(source=pin['version'], published=26, private=2, reads=8)
                    require(json.dumps(site.get('reviewRecovery'), sort_keys=True) == json.dumps(recovery, sort_keys=True),
                            'missing post-review publication checks')
                    require(site['status'] == 'PASS' and site['wordpress'] == wp and site['php'] == php
                            and site['sha256'] == checksum and site['preserved'] is True
                            and site['baseline'] == pin and site['manifest_sha256'] == manifest_checksum
                            and site['manual'] == f"{release.LEGACY['version']} -> {pin['version']}"
                            and site['native'] == f"{pin['version']} -> {target}"
                            and type(site.get('calendarIDs')) is int and site['calendarIDs'] == 52
                            and all(site.get(key) is True for key in (
                                'csvProfileReused', 'calendarPresetReused', 'listingPresetReused',
                                'showPreferencesPreserved', 'publishedListingsPreserved', 'themeOverridePreserved',
                                'timezoneUpgradePreserved', 'venueTimezoneWorkflow', 'reviewFingerprintsPreserved',
                                'publicationWorkflow', 'draftManagement', 'legacyReviewPrivate'))
                            and site['retry'] is True and site['unavailable'] is True and site['inactive'] is True
                            and site['subscriber'] == 'no update action',
                            'missing ZIP upgrade evidence')
    require(len(tours) == 1, 'WordPress lines exercised different tours or CSV files')


def failure_detail(log, error):
    """Keep useful cause and source lines without exposing private fixture data."""
    log.flush()
    messages, frames = [], []
    for line in Path(log.name).read_text(errors='replace').splitlines():
        line = line.strip()
        if 'browserType.launch:' in line and "executable doesn't exist" in line.lower():
            messages.append('Playwright Chromium executable not found')
            continue
        if not re.search(r'error|failed|denied|timed? out|timeout|assertion|not found|unbound|'
                         r'no such|compat runner:|not ready|invalid|\.cjs:\d+|\.sh: line|'
                         r'cannot|mismatch|not an owned|unable to|recreate|exited', line, re.I):
            continue
        if re.search(r'password|token|secret|cookie|authorization|session\.json|[{}]|https?://', line, re.I):
            continue
        # A long Playwright trace and Python's subprocess wrapper can bury the actual failure.
        if line.startswith(('return run(*popenargs,', 'raise CalledProcessError(')):
            continue
        line = re.sub(r'[0-9a-f]{32,}', '[redacted]', line.replace(str(ROOT) + '/', ''))[:220]
        if line.startswith('at ') and '.cjs:' in line:
            frames.append(line)
        else:
            messages.append(line)
    locations = frames[:4]
    detail = messages[-(6 - len(locations)):] + locations
    return 'command exit ' + str(error.returncode) + ' · ' + ' | '.join(detail)


def run_matrix(output, commit, value, checksum, cached, workers, *, fixtures_only=False, rehearsal=None):
    jobs = inventory()
    if fixtures_only:
        jobs = {k: args for k, args in jobs.items() if k in ('floor-fixture', 'floor-plugin')
                or args[0] in (*INSTALLED_BROWSERS, 'calendar', 'spreadsheet')}
    purpose = 'fixtures' if fixtures_only else ('rehearsal' if rehearsal else 'release')
    manifest_checksum = None if fixtures_only else digest(output / release.assets(value)[1])
    report = dict(commit=commit, version=value, builds=0 if fixtures_only else 2, purpose=purpose,
                  baseline=release.baseline(), sha256=checksum, manifest_sha256=manifest_checksum,
                  expected=list(jobs), results=[],
                  archives=BASELINE['wordpress_archives_sha256'], missing=list(jobs), failed=[], status='FAIL')
    path = output / 'compatibility.json'

    def save():
        rows = report['results']
        report['missing'] = sorted(set(jobs) - {r['name'] for r in rows})
        report['failed'] = [r['name'] for r in rows if r['status'] != 'PASS']
        path.write_text(json.dumps(report, indent=2) + '\n')

    save()
    with tempfile.TemporaryDirectory(prefix='gigpress-matrix-') as tmp:
        work = Path(tmp)
        pins = report['pins'] = resolve(work, cached)
        save()

        def run_one(name):
            start = time.monotonic()
            env = dict(os.environ, COMPAT_RESULT_DIR=str(work / name), COMPAT_CORE_DIR=tmp,
                       COMPAT_BASE_IMAGE=pins['8.3']['image'], COMPAT_DIAGNOSTIC_IMAGE=pins['8.2']['image'],
                       COMPAT_DB_IMAGE=pins['db']['image'], COMPAT_MENU_IMAGE=pins['menu']['image'],
                       COMPAT_FLOOR_VERSIONS=json.dumps(FLOOR), GIGPRESS_CANDIDATE_DIR=str(output),
                       GIGPRESS_TARGET=value or '')
            row = dict(name=name, commit=commit, status='FAIL')
            with (work / (name + '.log')).open('wb') as log:
                try:
                    row.update(execute(jobs[name], env, pins, commit, log))
                    row['status'] = 'PASS'
                except sp.CalledProcessError as error:
                    row['error'] = failure_detail(log, error)
                except (KeyError, ValueError, TypeError, IndexError, StopIteration, OSError) as error:
                    row['error'] = str(error)[:160]
            row['seconds'] = round(time.monotonic() - start, 1)
            print(row['status'], name, row.get('error', ''), flush=True)
            return row

        # Keep browser automation off the heavily loaded parallel WordPress workers.
        browsers = [name for name, args in jobs.items() if args[0] in ('upgrade', *INSTALLED_BROWSERS, 'calendar', 'spreadsheet')]
        with ThreadPoolExecutor(max_workers=workers) as pool:
            for future in as_completed([pool.submit(run_one, name) for name in jobs if name not in browsers]):
                report['results'].append(future.result())
                save()
        for name in browsers:
            report['results'].append(run_one(name))
            save()
    report['results'].sort(key=lambda row: row['name'])
    if fixtures_only:
        # A diagnostic run never produces a passing release report or an artifact.
        require(not report['failed'] and not report['missing'], 'fixture checks failed')
        return
    try:
        report['status'] = 'PASS'
        validate(report, commit, checksum, manifest_checksum, rehearsal=rehearsal)
    except Exception as error:
        report['status'] = 'FAIL'
        report['validation_error'] = str(error)[:160]
        raise
    finally:
        save()
    return report


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    modes = parser.add_mutually_exclusive_group(required=True)
    modes.add_argument('--list', action='store_true')
    modes.add_argument('--fixtures', action='store_true', help='Run floor and browser fixtures without packaging')
    args = parser.parse_args()
    if args.fixtures:
        with tempfile.TemporaryDirectory() as output:
            run_matrix(Path(output), command(['git', 'rev-parse', 'HEAD']), None, None, None, 2, fixtures_only=True)
    else:
        print('\n'.join(inventory()))
