<?php
// Minimal unit tests for the pure business logic (no database or web server needed).
//   php tests/run.php
define('BASE_URL', 'http://localhost');
$_SESSION = [];
require __DIR__ . '/../includes/functions.php';

$passed = 0; $failed = 0;
function expect($name, $actual, $expected) {
    global $passed, $failed;
    if ($actual === $expected) { $passed++; echo "  ok   $name\n"; }
    else { $failed++; echo "  FAIL $name (expected " . var_export($expected, true) . ", got " . var_export($actual, true) . ")\n"; }
}

echo "== calculate_fine\n";
$today = date('Y-m-d');
expect('no fine on the due date',            calculate_fine($today, null, 5), 0.0);
expect('no fine before the due date',        calculate_fine(date('Y-m-d', strtotime('+3 days')), null, 5), 0.0);
expect('6 days late at 5/day = 30',          calculate_fine(date('Y-m-d', strtotime('-6 days')), null, 5), 30.0);
expect('fine uses the return date',          calculate_fine('2026-01-10', '2026-01-13', 5), 15.0);
expect('returned on time = no fine',         calculate_fine('2026-01-10', '2026-01-10', 5), 0.0);
expect('custom rate (10/day, 2 days) = 20',  calculate_fine('2026-01-10', '2026-01-12', 10), 20.0);

echo "== CSRF helpers\n";
$t = csrf_token();
expect('token is 64 hex characters',         (bool)preg_match('/^[a-f0-9]{64}$/', $t), true);
expect('token is stable within a session',   csrf_token(), $t);
$_POST['csrf_token'] = $t;
expect('valid token accepted',               csrf_valid(), true);
$_POST['csrf_token'] = 'forged';
expect('forged token rejected',              csrf_valid(), false);
unset($_POST['csrf_token']);
expect('missing token rejected',             csrf_valid(), false);

echo "== output escaping\n";
expect('e() escapes HTML',                   e('<script>"x"</script>'), '&lt;script&gt;&quot;x&quot;&lt;/script&gt;');
$html = post_action('/x.php', ['id' => '1"><script>'], 'Go', 'btn');
expect('post_action escapes parameters',     strpos($html, '<script>') === false, true);
expect('post_action includes the CSRF token', strpos($html, 'name="csrf_token"') !== false, true);

echo "== every internal link points to a page that exists\n";
$missing = []; $scanned = 0;
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(realpath(__DIR__ . '/..'), FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
    if ($f->getExtension() !== 'php' || strpos($f->getPathname(), DIRECTORY_SEPARATOR . 'tests' . DIRECTORY_SEPARATOR) !== false) continue;
    $scanned++;
    $code = file_get_contents($f->getPathname());
    preg_match_all('~BASE_URL(?:\s*\?>)?\s*\.?\s*[\'"]?/([A-Za-z0-9_\-/]+\.php)~', $code, $a);
    preg_match_all('~redirect\(\'([A-Za-z0-9_\-/]+\.php)~', $code, $b);
    foreach (array_merge($a[1], $b[1]) as $target) {
        if (!file_exists(__DIR__ . '/../' . $target)) $missing[$target] = basename($f->getPathname());
    }
}
expect('link checker scanned the project (' . $scanned . ' files)', $scanned > 50, true);
expect('no links to missing pages' . ($missing ? ' (' . implode(', ', array_keys($missing)) . ')' : ''), count($missing), 0);

echo "\npassed: $passed   failed: $failed\n";
exit($failed ? 1 : 0);
