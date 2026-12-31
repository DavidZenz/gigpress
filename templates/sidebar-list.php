<?php
/*
	STOP! DO NOT MODIFY THIS FILE!
	If you wish to customize the output, you can safely do so by COPYING this file into a new folder called 'gigpress-templates' in your 'wp-content' directory	and then making your changes there. When in place, that file will load in place of this one.
	
	This template displays individual shows in the sidebar widget.

	For $showdata fields, see gigpress_prepare() in gigpress.php.
	https://github.com/DavidZenz/gigpress/blob/master/docs/public-template-adoption.md
*/
?>

<li class="<?php echo esc_attr($class); ?>">
	<span class="gigpress-sidebar-date">
		<?php echo $showdata['date']; ?>
		<?php if ($showdata['end_date']) : ?> - <span class="gigpress-end-date"><?php echo $showdata['end_date']; ?></span><?php endif; ?>
	</span>
	<?php if ($showdata['timezone_label'] !== '') : ?>
		<span class="gigpress-sidebar-time"><?php echo $showdata['time_with_zone']; ?></span>
	<?php endif; ?>
	<span>
	<?php if( ! $group_artists && ! $artist && $total_artists > 1) : ?>
		<span class="gigpress-sidebar-artist"><?php echo $showdata['artist']; ?></span> 
		<span class="gigpress-sidebar-prep"><?php esc_html_e("in", "gigpress"); ?></span>
	<?php endif; ?>
		<span class="gigpress-sidebar-city"><?php echo $showdata['city']; if(!empty($showdata['state'])) echo ', '.$showdata['state']; ?></span>
	</span> 
	<span class="gigpress-sidebar-prep"><?php esc_html_e("at", "gigpress"); ?></span>
	<span class="gigpress-sidebar-venue"><?php echo $showdata['venue']; ?></span> 
	<?php if(!empty($showdata['timed_tickets']) && $showdata['price']) : ?>
		<span class="gigpress-sidebar-price"><?php echo $showdata['price']; ?></span>
	<?php endif; ?>
	<?php if($showdata['ticket_link']) : ?>
		<span class="gigpress-sidebar-status"><?php echo $showdata['ticket_link']; ?></span>
	<?php endif; ?>
</li>
