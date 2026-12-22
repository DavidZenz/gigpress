<?php
/** Verify before WordPress can deactivate the plugin or move its directory. */
namespace GigPress\Updates;

function package_error(): \WP_Error {
	return new \WP_Error('gigpress_package', __('GigPress could not verify the installation ZIP. No files were replaced. Choose Check again on the Updates screen and retry.', 'gigpress'));
}

/** Inspect the directory and plugin header in memory using the ZIP reader shipped with WordPress. */
function matches_package(string $file, array $manifest): bool {
	require_once ABSPATH . 'wp-admin/includes/class-pclzip.php';
	$archive = new \PclZip($file);
	$entries = $archive->listContent();
	if (!is_array($entries) || count($entries) !== $manifest['files']) return false;
	$expected = $manifest['contents'];
	$index = null;
	foreach ($entries as $entry) {
		$name = $entry['stored_filename'];
		if (!str_starts_with($name, 'gigpress/') || $entry['folder'] || $entry['status'] !== 'ok') return false;
		$relative = substr($name, strlen('gigpress/'));
		if (!isset($expected[$relative])) return false;
		unset($expected[$relative]);
		if ($name === PLUGIN) {
			if ($entry['size'] > 1048576) return false;
			$index = $entry['index'];
		}
	}
	if ($expected || $index === null) return false;
	$main = $archive->extractByIndex($index, PCLZIP_OPT_EXTRACT_AS_STRING);
	$source = $main[0]['content'] ?? null;
	if (!is_string($source) || hash('sha256', $source) !== $manifest['contents']['gigpress.php']) return false;
	// Use core's header parser without executing the downloaded code.
	$header = wp_tempnam('gigpress-header');
	if (!$header) return false;
	try {
		if (file_put_contents($header, substr($source, 0, 8192)) === false) return false;
		$plugin = get_plugin_data($header, false, false);
		return $plugin['Name'] === 'GigPress' && $plugin['UpdateURI'] === URI
			&& $plugin['Version'] === $manifest['version']
			&& $plugin['RequiresWP'] === $manifest['requires']
			&& $plugin['RequiresPHP'] === $manifest['requires_php'];
	} finally {
		wp_delete_file($header);
	}
}

/** Bulk upgrades only supply the plugin filename. Manual uploads use the install action. */
function verified_download($prior, $package, $upgrader, $extra) {
	if (($extra['plugin'] ?? '') !== PLUGIN || ($extra['action'] ?? 'update') !== 'update'
		|| ($extra['type'] ?? 'plugin') !== 'plugin') return $prior;
	if (is_wp_error($prior)) return $prior;
	if ($prior !== false) return package_error();

	$installed = get_plugin_data(WP_PLUGIN_DIR . '/' . PLUGIN, false, false);
	if ($installed['UpdateURI'] !== URI) return package_error();
	$current = discover($installed['Version']);
	if (is_wp_error($current)) return $current;
	if (!$current || $current['package'] !== $package) return package_error();

	$zip = $current['zip'];
	$file = wp_tempnam('gigpress-' . $current['version'] . '.zip');
	if (!$file) return package_error();
	$verified = false;
	try {
		$download = request($zip['url'], $zip['bytes'], $file);
		if (is_wp_error($download) || !is_file($file) || filesize($file) !== $zip['bytes']
			|| hash_file('sha256', $file) !== $zip['sha256']
			|| !matches_package($file, $current['manifest'])) return package_error();
		// WordPress removes the local package after unpacking.
		$verified = true;
		return $file;
	} catch (\Throwable $error) {
		return package_error();
	} finally {
		if (!$verified) wp_delete_file($file);
	}
}
