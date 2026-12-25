<?php
/** Native editor entry point. Listing settings are the only saved data. */
require_once __DIR__ . '/listing-preview.php';

function gigpress_register_shows_block(): void {
	$directory = dirname(__DIR__) . '/blocks/shows';
	wp_register_script('gigpress-shows-editor', plugins_url('blocks/shows/editor.js', dirname(__DIR__) . '/gigpress.php'),
		array('wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n'),
		filemtime($directory . '/editor.js'), true);
	wp_set_script_translations('gigpress-shows-editor', 'gigpress');
	register_block_type($directory, array('render_callback' => 'gigpress_render_shows_block'));
}

function gigpress_render_shows_block(array $attributes, string $content, WP_Block $block): string {
	// Count occurrences within each post, including duplicates and temporarily invalid listings.
	static $instances = array();
	$post_id = absint($block->context['postId'] ?? get_the_ID());
	$instances[$post_id] = ($instances[$post_id] ?? 0) + 1;
	$instance = $post_id . '_' . $instances[$post_id];

	// Core drops an attribute with the wrong type. Never turn a broken selection into "all shows".
	if (array_key_exists('listing', $block->parsed_block['attrs']) && !isset($attributes['listing'])) {
		return gigpress_listing_error();
	}
	try {
		$settings = gigpress_listing_settings($attributes['listing'] ?? array());
	} catch (RuntimeException $error) {
		return gigpress_listing_error();
	}
	if (is_wp_error($settings)) return gigpress_listing_error();
	return '<div ' . get_block_wrapper_attributes() . '>' . gigpress_render_shows($settings, null, $instance) . '</div>';
}
