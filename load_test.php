<?php
/**
 * DigiGold Load / Concurrent User Test
 * Simulates concurrent users hitting all pages.
 * Run: php load_test.php [--concurrent N] [--requests N]
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

$CONCURRENT = 5;
$REQUESTS = 20;

foreach ($argv as $i => $arg) {
    if ($i === 0) continue;
    if ($arg === '--concurrent' && isset($argv[$i + 1])) $CONCURRENT = (int)$argv[$i + 1];
    elseif ($arg === '--requests' && isset($argv[$i + 1])) $REQUESTS = (int)$argv[$i + 1];
}

$BASE_URL = 'http://localhost/clientagold';

$pages = [
    ['name' => 'login.php', 'url' => '/login.php'],
    ['name' => 'index.php', 'url' => '/index.php'],
    ['name' => 'customer/dashboard.php', 'url' => '/customer/dashboard.php'],
    ['name' => 'customer/dg_scheme_list.php', 'url' => '/customer/dg_scheme_list.php'],
    ['name' => 'customer/dg_scheme_detail.php?id=1', 'url' => '/customer/dg_scheme_detail.php?id=1'],
    ['name' => 'customer/payments.php', 'url' => '/customer/payments.php'],
    ['name' => 'admin/index.php', 'url' => '/admin/index.php'],
    ['name' => 'admin/dg_enrollments.php', 'url' => '/admin/dg_enrollments.php'],
    ['name' => 'admin/dg_payments.php', 'url' => '/admin/dg_payments.php'],
    ['name' => 'api/get_gold_rate.php', 'url' => '/api/get_gold_rate.php'],
    ['name' => 'api/schemes.php', 'url' => '/api/schemes.php'],
];

echo "\n";
echo "═══════════════════════════════════════════════════════\n";
echo "  DIGIGOLD LOAD TEST ({$CONCURRENT} concurrent, {$REQUESTS} req/page)\n";
echo "═══════════════════════════════════════════════════════\n";
echo "  Base URL: $BASE_URL\n";
echo "═══════════════════════════════════════════════════════\n\n";

function simulateConcurrent(string $url, int $concurrent, int $totalRequests): array {
    $times = [];
    $errors = 0;
    $httpCodes = [];
    $chunks = ceil($totalRequests / $concurrent);
    $chunkSize = $concurrent;
    $totalDone = 0;

    for ($round = 0; $round < $chunks && $totalDone < $totalRequests; $round++) {
        $handles = [];
        $multi = curl_multi_init();
        $batchSize = min($chunkSize, $totalRequests - $totalDone);

        for ($j = 0; $j < $batchSize; $j++) {
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => 0,
            ]);
            curl_multi_add_handle($multi, $ch);
            $handles[] = $ch;
        }

        $start = microtime(true);
        curl_multi_exec($multi, $running);
        while ($running > 0) curl_multi_select($multi, 0.1) >= 0 && curl_multi_exec($multi, $running);
        $roundTime = (microtime(true) - $start) * 1000;

        foreach ($handles as $ch) {
            $times[] = $roundTime / $batchSize;
            $httpCodes[] = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            if (curl_error($ch)) $errors++;
            curl_multi_remove_handle($multi, $ch);
            curl_close($ch);
        }
        curl_multi_close($multi);
        $totalDone += $batchSize;
    }

    sort($times);
    $count = count($times);
    $avg = array_sum($times) / $count;
    $min = $times[0];
    $max = $times[$count - 1];
    $p95Idx = (int)floor($count * 0.95);
    $p99Idx = (int)floor($count * 0.99);
    $p95 = $times[$p95Idx] ?? $max;
    $p99 = $times[$p99Idx] ?? $max;
    $successCount = count(array_filter($httpCodes, fn($c) => $c >= 200 && $c < 400));
    $successRate = round($successCount / $count * 100, 1);
    $errorRate = round($errors / $count * 100, 1);

    return [
        'avg' => round($avg, 2), 'min' => round($min, 2), 'max' => round($max, 2),
        'p95' => round($p95, 2), 'p99' => round($p99, 2),
        'success_rate' => $successRate, 'error_rate' => $errorRate, 'errors' => $errors,
    ];
}

$allResults = [];
$startAll = microtime(true);

foreach ($pages as $page) {
    $url = $BASE_URL . $page['url'];
    $name = $page['name'];
    echo sprintf("  %-45s ", substr($name, 0, 45));
    flush();

    $result = simulateConcurrent($url, $CONCURRENT, $REQUESTS);
    $allResults[$name] = $result;

    $c = $result['avg'] < 200 ? "\033[32m" : ($result['avg'] < 500 ? "\033[33m" : "\033[31m");
    $ec = $result['error_rate'] > 5 ? "\033[31m" : "\033[32m";
    printf("%s  avg:%7sms  p95:%7sms  p99:%7sms  max:%8sms  success:%s%%  errors:%s%s\n",
        $c, $result['avg'], $result['p95'], $result['p99'], $result['max'],
        $result['success_rate'], $result['error_rate'] . '%', "\033[0m");
}

$totalTime = round((microtime(true) - $startAll), 2);

echo "\n";
echo "═══════════════════════════════════════════════════════\n";
echo "  LOAD TEST SUMMARY\n";
echo "═══════════════════════════════════════════════════════\n";

$maxAvg = max(array_column($allResults, 'avg'));
$slowPages = count(array_filter($allResults, fn($r) => $r['avg'] >= 500));
$errPages = count(array_filter($allResults, fn($r) => $r['error_rate'] > 0));
$avgAll = round(array_sum(array_column($allResults, 'avg')) / count($allResults), 2);

echo "  Total pages tested   : " . count($allResults) . "\n";
echo "  Overall avg RT       : " . $avgAll . "ms\n";
echo "  Slowest page         : " . array_search($maxAvg, array_column($allResults, 'avg')) . " (" . round($maxAvg, 1) . "ms)\n";
echo "  Slow pages (>=500ms) : " . $slowPages . "\n";
echo "  Pages with errors    : " . $errPages . "\n";
echo "  Total test time      : " . $totalTime . "s\n";

echo "\n  TOP SLOWEST UNDER LOAD:\n";
arsort($allResults);
$i = 0;
foreach ($allResults as $name => $r) {
    if ($i++ >= 10) break;
    $c = $r['avg'] >= 500 ? "\033[31m" : ($r['avg'] >= 200 ? "\033[33m" : "\033[32m");
    echo sprintf("    %-40s %s%7s ms  p95:%6s  p99:%6s  max:%8s%s\n",
        substr($name, 0, 40), $c, $r['avg'], $r['p95'], $r['p99'], $r['max'], "\033[0m");
}

// Save reports
$reportDir = __DIR__ . '/performance';
if (!is_dir($reportDir)) mkdir($reportDir, 0755, true);
$timestamp = date('Y-m-d H:i:s');
$htmlFile = $reportDir . '/load_test_report_' . date('Ymd_His') . '.html';
$mdFile = $reportDir . '/load_test_report_' . date('Ymd_His') . '.md';

uksort($allResults, fn($a, $b) => $allResults[$a]['avg'] <=> $allResults[$b]['avg']);

$html = "<!DOCTYPE html><html lang=\"en\"><head><meta charset=\"UTF-8\"><title>DigiGold Load Test</title>";
$html .= "<style>*{box-sizing:border-box;margin:0;padding:0}body{font-family:'Segoe UI',sans-serif;background:#0f172a;color:#e2e8f0;padding:20px}";
$html .= ".container{max-width:1200px;margin:0 auto}h1{font-size:1.6rem;color:#fbbf24;margin-bottom:5px}";
$html .= ".subtitle{color:#94a3b8;font-size:0.8rem;margin-bottom:20px}.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:25px}";
$html .= ".card{background:#1e293b;border-radius:12px;padding:14px;border:1px solid #334155}";
$html .= ".card-label{font-size:0.65rem;text-transform:uppercase;letter-spacing:0.1em;color:#94a3b8;margin-bottom:5px}";
$html .= ".card-value{font-size:1.4rem;font-weight:700;color:#fbbf24}";
$html .= "table{width:100%;border-collapse:collapse;background:#1e293b;border-radius:12px;overflow:hidden;border:1px solid #334155;margin-bottom:20px}";
$html .= "th{background:#334155;text-align:left;padding:10px 12px;font-size:0.7rem;text-transform:uppercase;color:#94a3b8}";
$html .= "td{padding:9px 12px;border-top:1px solid #1e293b;font-size:0.8rem}tr:hover td{background:#263344}";
$html .= ".fast{color:#4ade80}.ok{color:#fbbf24}.slow{color:#f87171}.very-slow{color:#ef4444;font-weight:700}";
$html .= ".success{color:#4ade80}.error{color:#ef4444}.section-title{font-size:1rem;color:#fbbf24;margin:25px 0 10px}";
$html .= ".bar{display:flex;align-items:center;gap:10px;margin:4px 0;font-size:0.75rem}";
$html .= ".bar-label{width:280px;color:#94a3b8;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}";
$html .= ".bar-track{flex:1;height:8px;background:#0f172a;border-radius:4px;overflow:hidden}.bar-fill{height:100%;border-radius:4px}";
$html .= ".footer{text-align:center;color:#475569;font-size:0.7rem;margin-top:30px}</style></head><body>";
$html .= "<div class=\"container\"><h1>DigiGold Load Test</h1>";
$html .= "<p class=\"subtitle\">Run: {$timestamp} | {$CONCURRENT} concurrent users | {$REQUESTS} requests/page</p>";
$html .= "<div class=\"cards\">";
$html .= "<div class=\"card\"><div class=\"card-label\">Total Pages</div><div class=\"card-value\">" . count($allResults) . "</div></div>";
$html .= "<div class=\"card\"><div class=\"card-label\">Avg RT</div><div class=\"card-value\">{$avgAll}ms</div></div>";
$html .= "<div class=\"card\"><div class=\"card-label\">Slow Pages</div><div class=\"card-value\" style=\"color:#f97316\">{$slowPages}</div></div>";
$html .= "<div class=\"card\"><div class=\"card-label\">Error Pages</div><div class=\"card-value\" style=\"color:#ef4444\">{$errPages}</div></div>";
$html .= "</div><table><thead><tr><th>#</th><th>Page</th><th>Avg (ms)</th><th>P95</th><th>P99</th><th>Max</th><th>Success %</th><th>Error %</th></tr></thead><tbody>";

foreach ($allResults as $i => $r) {
    $name = array_keys($allResults)[$i];
    $avgClass = $r['avg'] < 200 ? 'fast' : ($r['avg'] < 500 ? 'ok' : ($r['avg'] < 1000 ? 'slow' : 'very-slow'));
    $errClass = $r['error_rate'] > 0 ? 'error' : 'success';
    $html .= "<tr><td>{$i}</td><td><code>{$name}</code></td>";
    $html .= "<td class=\"{$avgClass}\"><strong>{$r['avg']}</strong></td>";
    $html .= "<td>{$r['p95']}</td><td>{$r['p99']}</td><td>{$r['max']}</td>";
    $html .= "<td class=\"success\">{$r['success_rate']}%</td>";
    $html .= "<td class=\"{$errClass}\">{$r['error_rate']}%</td></tr>";
}

$html .= "</tbody></table>";
$html .= "<h2 class=\"section-title\">Response Time Under Load (top 20)</h2>";
foreach (array_slice(array_keys($allResults), 0, 20) as $name) {
    $r = $allResults[$name];
    $pct = $maxAvg > 0 ? round($r['avg'] / $maxAvg * 100, 1) : 0;
    $color = $r['avg'] < 200 ? '#4ade80' : ($r['avg'] < 500 ? '#fbbf24' : ($r['avg'] < 1000 ? '#f97316' : '#ef4444'));
    $html .= "<div class=\"bar\"><div class=\"bar-label\">{$name}</div>";
    $html .= "<div class=\"bar-track\"><div class=\"bar-fill\" style=\"width:{$pct}%;background:{$color}\"></div></div>";
    $html .= "<div style=\"color:{$color};width:70px;text-align:right\">{$r['avg']}ms</div></div>";
}

$html .= "<div class=\"footer\">DigiGold Load Test — {$timestamp}</div></div></body></html>";
file_put_contents($htmlFile, $html);
echo "\033[32m" . "\n  HTML Report saved: $htmlFile\n" . "\033[0m";

$md = "# DigiGold Load Test\n\n**Run:** {$timestamp}\n**Concurrent users:** {$CONCURRENT}\n**Requests per page:** {$REQUESTS}\n\n";
$md .= "| # | Page | Avg (ms) | P95 | P99 | Max | Success % | Error % |\n";
$md .= "|---|------|----------|-----|-----|-----|-----------|--------|\n";
foreach ($allResults as $i => $r) {
    $name = array_keys($allResults)[$i];
    $md .= "| {$i} | {$name} | {$r['avg']} | {$r['p95']} | {$r['p99']} | {$r['max']} | {$r['success_rate']}% | {$r['error_rate']}% |\n";
}
file_put_contents($mdFile, $md);
echo "\033[32m" . "  Markdown Report saved: $mdFile\n\n\033[0m";
echo "\033[32m" . "  Done!\n\n" . "\033[0m";