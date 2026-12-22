<?php
/** Stable public releases for the standard GigPress installation. */
namespace GigPress\Updates;

const PLUGIN = 'gigpress/gigpress.php';
const REPOSITORY = 'DavidZenz/gigpress';
const URI = 'https://github.com/' . REPOSITORY;
const LATEST = 'https://api.github.com/repos/' . REPOSITORY . '/releases/latest';
const CACHE = 'gigpress_release_v1';
const MAX_ZIP = 16777216;
const MAX_MANIFEST = 524288;

function register(): void {
	require_once __DIR__ . '/update-package.php';
	add_filter('update_plugins_github.com', __NAMESPACE__ . '\offer', 10, 3);
	add_action('load-update-core.php', __NAMESPACE__ . '\check_again', 5);
	add_filter('plugins_api', __NAMESPACE__ . '\details', 10, 3);
	add_filter('upgrader_pre_download', __NAMESPACE__ . '\verified_download', PHP_INT_MAX, 4);
}

function unavailable(): \WP_Error {
	return new \WP_Error('gigpress_release', __('GigPress could not verify the GitHub release. Try Check again on the Updates screen or upload a verified release ZIP manually.', 'gigpress'));
}

/** Only callers construct URLs. Never forward a site's address, cookies or GigPress data. */
function request(string $url, int $limit, string $file = '') {
	$args = array(
		'user-agent' => 'GigPress-Updater',
		'headers' => array('Accept' => $url === LATEST ? 'application/vnd.github+json' : 'application/octet-stream'),
		'timeout' => $file !== '' ? 60 : 8,
		'redirection' => 3,
		'limit_response_size' => $limit + 1,
	);
	if ($file !== '') {
		$args['stream'] = true;
		$args['filename'] = $file;
	}
	$response = wp_safe_remote_get($url, $args);
	if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) return unavailable();
	if ($file !== '') return true;
	$body = wp_remote_retrieve_body($response);
	return strlen($body) <= $limit ? $body : unavailable();
}

/** Select exactly one complete, digest-bearing upload for this release. */
function asset(array $assets, string $version, string $name, int $maximum): ?array {
	$url = URI . '/releases/download/' . $version . '/' . $name;
	$match = null;
	foreach ($assets as $item) {
		if (($item['name'] ?? null) !== $name) continue;
		if ($match !== null || ($item['state'] ?? null) !== 'uploaded'
			|| ($item['browser_download_url'] ?? null) !== $url
			|| !is_int($item['size'] ?? null) || $item['size'] < 1 || $item['size'] > $maximum
			|| !is_string($item['digest'] ?? null) || !preg_match('/\Asha256:[a-f0-9]{64}\z/', $item['digest'])) return null;
		$match = array('url' => $url, 'bytes' => $item['size'], 'sha256' => substr($item['digest'], 7));
	}
	return $match;
}

/** False denotes a successful check with no compatible upgrade. */
function discover(string $installed): array|false|\WP_Error {
	$body = request(LATEST, MAX_MANIFEST);
	if (is_wp_error($body)) return $body;
	$release = json_decode($body, true);
	$version = $release['tag_name'] ?? null;
	if (!is_string($version) || !preg_match('/\A(?:0|[1-9]\d*)\.(?:0|[1-9]\d*)\.(?:0|[1-9]\d*)\z/', $version)
		|| ($release['draft'] ?? null) !== false || ($release['prerelease'] ?? null) !== false
		|| ($release['html_url'] ?? null) !== URI . '/releases/tag/' . $version) return unavailable();
	if (version_compare($version, $installed, '<=')) return false;

	$assets = $release['assets'] ?? null;
	if (!is_array($assets)) return unavailable();
	$name = 'gigpress-' . $version;
	$zip = asset($assets, $version, $name . '.zip', MAX_ZIP);
	$json = asset($assets, $version, $name . '.manifest.json', MAX_MANIFEST);
	if (!$zip || !$json) return unavailable();
	$raw = request($json['url'], $json['bytes']);
	if (is_wp_error($raw) || strlen($raw) !== $json['bytes'] || hash('sha256', $raw) !== $json['sha256']) return unavailable();
	$data = json_decode($raw, true);
	if (($data['schema'] ?? null) !== 1 || ($data['repository'] ?? null) !== REPOSITORY
		|| ($data['plugin'] ?? null) !== PLUGIN || ($data['version'] ?? null) !== $version
		|| ($data['zip'] ?? null) !== $name . '.zip' || ($data['bytes'] ?? null) !== $zip['bytes']
		|| ($data['sha256'] ?? null) !== $zip['sha256']
		|| !is_array($data['contents'] ?? null) || ($data['files'] ?? null) !== count($data['contents'])
		|| !isset($data['contents']['gigpress.php'])) return unavailable();
	foreach ($data['contents'] as $path => $hash) {
		if (!is_string($path) || $path === '' || validate_file($path) !== 0 || str_starts_with($path, '/')
			|| str_contains($path, '\\') || !is_string($hash) || !preg_match('/\A[a-f0-9]{64}\z/', $hash)) return unavailable();
	}
	foreach (array('requires', 'requires_php') as $key) {
		if (!is_string($data[$key] ?? null) || !preg_match('/\A\d+\.\d+(?:\.\d+)?\z/', $data[$key])) return unavailable();
	}
	if (!is_wp_version_compatible($data['requires']) || !is_php_version_compatible($data['requires_php'])) return false;

	// An expired offer cannot become an unchecked remote download when the plugin is inactive.
	return array(
		'id' => URI, 'plugin' => PLUGIN, 'slug' => 'gigpress', 'version' => $version, 'new_version' => $version,
		'url' => $release['html_url'], 'package' => 'gigpress-update:' . $version . ':' . $json['sha256'],
		'requires' => $data['requires'], 'requires_php' => $data['requires_php'],
		'notes' => is_string($release['body'] ?? null) ? $release['body'] : '',
		'zip' => $zip, 'manifest' => $data,
	);
}

function cached(string $installed): array|false|\WP_Error {
	$key = $installed . '|' . get_bloginfo('version') . '|' . PHP_VERSION;
	$stored = get_site_transient(CACHE);
	if (is_array($stored) && ($stored['key'] ?? null) === $key && array_key_exists('result', $stored)) {
		return $stored['result'];
	}
	$result = discover($installed);
	if (is_array($result)) unset($result['manifest'], $result['zip']);
	set_site_transient(CACHE, array('key' => $key, 'result' => $result),
		is_wp_error($result) ? 15 * MINUTE_IN_SECONDS : 12 * HOUR_IN_SECONDS);
	return $result;
}

function offer($prior, $headers, $file) {
	if ($file !== PLUGIN || ($headers['UpdateURI'] ?? '') !== URI || empty($headers['Version'])) return $prior;
	$result = cached($headers['Version']);
	return is_wp_error($result) ? false : $result;
}

/** Limit the dialog to an existing offer from this fork. */
function details($prior, $action, $args) {
	if ($action !== 'plugin_information' || ($args->slug ?? '') !== 'gigpress') return $prior;
	$offer = get_site_transient('update_plugins')->response[PLUGIN] ?? null;
	if (($offer->id ?? null) !== URI || ($offer->plugin ?? null) !== PLUGIN
		|| !str_starts_with($offer->package ?? '', 'gigpress-update:')) return $prior;
	$notes = nl2br(esc_html($offer->notes ?? ''));
	return (object) array(
		'name' => 'GigPress', 'slug' => 'gigpress', 'version' => $offer->new_version,
		'homepage' => URI, 'external' => true, 'author' => 'Derek Hogue and David Zenz',
		'requires' => $offer->requires, 'requires_php' => $offer->requires_php,
		'download_link' => $offer->package,
		'sections' => array(
			'description' => esc_html__('Manage and publish live performance listings with GigPress.', 'gigpress'),
			'changelog' => '<p>' . $notes . '</p><p><a href="' . esc_url($offer->url) . '">'
				. esc_html__('View release on GitHub', 'gigpress') . '</a></p>',
		),
	);
}

/** Core may skip plugin discovery for a minute, even on an explicit refresh. */
function check_again(): void {
	if (empty($_GET['force-check']) || !current_user_can('update_plugins')) return;
	$headers = get_plugin_data(WP_PLUGIN_DIR . '/' . PLUGIN, false, false);
	if ($headers['UpdateURI'] !== URI) return;
	delete_site_transient(CACHE);
	$result = cached($headers['Version']);
	$updates = get_site_transient('update_plugins');
	// A cold cache and an unreachable WordPress.org must not discard an explicit check.
	if (!is_object($updates) && is_array($result)) $updates = new \stdClass();
	if (is_object($updates)) {
		unset($updates->response[PLUGIN], $updates->no_update[PLUGIN]);
		if (is_array($result)) $updates->response[PLUGIN] = (object) $result;
		set_site_transient('update_plugins', $updates);
	}
	if (is_wp_error($result)) {
		add_action(is_network_admin() ? 'network_admin_notices' : 'admin_notices', static function () use ($result) {
			wp_admin_notice(esc_html($result->get_error_message()), array('type' => 'warning'));
		});
	}
}
