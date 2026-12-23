<?php
/** Disposable WordPress fixture. Simulate only external responses. */
if (!defined('ABSPATH') || !is_readable('/releases/transition.json')) return;
add_filter('pre_wp_mail', '__return_true');
add_filter('pre_http_request', static function ($pre, $args, $url) {
	$mode = is_file('/tmp/release-mode') ? trim(file_get_contents('/tmp/release-mode')) : 'ok';
	$host = wp_parse_url($url, PHP_URL_HOST);
	$response = static fn($body) => array('headers'=>array(), 'body'=>$body, 'response'=>array('code'=>200, 'message'=>'OK'), 'cookies'=>array());
	if ($host === 'api.wordpress.org') {
		if ($mode === 'core-offline') return new WP_Error('fixture', 'WordPress.org unavailable');
		return $response('{"plugins":{},"no_update":{},"translations":[],"offers":[],"themes":{}}');
	}
	if (!in_array($host, array('api.github.com','github.com'), true)) return new WP_Error('fixture', 'No external connections');
	file_put_contents('/tmp/gigpress-requests', $url . "\n", FILE_APPEND);
	if ($mode === 'offline') return new WP_Error('fixture', 'GitHub unavailable');
	$uri = 'https://github.com/DavidZenz/gigpress';
	$target = json_decode(file_get_contents('/releases/transition.json'), true, 512, JSON_THROW_ON_ERROR)['target'];
	$name = 'gigpress-' . $target;
	$assets = array();
	foreach (array($name . '.zip', $name . '.manifest.json') as $asset) {
		$file = '/releases/' . $asset;
		$source = $uri . '/releases/download/' . $target . '/' . $asset;
		$assets[] = array('name'=>$asset, 'size'=>filesize($file), 'digest'=>'sha256:' . hash_file('sha256', $file),
			'state'=>'uploaded', 'browser_download_url'=>$source);
		if ($url !== $source) continue;
		if (empty($args['stream'])) return $response(file_get_contents($file));
		if ($mode === 'bad-zip') file_put_contents($args['filename'], 'incomplete');
		else copy($file, $args['filename']);
		return $response('') + array('filename'=>$args['filename']);
	}
	if ($url === 'https://api.github.com/repos/DavidZenz/gigpress/releases/latest') {
		return $response(wp_json_encode(array('tag_name'=>$target, 'draft'=>false, 'prerelease'=>false,
			'html_url'=>$uri . '/releases/tag/' . $target, 'assets'=>$assets, 'body'=>'GigPress upgrade to ' . $target)));
	}
	return new WP_Error('fixture', 'Unexpected request');
}, 10, 3);
