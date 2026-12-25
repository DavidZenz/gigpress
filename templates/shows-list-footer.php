<?php
	
// 	STOP! DO NOT MODIFY THIS FILE!
//	If you wish to customize the output, you can safely do so by COPYING this file
//	into a new folder called 'gigpress-templates' in your 'wp-content' directory
//	and then making your changes there. When in place, that file will load in place of this one.

// This template is displayed at the very end of our shows listing.
// By default, it displays links to RSS and iCal feeds for all upcoming shows,
// or, if we're filtering for a specific artist or tour, just for that specific artist or tour

?>

<?php if (!empty($gpo['display_subscriptions']) && !empty($visitor)) : ?>
	<?php echo gigpress_visitor_subscription($visitor); ?>
<?php elseif (!empty($gpo['display_subscriptions']) && !empty($listing_multi)) : ?>
	<?php echo gigpress_listing_subscription($listing_filters); ?>
<?php elseif (!empty($gpo['display_subscriptions'])) : ?>
	<p class="gigpress-subscribe"><?php esc_html_e("Subscribe", "gigpress"); ?>:
	
	<?php if(!$artist && !$tour && !$venue) : ?>
		<a href="<?php echo esc_url(GIGPRESS_RSS); ?>" title="<?php echo esc_attr($gpo['rss_title']); ?> RSS" class="gigpress-rss">RSS</a> | <a href="<?php echo esc_url(GIGPRESS_WEBCAL); ?>" title="<?php echo esc_attr($gpo['rss_title']); ?> iCalendar" class="gigpress-ical">iCal</a>
	<?php endif; ?>

	<?php if($artist) : ?>
		<a href="<?php echo esc_url(GIGPRESS_RSS . '&artist=' . (int) $showdata['artist_id']); ?>" title="<?php echo esc_attr($showdata['plain']['artist'] ?? $showdata['artist_plain']); ?> RSS" class="gigpress-rss">RSS</a> | <a href="<?php echo esc_url(GIGPRESS_WEBCAL . '&artist=' . (int) $showdata['artist_id']); ?>" title="<?php echo esc_attr($showdata['plain']['artist'] ?? $showdata['artist_plain']); ?> iCalendar" class="gigpress-ical">iCal</a>
	<?php endif; ?>	
		
	<?php if($tour) : ?>
		<a href="<?php echo esc_url(GIGPRESS_RSS . '&tour=' . (int) $showdata['tour_id']); ?>" title="<?php echo esc_attr($showdata['plain']['tour'] ?? $showdata['tour']); ?> RSS" class="gigpress-rss">RSS</a> | <a href="<?php echo esc_url(GIGPRESS_WEBCAL . '&tour=' . (int) $showdata['tour_id']); ?>" title="<?php echo esc_attr($showdata['plain']['tour'] ?? $showdata['tour']); ?> iCalendar" class="gigpress-ical">iCal</a>
	<?php endif; ?>	

	<?php if($venue) : ?>
		<a href="<?php echo esc_url(GIGPRESS_RSS . '&venue=' . (int) $showdata['venue_id']); ?>" title="<?php echo esc_attr($showdata['plain']['venue'] ?? $showdata['venue_plain']); ?> RSS" class="gigpress-rss">RSS</a> | <a href="<?php echo esc_url(GIGPRESS_WEBCAL . '&venue=' . (int) $showdata['venue_id']); ?>" title="<?php echo esc_attr($showdata['plain']['venue'] ?? $showdata['venue_plain']); ?> iCalendar" class="gigpress-ical">iCal</a>
	<?php endif; ?>	
					
	</p>
<?php endif; ?>
