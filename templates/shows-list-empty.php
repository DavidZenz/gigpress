<?php
	
// 	STOP! DO NOT MODIFY THIS FILE!
//	If you wish to customize the output, you can safely do so by COPYING this file
//	into a new folder called 'gigpress-templates' in your 'wp-content' directory
//	and then making your changes there. When in place, that file will load in place of this one.

// This template displays when you have no shows.

?>

<p class="gigpress-empty"<?php if (!empty($visitor)) echo ' role="status"'; ?>><?php echo $no_results_message; ?></p>
<?php if (!empty($gpo['display_subscriptions'])) {
	if (!empty($visitor)) echo gigpress_visitor_subscription($visitor);
	elseif (!empty($listing_multi)) echo gigpress_listing_subscription($listing_filters);
} ?>
