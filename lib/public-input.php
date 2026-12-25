<?php
/** Small, shared boundaries for public shortcode and template arguments. */
function gigpress_public_sort($value, $default = 'ASC') {
	$value = is_scalar($value) ? strtoupper(trim((string) $value)) : '';
	return in_array($value, array('ASC', 'DESC'), true) ? $value : $default;
}

function gigpress_public_choice($value, array $allowed, $default) {
	return is_scalar($value) && in_array((string) $value, $allowed, true) ? (string) $value : $default;
}

function gigpress_public_id($value) {
	if (!is_scalar($value) || !preg_match('/\A[0-9]+\z/', (string) $value)) return false;
	$value = filter_var((string) $value, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1)));
	return $value === false ? false : $value;
}

function gigpress_public_ids($value) {
	$parts = is_array($value) ? $value : (is_scalar($value) ? explode(',', (string) $value) : array());
	$ids = array();
	foreach (array_slice($parts, 0, 1000) as $part) {
		$id = gigpress_public_id(is_scalar($part) ? trim((string) $part) : false);
		if ($id) $ids[] = $id;
	}
	return array_values(array_unique($ids));
}

/** Keep named English months and the established `current` alias, without numeric coercion. */
function gigpress_public_dates($year = false, $month = false, $request = null) {
	$request = is_array($request) ? $request : $_GET;
	$errors = array(); $queried = false;
	if (array_key_exists('gigpress_date', $request)) {
		$received = $request['gigpress_date'];
		if (is_scalar($received) && (string) $received === '') {
			$year = $month = false;
		} elseif (is_string($received) && preg_match('/\A([1-9][0-9]{3})(?:-(0[1-9]|1[0-2]))?\z/', $received, $parts)) {
			$year = $parts[1]; $month = $parts[2] ?? false; $queried = true;
		} else {
			$year = $month = false;
			$errors[] = __('The date filter was invalid and has been cleared. Choose a date and try again.', 'gigpress');
		}
	} elseif (array_key_exists('gpy', $request)) {
		$year = $request['gpy']; $month = $request['gpm'] ?? false; $queried = true;
	}
	$currentYear = (int) wp_date('Y');
	if ($year === 'current') $year = $currentYear;
	$hasYear = $year !== false && $year !== null && $year !== '';
	$hasMonth = $month !== false && $month !== null && $month !== '' && $month !== '0';
	if ($hasYear && (!is_scalar($year) || !preg_match('/\A[1-9][0-9]{3}\z/', (string) $year))) {
		$errors[] = __('The year filter was invalid. The current year is shown.', 'gigpress');
		$year = $currentYear;
	}
	$year = $hasYear ? (int) $year : ($hasMonth ? $currentYear : null);
	$monthNumber = null;
	if ($hasMonth) {
		$token = is_scalar($month) ? strtolower(trim((string) $month)) : '';
		$names = array('january', 'february', 'march', 'april', 'may', 'june', 'july', 'august', 'september', 'october', 'november', 'december');
		if ($token === 'current') $monthNumber = (int) wp_date('n');
		elseif (preg_match('/\A(?:0?[1-9]|1[0-2])\z/', $token)) $monthNumber = (int) $token;
		else foreach ($names as $index => $name) if ($token === $name || $token === substr($name, 0, 3)) $monthNumber = $index + 1;
		if ($monthNumber === null) $errors[] = __('The month filter was invalid and has been cleared.', 'gigpress');
	}
	$from = $to = null;
	if ($year !== null) {
		$from = sprintf('%04d-%02d-01', $year, $monthNumber ?? 1);
		$lastMonth = $monthNumber ?? 12;
		$lastDay = (new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $lastMonth), new DateTimeZone('UTC')))->format('t');
		$to = sprintf('%04d-%02d-%02d', $year, $lastMonth, $lastDay);
	}
	return array('year' => $year, 'month' => $monthNumber, 'from' => $from, 'to' => $to, 'queried' => $queried, 'errors' => $errors);
}

/** Accept absolute HTTP(S) or site-relative destinations; decode shortcode HTML entities once. */
function gigpress_public_menu_base($value) {
	if (!is_scalar($value)) return false;
	$value = html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
	if ($value === '' || preg_match('/[\x00-\x20\x7f<>"\'\\\\]/', $value) || preg_match('/%(?:0[0-9a-f]|1[0-9a-f]|7f|5c)/i', $value)) return false;
	if ($value[0] === '/' && substr($value, 0, 2) !== '//') $value = home_url($value);
	$parts = wp_parse_url($value);
	if (!is_array($parts) || empty($parts['host']) || empty($parts['scheme']) || isset($parts['user']) || isset($parts['pass'])
		|| !in_array(strtolower($parts['scheme']), array('http', 'https'), true)) return false;
	$clean = esc_url_raw($value, array('http', 'https'));
	return $clean !== '' ? $clean : false;
}

/** Legacy menus carry other GigPress controls. Never forward arbitrary request data. */
function gigpress_sibling_dates(string $date_key): array {
	$siblings = array();
	foreach ($_GET as $key => $value) {
		if ($key === $date_key || !is_string($value) || $value === '') continue;
		if (preg_match('/\Agigpress_date(?:_[0-9]+_[0-9]+)?\z/', $key)) {
			if (preg_match('/\A[1-9][0-9]{3}(?:-(?:0[1-9]|1[0-2]))?\z/', $value)) $siblings[$key] = $value;
		} elseif (preg_match('/\Agpv_[a-z][a-z0-9-]{0,39}(?:_[0-9]+)?_(artist|tour|venue|date)\z/', $key, $matches)) {
			if ($matches[1] === 'date' ? preg_match('/\A[1-9][0-9]{3}(?:-(?:0[1-9]|1[0-2]))?\z/', $value)
				: gigpress_public_id($value)) $siblings[$key] = $value;
		} elseif ($date_key !== 'gigpress_date' && in_array($key, array('gpy', 'gpm'), true)
			&& preg_match('/\A[a-zA-Z0-9]{1,9}\z/', $value)) {
			$siblings[$key] = $value;
		}
	}
	return $siblings;
}

function gigpress_public_hidden_query(array $values, $prefix = '', $depth = 0, $date_key = 'gigpress_date') {
	if ($depth > 4) return;
	foreach (array_slice($values, 0, 100, true) as $key => $value) {
		if ($prefix === '' && $date_key === 'gigpress_date' && in_array((string) $key, array('gpy', 'gpm', 'gigpress_date'), true)) continue;
		$name = $prefix === '' ? (string) $key : $prefix . '[' . $key . ']';
		if (is_array($value)) gigpress_public_hidden_query($value, $name, $depth + 1, $date_key);
		elseif (is_scalar($value)) echo '<input type="hidden" name="' . esc_attr($name) . '" value="' . esc_attr((string) $value) . '" />';
	}
}
