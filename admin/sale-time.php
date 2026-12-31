<?php
require_once __DIR__ . '/announcement-time.php';

/** Only the server computes instants. An occurrence must match the submitted wall minute. */
function gigpress_sale_clock(array $raw, array $fields, ?array $existing, array &$errors): array {
	$previous = $existing['show_sale_window'] ?? '';
	$empty = array('value' => '', 'url' => '', 'lines' => array(), 'choices' => array());
	foreach (array('gp_sale_zone', 'gp_sale_start', 'gp_sale_end', 'gp_sale_start_at', 'gp_sale_end_at', 'gp_sale_copy',
		'gp_sale_pre', 'gp_sale_until', 'gp_sale_pre_at', 'gp_sale_until_at', 'gp_presale_url') as $key) {
		if (array_key_exists($key, $_POST) && !is_string($_POST[$key])) {
			$errors['gp_sale_zone'] = __('Enter a single value for each ticket field.', 'gigpress');
			return $empty;
		}
	}
	if (($raw['gp_sale_copy'] ?? '') === 'omit') return $empty;
	$start = $raw['gp_sale_start'] ?? '';
	$end = $raw['gp_sale_end'] ?? '';
	$pre = $raw['gp_sale_pre'] ?? '';
	$until = $raw['gp_sale_until'] ?? '';
	$url = trim($raw['gp_presale_url'] ?? '');
	if (!empty($existing['show_presale_url']) && !isset($raw['gp_sale_pre'], $raw['gp_sale_until'], $raw['gp_presale_url'])) {
		$errors['gp_sale_pre'] = __('Reload the complete presale before changing tickets.', 'gigpress');
		return $empty;
	}
	$presale = $pre !== '' || $until !== '' || $url !== '';
	if ($presale) {
		if (!gigpress_presale_url_valid($url)) $errors['gp_presale_url'] = __('Enter a complete HTTP or HTTPS presale URL without credentials.', 'gigpress');
		if ($pre === '') $errors['gp_sale_pre'] = __('Enter the presale opening time.', 'gigpress');
		if ($start === '') $errors['gp_sale_start'] = __('A presale needs a general sale opening time.', 'gigpress');
	}
	if (!$presale && $start === '' && $end === '') {
		if (($raw['gp_sale_copy'] ?? '') === 'keep') {
			$errors['gp_sale_start'] = __('Keep at least one sale time or leave the ticket details out of the copy.', 'gigpress');
		}
		if ($previous !== '') {
			if (!gigpress_sale_decode($previous)) {
				$errors['gp_sale_start'] = __('The saved sale schedule is unreadable. Enter a replacement sale time before saving.', 'gigpress');
			} elseif (!isset($raw['gp_sale_start'], $raw['gp_sale_end'], $raw['gp_sale_zone'])) {
				$errors['gp_sale_zone'] = __('Reload the complete ticket schedule before changing it.', 'gigpress');
			}
			$empty['lines'][] = __('Removing sale times makes tickets available immediately when the show is eligible.', 'gigpress');
		}
		return $empty;
	}

	$name = $raw['gp_sale_zone'] ?? 'performance';
	if ($name === 'performance') $name = gigpress_event_timezone((object) $fields)->getName();
	if (!gigpress_sale_zone_valid($name)) {
		$errors['gp_sale_zone'] = __('Choose the performance timezone or a valid sale timezone.', 'gigpress');
		return $empty;
	}
	$zone = new DateTimeZone($name);
	$sale = array('zone' => $name, 'start' => null, 'end' => null);
	$result = $empty;
	$labels = array('pre' => __('Presale opens %s', 'gigpress'), 'until' => __('Presale closes %s', 'gigpress'),
		'start' => __('Sales open %s', 'gigpress'), 'end' => __('Sales close %s', 'gigpress'));
	if ($presale) $sale += array('pre' => null, 'until' => null);
	foreach (compact('pre', 'until', 'start', 'end') as $key => $input) {
		if ($input === '') continue;
		$field = 'gp_sale_' . $key;
		try {
			if (!preg_match('/\A([1-9]\d{3}-\d\d-\d\d)T(\d\d:\d\d)\z/', $input, $m)) throw new InvalidArgumentException();
			$choices = gigpress_announcement_instants($m[1], $m[2], $zone);
		} catch (InvalidArgumentException $error) {
			$errors[$field] = __('Enter a valid local date and time to the minute.', 'gigpress');
			continue;
		}
		if (!$choices) {
			$errors[$field] = __('This time does not exist in the sale timezone. Choose another time.', 'gigpress');
			continue;
		}
		$at = array_key_first($choices);
		if (count($choices) > 1) {
			$result['choices'][$field] = $choices;
			$choice = $raw[$field . '_at'] ?? '';
			if (!isset($choices[$choice])) {
				$errors[$field] = __('This time occurs twice. Choose the intended UTC offset.', 'gigpress');
				continue;
			}
			$at = $choices[$choice]['at'];
		}
		$sale[$key] = $at;
		$result['lines'][] = sprintf($labels[$key],
			gigpress_announcement_label($choices[$at]));
	}
	if (isset($sale['start'], $sale['end']) && $sale['start'] >= $sale['end']) {
		$errors['gp_sale_end'] = __('Sales must close after they open.', 'gigpress');
	}
	if (isset($sale['pre'], $sale['start'])) {
		if ($sale['pre'] >= ($sale['until'] ?? $sale['start'])) {
			$errors['gp_sale_pre'] = __('Presale must open before it closes and before general sale.', 'gigpress');
		} elseif (isset($sale['until']) && $sale['until'] > $sale['start']) {
			$errors['gp_sale_until'] = __('Presale cannot overlap general sale. Choose an earlier close or leave it blank.', 'gigpress');
		} elseif (!isset($sale['until'])) {
			$result['lines'][] = __('Presale closes automatically when general sale opens.', 'gigpress');
		}
	}
	if (!$errors) {
		$result['url'] = $url;
		$warning = gigpress_sale_conflict($sale, $fields);
		if ($warning !== '') $result['lines'][] = $warning;
		$result['value'] = wp_json_encode($sale, JSON_UNESCAPED_SLASHES);
		if (!gigpress_sale_decode($result['value'])) $errors['gp_sale_zone'] = __('Check the ticket dates and timezone.', 'gigpress');
	}
	return $result;
}

/** Populate the form from stored instants, independent of later venue and site changes. */
function gigpress_sale_form_values(string $value): array {
	$sale = gigpress_sale_decode($value);
	if (!$sale) return array();
	$values = array('gp_sale_zone' => $sale['zone']);
	foreach (array('start', 'end', 'pre', 'until') as $key) {
		if (!isset($sale[$key])) continue;
		$values['gp_sale_' . $key] = gigpress_sale_local($sale[$key], $sale['zone'])->format('Y-m-d\TH:i');
		$values['gp_sale_' . $key . '_at'] = (string) $sale[$key];
	}
	return $values;
}
