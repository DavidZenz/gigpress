<?php
/** Serialize related writes with permanent deletion and uninstall, per operation.
 * The database releases the advisory lock if the connection/process dies.
 */
function gigpress_with_data_lock(callable $operation, callable $busy) {
	if (!gigpress_uninstall_lock()) return $busy();
	try { return $operation(); }
	finally { gigpress_uninstall_lock(true); }
}

function gigpress_data_busy_notice() {
	echo '<div class="notice notice-warning" role="status"><p>' . esc_html__('Another GigPress data change is in progress. Your request was not applied. Keep your values and retry.', 'gigpress') . '</p></div>';
	return false;
}
