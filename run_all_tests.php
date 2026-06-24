<?php
/**
 * DigiGold Performance Test Suite
 * Runs all performance tests: syntax check, HTTP benchmark, API test, load test, DB profile, cron benchmark.
 * Run: php run_all_tests.php [--skip-tests "benchmark,api,load,db,cron,syntax"]
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

$skip = [];
foreach ($argv as $i => $arg) {
    if ($i === 0) continue;
    if ($arg === '--skip-tests' && isset($argv[$i + 1])) {
        $skip = explode(',', $argv[$i + 1]);
    }
}

$BASE_URL = 'http://localhost/clientagold';
$REPORT_DIR = __DIR__ . '/performance';
if (!is_dir($REPORT_DIR)) mkdir($REPORT_DIR, 0755, true);
$TIMESTAMP = date('Y-m-d H:i:s');
$RUN_ID = date('Ymd_His');

echo "\n";
echo "═══════════════════════════════════════════════════════════════════\n";
echo "  DIGIGOLD PERFORMANCE TEST SUITE\n";
echo "═══════════════════════════════════════════════════════════════════\n";
echo "  Base URL    : $BASE_URL\n";
echo "  Report dir  : $REPORT_DIR\n";
echo "  Run ID      : $RUN_ID\n";
echo "  Started     : $TIMESTAMP\n";
echo "═══════════════════════════════════════════════════════════════════\n\n";

$allResults = [];
$suiteStart = microtime(true);

// ── 1. Syntax Check ─────────────────────────────────────────────────────
if (!in_array('syntax', $skip)) {
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "  [1/6] SYNTAX & LINT CHECK\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    $out = shell_exec('php ' . __DIR__ . '/syntax_check.php 2>&1');
    preg_match('/Passed\s*:\s*(\d+)/', $out, $m);
    $passed = $m[1] ?? '?';
    preg_match('/Failed\s*:\s*(\d+)/', $out, $m);
    $failed = $m[1] ?? '?';
    echo "  → Passed: \033[32m{$passed}\033[0m  Failed: " . ($failed > 0 ? "\033[31m{$failed}\033[0m" : "\033[32m0\033[0m") . "\n";
    $allResults['syntax'] = ['passed' => (int)$passed, 'failed' => (int)$failed];
}

// ── 2. HTTP Benchmark ────────────────────────────────────────────────────
if (!in_array('benchmark', $skip)) {
    echo "\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "  [2/6] HTTP RESPONSE TIME BENCHMARK\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    $out = shell_exec('php ' . __DIR__ . '/benchmark.php 2>&1');
    preg_match('/Passed\s*:\s*(\d+)/', $out, $m);
    $passed = $m[1] ?? '?';
    preg_match('/Failed\s*:\s*(\d+)/', $out, $m);
    $failed = $m[1] ?? '?';
    preg_match('/Slow \(>500ms\):\s*(\d+)/', $out, $m);
    $slow = $m[1] ?? '0';
    echo "  → Passed: \033[32m{$passed}\033[0m  Failed: " . ($failed > 0 ? "\033[31m{$failed}\033[0m" : "\033[32m0\033[0m") . "  Slow: " . ($slow > 0 ? "\033[33m{$slow}\033[0m" : "\033[32m0\033[0m") . "\n";
    $allResults['benchmark'] = ['passed' => (int)$passed, 'failed' => (int)$failed, 'slow' => (int)$slow];
}

// ── 3. API Test ──────────────────────────────────────────────────────────
if (!in_array('api', $skip)) {
    echo "\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "  [3/6] API PERFORMANCE TEST\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    $out = shell_exec('php ' . __DIR__ . '/api_test.php 2>&1');
    preg_match('/Valid JSON\s*:\s*(\d+)/', $out, $m);
    $validJson = $m[1] ?? '?';
    preg_match('/Fast \(<200ms\)\s*:\s*(\d+)/', $out, $m);
    $fast = $m[1] ?? '?';
    preg_match('/Slow \(>500ms\)\s*:\s*(\d+)/', $out, $m);
    $slow = $m[1] ?? '0';
    echo "  → Valid JSON: \033[32m{$validJson}\033[0m  Fast: \033[32m{$fast}\033[0m  Slow: " . ($slow > 0 ? "\033[31m{$slow}\033[0m" : "\033[32m0\033[0m") . "\n";
    $allResults['api'] = ['valid_json' => (int)$validJson, 'fast' => (int)$fast, 'slow' => (int)$slow];
}

// ── 4. Load Test ────────────────────────────────────────────────────────
if (!in_array('load', $skip)) {
    echo "\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "  [4/6] LOAD / CONCURRENT TEST\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    $out = shell_exec('php ' . __DIR__ . '/load_test.php 2>&1');
    preg_match('/Slow pages \(>=500ms\)\s*:\s*(\d+)/', $out, $m);
    $slow = $m[1] ?? '0';
    preg_match('/Pages with errors\s*:\s*(\d+)/', $out, $m);
    $errPages = $m[1] ?? '0';
    echo "  → Slow pages: " . ($slow > 0 ? "\033[33m{$slow}\033[0m" : "\033[32m0\033[0m") . "  Error pages: " . ($errPages > 0 ? "\033[31m{$errPages}\033[0m" : "\033[32m0\033[0m") . "\n";
    $allResults['load'] = ['slow_pages' => (int)$slow, 'error_pages' => (int)$errPages];
}

// ── 5. DB Profile ───────────────────────────────────────────────────────
if (!in_array('db', $skip)) {
    echo "\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "  [5/6] DATABASE QUERY PROFILE\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    $out = shell_exec('php ' . __DIR__ . '/db_profile.php 2>&1');
    preg_match('/Slowest page\s*:\s*.*\s+\((\d+\.?\d*)ms\)/', $out, $m);
    $slowestMs = $m[1] ?? '0';
    preg_match('/Total Slow Queries\s*:\s*(\d+)/', $out, $m);
    $totalSlow = $m[1] ?? '0';
    echo "  → Slowest page: " . ($slowestMs > 200 ? "\033[33m{$slowestMs}ms\033[0m" : "\033[32m{$slowestMs}ms\033[0m") . "  Slow queries: " . ($totalSlow > 0 ? "\033[33m{$totalSlow}\033[0m" : "\033[32m0\033[0m") . "\n";
    $allResults['db'] = ['slowest_ms' => (float)$slowestMs, 'total_slow' => (int)$totalSlow];
}

// ── 6. Cron Benchmark ────────────────────────────────────────────────────
if (!in_array('cron', $skip)) {
    echo "\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "  [6/6] CRON BENCHMARK\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    $out = shell_exec('php ' . __DIR__ . '/cron_benchmark.php 2>&1');
    preg_match('/Avg time\s*:\s*(\d+\.?\d*)/', $out, $m);
    $avgMs = $m[1] ?? '0';
    echo "  → Avg execution: " . ($avgMs > 500 ? "\033[33m{$avgMs}ms\033[0m" : "\033[32m{$avgMs}ms\033[0m") . "\n";
    $allResults['cron'] = ['avg_ms' => (float)$avgMs];
}

$totalTime = round((microtime(true) - $suiteStart), 1);

// ── Final Summary ──────────────────────────────────────────────────────────
echo "\n";
echo "═══════════════════════════════════════════════════════════════════\n";
echo "  OVERALL SUMMARY\n";
echo "═══════════════════════════════════════════════════════════════════\n";
echo "  Total time     : " . $totalTime . "s\n";

$score = 0;
$score += ($allResults['syntax']['passed'] ?? 0);
$score += ($allResults['benchmark']['passed'] ?? 0);
$score += ($allResults['api']['valid_json'] ?? 0);
$score += ($allResults['load']['error_pages'] ?? 0) === 0 ? 10 : 0;
$score += ($allResults['db']['total_slow'] ?? 0) === 0 ? 10 : 0;
$score += ($allResults['cron']['avg_ms'] ?? 0) < 500 ? 10 : 0;

echo "  Health score   : {$score}/100\n";
echo "═══════════════════════════════════════════════════════════════════\n";
echo "\n  Reports saved to: $REPORT_DIR\n";
echo "\n  Run individual tests:\n";
echo "    php benchmark.php\n";
echo "    php api_test.php\n";
echo "    php load_test.php\n";
echo "    php db_profile.php\n";
echo "    php syntax_check.php\n";
echo "    php cron_benchmark.php\n\n";
echo "  Done!\n\n";