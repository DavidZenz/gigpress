<?php
// Offline source parsing and normalization contracts. No WordPress database is required.
if (PHP_SAPI !== 'cli') exit(1);
function __($message, $domain) { return $message; }
require dirname(__DIR__, 2) . '/admin/csv.php';

$count = 0;
function check_csv($ok, string $message) {
	global $count;
	if (!$ok) throw new RuntimeException($message);
	$count++;
}
foreach (GIGPRESS_CSV_SEPARATORS as $key => $sep) {
	$header = array('Town','Band','Show_Date','Country code','Location','Booking Ref','Notes','Postal Code','Show Time','End date');
	$cells = array('Zürich','The Band','29.02.2028','CH','Room 1','A-42',"\"Doors, 7; PM\t\"\"\r\nLate\"",'01010','00:00','01.03.2028');
	$text = "\xEF\xBB\xBF" . implode($sep, $header) . "\r\n" . implode($sep, $cells);
	check_csv(gigpress_csv_detect_separator($text) === $key, 'suggest separator ' . $key);
	$table = gigpress_csv_source($text, $key);
	check_csv($table['headers'] === $header && count($table['rows']) === 1, 'header and multiline record');
	$map = gigpress_csv_suggest_mapping($table['headers']);
	check_csv($map[5] === '-', 'ignore unknown');
	check_csv(!gigpress_csv_mapping_errors($header, $map, 'DD.MM.YYYY'), 'valid map');
	$row = gigpress_csv_map_record($table['rows'][0], $map, 'DD.MM.YYYY', 2);
	check_csv(array_keys($row) === gigpress_csv_columns() && $row['Date'] === '2028-02-29' && $row['End date'] === '2028-03-01', 'canonical record');
	check_csv($row['City'] === 'Zürich' && $row['Notes'] === "Doors, 7; PM\t\"\r\nLate" && $row['Postal code'] === '01010', 'exact source text');
	check_csv($row['Time'] === '00:00:00' && $row['Artist URL'] === '' && !in_array('A-42', $row, true), 'midnight and optional fields');
	check_csv(!empty(gigpress_csv_decode($text)['error']), 'native format stays strict');
}
$headers = gigpress_csv_columns();
check_csv(gigpress_csv_suggest_mapping($headers) === $headers, 'all native fields');
$map = gigpress_csv_suggest_mapping(array('Artist','Band','artist','artist','Other'));
check_csv($map === array('','','','','-'), 'duplicate labels and aliases must be resolved');
foreach (array(array(), array_slice($headers, 1), ['Band'] + $headers, ['Artist'] + $headers,
	array_merge($headers, ['-']), [[]] + $headers) as $invalid) {
	check_csv((bool) gigpress_csv_mapping_errors($headers, $invalid, 'YYYY-MM-DD'), 'invalid destination');
}
check_csv((bool) gigpress_csv_mapping_errors($headers, $headers, ''), 'require date choice');
foreach (array('YYYY-MM-DD' => '2026-04-03','DD.MM.YYYY' => '03.04.2026','DD/MM/YYYY' => '03/04/2026','MM/DD/YYYY' => '04/03/2026') as $format => $value) {
	check_csv(gigpress_csv_normalize_date($value, $format) === '2026-04-03', 'explicit date interpretation');
}
foreach (array('2027-02-29', '2026-04-31', '0000-01-01', '2026-1-01', ' 2026-04-01', '01/02/2026') as $value) {
	check_csv(gigpress_csv_normalize_date($value, 'YYYY-MM-DD') === null, 'invalid date ' . $value);
}
check_csv(gigpress_csv_ambiguous_date('03/04/2026') && !gigpress_csv_ambiguous_date('13/04/2026') && !gigpress_csv_ambiguous_date('01/01/2026'), 'date ambiguity');
foreach (array('' => '', '19:30' => '19:30:00', '19:30:12' => '19:30:12') as $source => $expected) {
	$record = gigpress_csv_map_record(array('2026-04-03', $source), array('Date', 'Time'), 'YYYY-MM-DD', 2);
	check_csv($record['Time'] === $expected, 'time preservation');
}
foreach (array(array('01.01.2026','31.02.2026'), array('30.02.2026',''), array('07.05.2026')) as $bad) {
	$problem = gigpress_csv_map_record($bad, array('Date','End date'), 'DD.MM.YYYY', 12);
	check_csv($problem['group'] === 'rejected' && $problem['row'] === 12, 'source row retained');
}
foreach (array("a,b\n\"unterminated,x", "a,b\nbad\"quote,x", "a,b\n\"ok\"oops,y", "a,b\n\xFF,b", "a,b\nb\0a,b", "one\nitem", "a,b\n") as $bad) {
	check_csv(!empty(gigpress_csv_source($bad, 'comma')['error']), 'malformed table');
}
$wide = str_repeat('Unused,', 99) . "Date\n" . str_repeat(',', 99) . '2028-02-29';
$table = gigpress_csv_source($wide, 'comma');
check_csv($table['rows'][0][99] === '2028-02-29', 'source after native width');
check_csv(!empty(gigpress_csv_source('Extra,' . $wide, 'comma')['error']), 'source too wide');
$limit = "a,b\n" . str_repeat("1,2\n", 5000);
check_csv(count(gigpress_csv_source($limit, 'comma')['rows']) === 5000, '5000 allowed');
check_csv(!empty(gigpress_csv_source($limit . '3,4', 'comma')['error']), '5001 refused');
echo "PASS $count custom CSV checks\n";
