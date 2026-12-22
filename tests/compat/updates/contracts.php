<?php
/** Offline checks for the GitHub adapter. The browser suite uses real WordPress. */
use GigPress\Updates as U;

if (PHP_SAPI !== 'cli') exit;
error_reporting(E_ALL);
set_error_handler(static function ($n, $message, $file, $line) {
	if (error_reporting() & $n) throw new ErrorException($message, 0, $n, $file, $line);
	return false;
});
const HOUR_IN_SECONDS = 3600;
const MINUTE_IN_SECONDS = 60;
const WP_PLUGIN_DIR = '/workspace';
const ABSPATH = '/usr/src/wordpress/';
class WP_Error {
	public function __construct(public $code, public $message = '') {}
}
function __($s, $domain) { return $s; }
function validate_file($path) { return str_contains($path, '../') ? 1 : 0; }
function is_wp_error($v) { return $v instanceof WP_Error; }
function is_wp_version_compatible($v) { return version_compare('7.1.5', $v, '>='); }
function is_php_version_compatible($v) { return version_compare(PHP_VERSION, $v, '>='); }
function get_bloginfo($key) { return '7.1.5'; }
function wp_remote_retrieve_response_code($v) { return $v['code']; }
function wp_remote_retrieve_body($v) { return $v['body']; }
function get_site_transient($k) { return $GLOBALS['cache'][$k] ?? false; }
function set_site_transient($k, $v, $ttl = 0) { $GLOBALS['cache'][$k] = $v; $GLOBALS['ttl'][$k] = $ttl; }
function delete_site_transient($k) { unset($GLOBALS['cache'][$k]); }
function current_user_can($permission) { return $GLOBALS['allowed'] && $permission === 'update_plugins'; }
function get_plugin_data($path, $markup, $translate) {
	if ($path === WP_PLUGIN_DIR . '/' . U\PLUGIN) return $GLOBALS['headers'];
	$data = array();
	foreach (array('Name'=>'Plugin Name', 'UpdateURI'=>'Update URI', 'Version'=>'Version', 'RequiresWP'=>'Requires at least', 'RequiresPHP'=>'Requires PHP') as $key=>$name) {
		preg_match('/^' . $name . ': (.+)$/m', file_get_contents($path), $m);
		$data[$key] = $m[1] ?? '';
	}
	return $data;
}
function wp_safe_remote_get($url, $args) {
	global $responses, $calls;
	$calls[] = $url;
	if (!isset($responses[$url]) || isset($args['body']) || $args['user-agent'] !== 'GigPress-Updater'
		|| !isset($args['limit_response_size'], $args['timeout'])) throw new RuntimeException('Unexpected request');
	$r = $responses[$url];
	if (is_wp_error($r)) return $r;
	if (isset($args['filename'])) file_put_contents($args['filename'], $r['body']);
	return $r;
}
function expect($ok, $what) {
	if (!$ok) throw new RuntimeException('Failed ' . $what);
	$GLOBALS['checks'][] = $what;
}
require dirname(__DIR__, 3) . '/lib/updates.php';
function fixture(array $release = array(), array $manifest = array(), string $zip = 'test ZIP') {
	global $responses, $zipURL, $jsonURL;
	$prefix = U\URI . '/releases/download/2.5.1/';
	$zipURL = $prefix . 'gigpress-2.5.1.zip';
	$jsonURL = $prefix . 'gigpress-2.5.1.manifest.json';
	$json = json_encode($manifest + array(
		'schema'=>1, 'repository'=>U\REPOSITORY, 'plugin'=>U\PLUGIN, 'version'=>'2.5.1',
		'requires'=>'7.0', 'requires_php'=>'8.3', 'zip'=>basename($zipURL), 'bytes'=>strlen($zip),
		'sha256'=>hash('sha256', $zip), 'files'=>1, 'contents'=>array('gigpress.php'=>hash('sha256', 'stub')),
	));
	$assets = array();
	foreach (array($zipURL=>$zip, $jsonURL=>$json) as $url=>$bytes) {
		$assets[] = array('name'=>basename($url), 'state'=>'uploaded', 'size'=>strlen($bytes),
			'browser_download_url'=>$url, 'digest'=>'sha256:' . hash('sha256', $bytes));
		$responses[$url] = array('code'=>200, 'body'=>$bytes);
	}
	$data = $release + array('tag_name'=>'2.5.1', 'draft'=>false, 'prerelease'=>false,
		'html_url'=>U\URI . '/releases/tag/2.5.1', 'assets'=>$assets, 'body'=>'A & B <strong>notes</strong>');
	$responses[U\LATEST] = array('code'=>200, 'body'=>json_encode($data));
	return $data;
}

$checks = $calls = $cache = array();
$headers = array('UpdateURI'=>U\URI, 'Version'=>'2.5.0');
$release = fixture();
$other = array('version'=>'9.9.9');
expect(U\offer($other, $headers, 'other/other.php') === $other, 'other plugin');
expect(U\offer($other, array('UpdateURI'=>'https://github.com/other/gigpress') + $headers, U\PLUGIN) === $other && !$calls, 'other repository');
$offer = U\offer(false, $headers, U\PLUGIN);
expect($offer['new_version'] === '2.5.1' && $offer['plugin'] === U\PLUGIN && !isset($offer['autoupdate']), 'native offer');
expect(U\offer(false, $headers, U\PLUGIN) === $offer && count($calls) === 2 && $ttl[U\CACHE] === 43200, 'twelve-hour cache');
$cache['update_plugins'] = (object) array('response'=>array('other'=>$other));
$_GET['force-check'] = '1';
$allowed = false;
U\check_again();
expect(count($calls) === 2, 'unauthorized refresh ignored');
$allowed = true;
U\check_again();
expect(count($calls) === 4 && $cache['update_plugins']->response['other'] === $other
	&& $cache['update_plugins']->response[U\PLUGIN]->new_version === '2.5.1', 'selective forced refresh');
foreach (array('2.5.1', '2.5.2') as $installed) expect(U\discover($installed) === false, 'no upgrade ' . $installed);
foreach (array('draft'=>true, 'prerelease'=>true, 'tag_name'=>'2.5.1-rc1', 'html_url'=>'https://github.com/other/gigpress/releases/tag/2.5.1', 'assets'=>null) as $k=>$v) {
	fixture(array($k=>$v));
	expect(is_wp_error(U\discover('2.5.0')), 'release ' . $k);
}
foreach (array('state'=>'open', 'name'=>'source.zip', 'size'=>0, 'digest'=>null, 'browser_download_url'=>'https://example.test/other.zip') as $k=>$v) {
	$assets = $release['assets'];
	$assets[0][$k] = $v;
	fixture(compact('assets'));
	expect(is_wp_error(U\discover('2.5.0')), 'upload ' . $k);
}
foreach (array('missing ZIP'=>[1], 'missing manifest'=>[0], 'duplicate ZIP'=>[0,0,1], 'duplicate manifest'=>[0,1,1]) as $k=>$ids) {
	fixture(array('assets'=>array_map(fn($i)=>$release['assets'][$i], $ids)));
	expect(is_wp_error(U\discover('2.5.0')), $k);
}
foreach (array('schema'=>2, 'repository'=>'other', 'plugin'=>'other.php', 'version'=>'3.0.0', 'requires'=>null, 'requires_php'=>'abc', 'zip'=>'other.zip', 'sha256'=>'', 'bytes'=>-1, 'files'=>2, 'contents'=>array()) as $k=>$v) {
	fixture(array(), array($k=>$v));
	expect(is_wp_error(U\discover('2.5.0')), 'manifest ' . $k);
}
foreach (array('requires', 'requires_php') as $k) {
	fixture(array(), array($k=>'99.0'));
	expect(U\discover('2.5.0') === false, 'incompatible ' . $k);
}
fixture();
$responses[$jsonURL]['body'] .= 'changed';
expect(is_wp_error(U\discover('2.5.0')), 'manifest changed');
foreach (array('offline'=>new WP_Error('timeout'), 'rate limit'=>array('code'=>429), 'invalid JSON'=>array('code'=>200, 'body'=>'?')) as $k=>$response) {
	delete_site_transient(U\CACHE);
	$responses[U\LATEST] = $response;
	expect(U\offer(false, $headers, U\PLUGIN) === false && $ttl[U\CACHE] === 900, $k);
}
echo json_encode(array('status'=>'PASS', 'php'=>PHP_VERSION, 'count'=>count($checks))) . "\n";
