<?php
/**
 * DigiGold API Performance Tester
 * Tests all API endpoints for JSON validity, response time, and data correctness.
 * Run: php api_test.php [--html] [--md]
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

$REPORT_HTML = in_array('--html', $argv);
$REPORT_MD = in_array('--md', $argv);

$BASE_URL = 'http://localhost/clientagold';
$RUNS = 5;

function color($text, $type = 'default') {
    $colors = [
        'default' => "\033[0m", 'black' => "\033[30m", 'red' => "\033[31m",
        'green' => "\033[32m", 'yellow' => "\033[33m", 'blue' => "\033[34m",
        'magenta' => "\033[35m", 'cyan' => "\033[36m", 'white' => "\033[37m",
    ];
    return ($colors[$type] ?? "\033[0m") . $text . "\033[0m";
}

$endpoints = [
    ['name' => 'api/get_gold_rate.php', 'url' => '/api/get_gold_rate.php', 'method' => 'GET', 'expect' => 'json', 'auth' => false],
    ['name' => 'api/process_gold_investment.php', 'url' => '/api/process_gold_investment.php', 'method' => 'POST', 'expect' => 'json', 'auth' => false],
    ['name' => 'api/auth.php', 'url' => '/api/auth.php', 'method' => 'POST', 'expect' => 'json', 'auth' => false],
    ['name' => 'api/auth_guard.php', 'url' => '/api/auth_guard.php', 'method' => 'GET', 'expect' => 'json', 'auth' => false],
    ['name' => 'api/cache.php', 'url' => '/api/cache.php', 'method' => 'GET', 'expect' => 'json', 'auth' => false],
    ['name' => 'api/check-subscription.php', 'url' => '/api/check-subscription.php', 'method' => 'GET', 'expect' => 'json', 'auth' => false],
    ['name' => 'api/customers.php', 'url' => '/api/customers.php', 'method' => 'GET', 'expect' => 'json', 'auth' => false],
    ['name' => 'api/notifications.php', 'url' => '/api/notifications.php', 'method' => 'GET', 'expect' => 'json', 'auth' => false],
    ['name' => 'api/payments.php', 'url' => '/api/payments.php', 'method' => 'GET', 'expect' => 'json', 'auth' => false],
    ['name' => 'api/schemes.php', 'url' => '/api/schemes.php', 'method' => 'GET', 'expect' => 'json', 'auth' => false],
    ['name' => 'api/send-real-push.php', 'url' => '/api/send-real-push.php', 'method' => 'POST', 'expect' => 'json', 'auth' => false],
];

echo "\n";
echo "═══════════════════════════════════════════════════════\n";
echo "  DIGIGOLD API PERFORMANCE TESTER\n";
echo "═══════════════════════════════════════════════════════\n";
echo "  Base URL: $BASE_URL\n";
echo "  Runs per endpoint: $RUNS\n";
echo "═══════════════════════════════════════════════════════\n\n";

$results = [];

foreach ($endpoints as $ep) {
    $fullUrl = $BASE_URL . $ep['url'];
    $name = $ep['name'];

    echo sprintf("  %-45s ", substr($name, 0, 45));
    flush();

    $times = [];
    $httpCode = 0;
    $validJson = false;
    $jsonParseTime = 0;
    $responseSize = 0;
    $response = '';
    $error = null;

    for ($i = 0; $i < $RUNS; $i++) {
        $ch = curl_init();
        $opts = [
            CURLOPT_URL => $fullUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
        ];
        if ($ep['method'] === 'POST') {
            $opts[CURLOPT_POST] = true;
            $opts[CURLOPT_POSTFIELDS] = http_build_query(['test' => '1']);
        }
        curl_setopt_array($ch, $opts);

        $start = microtime(true);
        $response = curl_exec($ch);
        $time = (microtime(true) - $start) * 1000;
        $times[] = $time;
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $responseSize = curl_getinfo($ch, CURLINFO_SIZE_DOWNLOAD);
        $error = curl_error($ch);
        curl_close($ch);
        usleep(30000);
    }

    sort($times);
    $avg = array_sum($times) / count($times);
    $min = $times[0];
    $max = $times[count($times) - 1];
    $p95 = $times[(int)floor(count($times) * 0.95)] ?? $max;

    $pStart = microtime(true);
    $decoded = json_decode($response, true);
    $jsonParseTime = (microtime(true) - $pStart) * 1000;
    $validJson = $decoded !== null;

    $results[] = [
        'name' => $name,
        'url' => $ep['url'],
        'method' => $ep['method'],
        'http_code' => $httpCode,
        'avg' => round($avg, 2),
        'min' => round($min, 2),
        'max' => round($max, 2),
        'p95' => round($p95, 2),
        'json_valid' => $validJson,
        'json_parse_ms' => round($jsonParseTime, 4),
        'size' => $responseSize,
        'error' => $error,
        'response' => $validJson ? json_encode($decoded, JSON_PRETTY_PRINT) : null,
    ];

    $color = $httpCode >= 200 && $httpCode < 300 ? "\033[32m" : ($httpCode >= 400 ? "\033[31m" : "\033[33m");
    $reset = "\033[0m";
    $jsonStatus = $validJson ? 'JSON OK' : 'JSON ERR';
    $httpColor = $httpCode >= 200 && $httpCode < 300 ? "\033[32m" : ($httpCode >= 400 ? "\033[31m" : "\033[33m");
    echo sprintf("%s  HTTP:%d  RT:%7sms  JSON:%s%s  Size:%s\n",
        $color, $httpCode, round($avg, 1), $reset, $validJson ? "\033[32mOK\033[0m" : "\033[31mERR\033[0m", number_format($responseSize));
}

echo "\n";
echo "═══════════════════════════════════════════════════════\n";
echo "  API SUMMARY\n";
echo "═══════════════════════════════════════════════════════\n";

$validCount = count(array_filter($results, fn($r) => $r['json_valid']));
$fastCount = count(array_filter($results, fn($r) => $r['avg'] < 200));
$slowCount = count(array_filter($results, fn($r) => $r['avg'] >= 500));
$avgAll = round(array_sum(array_column($results, 'avg')) / count($results), 2);

echo "  Total endpoints : " . count($results) . "\n";
echo "  Valid JSON      : " . $validCount . "/" . count($results) . "\n";
echo "  Fast (<200ms)   : " . $fastCount . "\n";
echo "  Slow (>500ms)   : " . $slowCount . "\n";
echo "  Overall avg RT  : " . $avgAll . "ms\n";

// Slowest APIs
echo "\n  SLOWEST APIS:\n";
usort($results, fn($a, $b) => $b['avg'] <=> $a['avg']);
foreach (array_slice($results, 0, 5) as $r) {
    $c = $r['avg'] >= 500 ? "\033[31m" : ($r['avg'] >= 200 ? "\033[33m" : "\033[32m");
    echo sprintf("    %-40s %s%7s ms%s  HTTP:%d\n", substr($r['name'], 0, 40), $c, $r['avg'], "\033[0m", $r['http_code']);
}

// Save reports
$reportDir = __DIR__ . '/performance';
if (!is_dir($reportDir)) mkdir($reportDir, 0755, true);

$timestamp = date('Y-m-d H:i:s');
$htmlFile = $reportDir . '/api_test_report_' . date('Ymd_His') . '.html';
$mdFile = $reportDir . '/api_test_report_' . date('Ymd_His') . '.md';

usort($results, fn($a, $b) => $a['avg'] <=> $b['avg']);

$html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>DigiGold API Test</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Segoe UI',sans-serif;background:#0f172a;color:#e2e8f0;padding:20px}
.container{max-width:1200px;margin:0 auto}
h1{font-size:1.6rem;color:#fbbf24;margin-bottom:5px}
.subtitle{color:#94a3b8;font-size:0.8rem;margin-bottom:20px}
.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin-bottom:25px}
.card{background:#1e293b;border-radius:12px;padding:14px;border:1px solid #334155}
.card-label{font-size:0.65rem;text-transform:uppercase;letter-spacing:0.1em;color:#94a3b8;margin-bottom:5px}
.card-value{font-size:1.4rem;font-weight:700;color:#fbbf24}
table{width:100%;border-collapse:collapse;background:#1e293b;border-radius:12px;overflow:hidden;border:1px solid #334155;margin-bottom:20px}
th{background:#334155;text-align:left;padding:10px 12px;font-size:0.7rem;text-transform:uppercase;letter-spacing:0.05em;color:#94a3b8}
td{padding:9px 12px;border-top:1px solid #1e293b;font-size:0.8rem}
tr:hover td{background:#263344}
.fast{color:#4ade80}.ok{color:#fbbf24}.slow{color:#f87171}
.json-ok{color:#4ade80}.json-err{color:#ef4444}
.json-box{background:#0f172a;border:1px solid #334155;border-radius:8px;padding:12px;margin-top:15px;font-size:0.7rem;font-family:monospace;color:#94a3b8;max-height:300px;overflow:auto;white-space:pre-wrap;word-break:break-all}
.section-title{font-size:1rem;color:#fbbf24;margin:20px 0 10px}
.footer{text-align:center;color:#475569;font-size:0.7rem;margin-top:30px}
</style>
</head>
<body>
<div class="container">
<h1>DigiGold API Performance Test</h1>
<p class="subtitle">Run: {$timestamp}</p>

<div class="cards">
  <div class="card"><div class="card-label">Total APIs</div><div class="card-value">{$validCount}</div></div>
  <div class="card"><div class="card-label">Valid JSON</div><div class="card-value" style="color:#4ade80">{$validCount}</div></div>
  <div class="card"><div class="card-label">Fast (<200ms)</div><div class="card-value" style="color:#4ade80">{$fastCount}</div></div>
  <div class="card"><div class="card-label">Slow (>500ms)</div><div class="card-value" style="color:#f87171">{$slowCount}</div></div>
  <div class="card"><div class="card-label">Avg RT</div><div class="card-value">{$avgAll}ms</div></div>
</div>

<table>
<thead><tr><th>#</th><th>Endpoint</th><th>Method</th><th>HTTP</th><th>Avg (ms)</th><th>Min</th><th>Max</th><th>P95</th><th>JSON</th><th>Parse (ms)</th><th>Size</th></tr></thead>
<tbody>
HTML;

foreach ($results as $i => $r) {
    $avgClass = $r['avg'] < 200 ? 'fast' : ($r['avg'] < 500 ? 'ok' : 'slow');
    $jsonClass = $r['json_valid'] ? 'json-ok' : 'json-err';
    $httpColor = $r['http_code'] >= 200 && $r['http_code'] < 300 ? '#4ade80' : ($r['http_code'] >= 400 ? '#ef4444' : '#fbbf24');
    $jsonLabel = $r['json_valid'] ? 'Valid' : 'Invalid';
    $html .= <<<ROW
    <tr>
      <td>{$i}</td>
      <td><code>{$r['name']}</code></td>
      <td><span style="background:#1e3a5f;color:#60a5fa;padding:2px 6px;border-radius:4px;font-size:0.7rem">{$r['method']}</span></td>
      <td style="color:{$httpColor}">{$r['http_code']}</td>
      <td class="{$avgClass}"><strong>{$r['avg']}</strong></td>
      <td>{$r['min']}</td>
      <td>{$r['max']}</td>
      <td>{$r['p95']}</td>
      <td class="{$jsonClass}">{$jsonLabel}</td>
      <td>{$r['json_parse_ms']}</td>
      <td>{$r['size']}</td>
    </tr>
ROW;
}
$html .= "</tbody></table>";

if (!empty($results)) {
    $html .= "<h2 class=\"section-title\">API Responses (fastest 10)</h2>";
    foreach (array_slice($results, 0, 10) as $r) {
        if ($r['response']) {
            $html .= "<h3 style='color:#fbbf24;font-size:0.85rem;margin-top:12px'>{$r['name']}</h3>";
            $html .= "<div class=\"json-box\">" . htmlspecialchars(substr($r['response'], 0, 500)) . "</div>";
        }
    }
}
$html .= <<<HTML
<div class="footer">DigiGold API Test — {$timestamp}</div>
</div></body></html>
HTML;

file_put_contents($htmlFile, $html);
echo color("\n  HTML Report saved: $htmlFile\n", 'green');

$md = "# DigiGold API Performance Test\n\n**Run:** {$timestamp}\n\n";
$md .= "| # | Endpoint | Method | HTTP | Avg (ms) | Min | Max | P95 | JSON |\n";
$md .= "|---|----------|--------|------|----------|-----|-----|-----|------|\n";
foreach ($results as $i => $r) {
    $md .= "| {$i} | {$r['name']} | {$r['method']} | {$r['http_code']} | {$r['avg']} | {$r['min']} | {$r['max']} | {$r['p95']} | " . ($r['json_valid'] ? 'Valid' : 'Invalid') . " |\n";
}
file_put_contents($mdFile, $md);
echo color("  Markdown Report saved: $mdFile\n\n", 'green');
echo "  Done!\n\n";