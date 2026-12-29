<?php
/** Change one capability in place. All existing review owners and nonces stay valid. */
function gigpress_test_without_publish(callable $request) {
	$restrict = static function ($caps) {
		unset($caps['publish_posts']);
		return $caps;
	};
	add_filter('user_has_cap', $restrict, 9999);
	try {
		if (current_user_can('publish_posts') || !gigpress_can_manage_shows()) throw new RuntimeException('Invalid publishing capability fixture.');
		return $request();
	} finally {
		remove_filter('user_has_cap', $restrict, 9999);
	}
}
