<?php
require __DIR__ . '/bootstrap.php';
$tests = [];
function test($name, $fn) { global $tests; $tests[$name] = $fn; }
function check($ok, $message = 'Assertion failed') { if (!$ok) throw new RuntimeException($message); }
function eq($actual, $expected, $message = '') { check($actual === $expected, $message ?: 'Expected ' . substr(var_export($expected, true), 0, 300) . ', got ' . substr(var_export($actual, true), 0, 300)); }
function look_files(): array { return array_values(array_filter(glob(TT_LOOKS_DIR . '*.json'), fn($f) => !in_array(basename($f), ['roles-fixtures.json', 'glyphs.json', 'ui.json'], true))); }

foreach (glob(__DIR__ . '/tests-*.php') as $file) require $file;

$failed = 0;
foreach ($tests as $name => $fn) {
	tt_test_reset();
	try { $fn(); echo "PASS  $name\n"; }
	catch (Throwable $e) { $failed++; echo "FAIL  $name\n      " . $e->getMessage() . "\n"; }
}
echo "\n" . (count($tests) - $failed) . '/' . count($tests) . " passed\n";
exit($failed ? 1 : 0);
