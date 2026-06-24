<?php
/**
 * DigiGold HTTP Performance Profiler
 * Measures response times via HTTP to give realistic end-to-end timing.
 * Run: php db_profile.php [--html] [--md]
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

$REPORT_HTML = in_array('--html', $argv);
$REPORT_MD = in_array('--md', $argv);
$BASE_URL = 'http://localhost/clientagold';

$reportDir = __DIR__ . '/performance';
if (!is_dir($reportDir)) {
    mkdir($reportDir, 0755, true);
}

$pages = [
    'customer/dashboard.php' => 'Customer Dashboard',
    'customer/dg_scheme_list.php' => 'DigiGold Scheme List',
    'customer/dg_scheme_detail.php?id=1' => 'DigiGold Scheme Detail',
    'customer/dg_my_schemes.php' => 'DigiGold My Schemes',
    'customer/payments.php' => 'Customer Payments',
    'customer/scheme_list.php' => 'Scheme List',
    'customer/scheme_detail.php?id=1' => 'Scheme Detail',
    'customer/invest_history.php' => 'Investment History',
    'customer/profile.php' => 'Customer Profile',
    'customer/support.php' => 'Customer Support',
    'admin/dg_enrollments.php' => 'Admin DG Enrollments',
    'admin/dg_payments.php' => 'Admin DG Payments',
    'admin/dg_redemptions.php' => 'Admin DG Redemptions',
    'admin/dg_schemes.php' => 'Admin DG Schemes',
    'admin/dg_gold_rates.php' => 'Admin Gold Rates',
    'admin/dg_reports.php' => 'Admin DG Reports',
    'admin/customers.php' => 'Admin Customers',
    'admin/customer_details.php?id=1' => 'Admin Customer Details',
    'admin/customer_payments.php?id=1' => 'Admin Customer Payments',
    'admin/schemes.php' => 'Admin Schemes',
    'admin/scheme_enrollments.php' => 'Admin Scheme Enrollments',
    'admin/scheme_redemptions.php' => 'Admin Scheme Redemptions',
    'admin/gold_investments.php' => 'Admin Gold Investments',
    'admin/payments.php' => 'Admin Payments',
    'admin/reportss.php' => 'Admin Reports',
    'admin/system_logs.php' => 'Admin System Logs',
    'admin/support.php' => 'Admin Support',
    'api/get_gold_rate.php' => 'API Get Gold Rate',
    'api/customers.php' => 'API Customers',
    'api/schemes.php' => 'API Schemes',
    'api/payments.php' => 'API Payments',
    'cron/dg_cron.php' => 'Cron DigiGold',
];

echo "\n";
echo "═══════════════════════════════════════════════════════\n";
echo "  DIGIGOLD HTTP PERFORMANCE PROFILER\n";
echo "═══════════════════════════════════════════════════════\n";
echo "  Base URL: $BASE_URL\n\n";

$allResults = [];
$slowestPage = ['label' => '', 'avg_ms' => 0];

foreach ($pages as $page => $label) {
    echo sprintf("  %-45s ", substr($label, 0, 45));
    flush();

    $times = [];
    $httpCode = 0;
    $validRuns = 0;

    for ($run = 0; $run < 3; $run++) {
        $start = microtime(true);
        $ch = curl_init($BASE_URL . '/' . $page);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
        ]);
        $response = curl_exec($ch);
        $time = (microtime(true) - $start) * 1000;
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if (!$error && $httpCode < 500) {
            $times[] = $time;
            $validRuns++;
        }
    }

    if ($validRuns > 0) {
        sort($times);
        $avg = round(array_sum($times) / count($times), 1);
        $min = round($times[0], 1);
        $max = round($times[count($times) - 1], 1);
        $p95Idx = (int)ceil(count($times) * 0.95) - 1;
        $p95 = round($times[$p95Idx], 1);
        if ($avg > $slowestPage['avg_ms']) {
            $slowestPage = ['label' => $label, 'avg_ms' => $avg];
        }
    } else {
        $avg = $min = $max = $p95 = 0;
    }

    $allResults[$page] = [
        'label' => $label,
        'http_code' => $httpCode,
        'avg_ms' => $avg,
        'min_ms' => $min,
        'max_ms' => $max,
        'p95_ms' => $p95,
        'valid_runs' => $validRuns,
    ];

    $status = ($httpCode >= 400) ? 'ERR' : ($avg > 500 ? 'SLOW' : 'OK');
    $color = ($httpCode >= 400) ? "\033[31m" : ($avg > 500 ? "\033[33m" : "\033[32m");
    $reset = "\033[0m";
    echo sprintf("%s  Avg:%7.1fms  Min:%6.1f  P95:%7.1f  %s%s\n", $color, $avg, $min, $p95, $status, $reset);
}

echo "\n";
echo "═══════════════════════════════════════════════════════\n";
echo "  SUMMARY\n";
echo "═══════════════════════════════════════════════════════\n";

$slowPages = array_filter($allResults, fn($r) => $r['avg_ms'] > 500);
$errorPages = array_filter($allResults, fn($r) => $r['http_code'] >= 400);
$avgTimes = array_filter($allResults, fn($r) => $r['http_code'] < 400);
$validAvgTimes = array_column($avgTimes, 'avg_ms');
$overallAvg = count($validAvgTimes) > 0 ? round(array_sum($validAvgTimes) / count($validAvgTimes), 1) : 0;
echo "  Pages tested              : " . count($avgTimes) . " / " . count($allResults) . "\n";
echo "  Overall avg response     : {$overallAvg}ms\n";
echo "  Slowest page             : {$slowestPage['label']} ({$slowestPage['avg_ms']}ms)\n";
echo "  Slow pages (>500ms)      : " . count($slowPages) . "\n";
echo "  Error pages (>=400)      : " . count($errorPages) . "\n";

if (!empty($slowPages)) {
    echo "\n  SLOW PAGES:\n";
    foreach ($slowPages as $r) {
        echo sprintf("    %-35s  %7.1fms\n", $r['label'], $r['avg_ms']);
    }
}

if (!empty($errorPages)) {
    echo "\n  ERROR PAGES:\n";
    foreach ($errorPages as $r) {
        echo sprintf("    %-35s  HTTP %d\n", $r['label'], $r['http_code']);
    }
}

$timestamp = date('Y-m-d H:i:s');
$htmlFile = $reportDir . '/http_profile_' . date('Ymd_His') . '.html';
$mdFile = $reportDir . '/http_profile_' . date('Ymd_His') . '.md';

usort($allResults, fn($a, $b) => $b['avg_ms'] <=> $a['avg_ms']);

$html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>DigiGold HTTP Performance Profile</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Segoe UI',sans-serif;background:#0f172a;color:#e2e8f0;padding:20px}
.container{max-width:1400px;margin:0 auto}
h1{font-size:1.6rem;color:#fbbf24;margin-bottom:5px}
.subtitle{color:#94a3b8;font-size:0.8rem;margin-bottom:25px}
table{width:100%;border-collapse:collapse;background:#1e293b;border-radius:12px;overflow:hidden;border:1px solid #334155;margin-bottom:30px}
th{background:#334155;text-align:left;padding:10px 12px;font-size:0.7rem;text-transform:uppercase;letter-spacing:0.05em;color:#94a3b8;position:sticky;top:0}
td{padding:9px 12px;border-top:1px solid #1e293b;font-size:0.8rem}
tr:hover td{background:#263344}
.fast{color:#4ade80}.ok{color:#fbbf24}.slow{color:#f87171}
.section-title{font-size:1rem;color:#fbbf24;margin:25px 0 10px}
.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:25px}
.card{background:#1e293b;border-radius:12px;padding:14px;border:1px solid #334155}
.card-label{font-size:0.65rem;text-transform:uppercase;letter-spacing:0.1em;color:#94a3b8;margin-bottom:5px}
.card-value{font-size:1.4rem;font-weight:700;color:#fbbf24}
.footer{text-align:center;color:#475569;font-size:0.7rem;margin-top:30px}
</style>
</head>
<body>
<div class="container">
<h1>DigiGold HTTP Performance Profile</h1>
<p class="subtitle">Run: {$timestamp} | Base URL: {$BASE_URL}</p>
HTML;

$validResults = array_filter($allResults, fn($r) => $r['http_code'] < 400);
$totalPages = count($validResults ?: $allResults);
$totalSlow = count($slowPages);
$totalError = count($errorPages);
$overallAvgAll = $totalPages > 0 ? round(array_sum(array_column($validResults ?: $allResults, 'avg_ms')) / $totalPages, 1) : 0;

$html .= <<<HTML
<div class="cards">
  <div class="card"><div class="card-label">Pages Tested</div><div class="card-value">{$totalPages}</div></div>
  <div class="card"><div class="card-label">Overall Avg</div><div class="card-value">{$overallAvgAll}ms</div></div>
  <div class="card"><div class="card-label">Slow Pages</div><div class="card-value" style="color:#f97316">{$totalSlow}</div></div>
  <div class="card"><div class="card-label">Error Pages</div><div class="card-value" style="color:#f87171">{$totalError}</div></div>
</div>

<h2 class="section-title">All Pages by Response Time</h2>
<table>
<thead><tr><th>#</th><th>Page</th><th>Avg (ms)</th><th>Min (ms)</th><th>P95 (ms)</th><th>Max (ms)</th><th>HTTP</th></tr></thead>
<tbody>
HTML;

foreach ($allResults as $i => $r) {
    $tClass = $r['avg_ms'] > 500 ? 'slow' : ($r['avg_ms'] > 200 ? 'ok' : 'fast');
    $httpClass = $r['http_code'] >= 400 ? 'slow' : 'fast';
    $html .= "<tr><td>{$i}</td><td><code>{$r['label']}</code></td><td class=\"{$tClass}\">{$r['avg_ms']}</td><td>{$r['min_ms']}</td><td>{$r['p95_ms']}</td><td>{$r['max_ms']}</td><td class=\"{$httpClass}\">{$r['http_code']}</td></tr>\n";
}

$html .= "</tbody></table><div class=\"footer\">DigiGold HTTP Performance Profile — {$timestamp}</div></div></body></html>";
file_put_contents($htmlFile, $html);
echo "\n  HTML Report saved: $htmlFile\n";

$md = "# DigiGold HTTP Performance Profile\n\n**Run:** {$timestamp}\n\n";
$md .= "| # | Page | Avg (ms) | Min | P95 | Max | HTTP |\n";
$md .= "|---|------|----------|-----|-----|-----|------|\n";
foreach ($allResults as $i => $r) {
    $md .= "| {$i} | {$r['label']} | {$r['avg_ms']} | {$r['min_ms']} | {$r['p95_ms']} | {$r['max_ms']} | {$r['http_code']} |\n";
}
file_put_contents($mdFile, $md);
echo "  Markdown Report saved: $mdFile\n\n";
echo "  Done!\n\n";