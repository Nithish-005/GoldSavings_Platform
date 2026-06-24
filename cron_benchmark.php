<?php
/**
 * DigiGold Cron Benchmark
 * Measures CLI execution time and memory usage of cron/dg_cron.php
 * Run: php cron_benchmark.php [--runs N]
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

$RUNS = 5;
foreach ($argv as $i => $arg) {
    if ($i === 0) continue;
    if ($arg === '--runs' && isset($argv[$i + 1])) $RUNS = (int)$argv[$i + 1];
}

echo "\n";
echo "═══════════════════════════════════════════════════════\n";
echo "  DIGIGOLD CRON BENCHMARK\n";
echo "═══════════════════════════════════════════════════════\n";
echo "  Script: cron/dg_cron.php\n";
echo "  Runs  : $RUNS\n";
echo "═══════════════════════════════════════════════════════\n\n";

$times = [];
$memories = [];

for ($i = 0; $i < $RUNS; $i++) {
    echo sprintf("  Run %d/%d... ", $i + 1, $RUNS);
    flush();

    $startMem = memory_get_usage();
    $start = microtime(true);

    ob_start();
    include __DIR__ . '/cron/dg_cron.php';
    ob_end_clean();

    $execTime = (microtime(true) - $start) * 1000;
    $memUsed = memory_get_usage() - $startMem;
    $peakMem = memory_get_peak_usage();

    $times[] = $execTime;
    $memories[] = $memUsed;

    $color = $execTime < 500 ? "\033[32m" : ($execTime < 2000 ? "\033[33m" : "\033[31m");
    printf("%s%.1f ms%s  |  Memory: %.2f MB  |  Peak: %.2f MB\n",
        $color, $execTime, "\033[0m",
        round($memUsed / 1024 / 1024, 2),
        round($peakMem / 1024 / 1024, 2));
}

sort($times);
$avg = array_sum($times) / count($times);
$min = $times[0];
$max = $times[count($times) - 1];
$p95 = $times[(int)floor(count($times) * 0.95)];
$avgMem = round(array_sum($memories) / count($memories) / 1024 / 1024, 2);

echo "\n";
echo "═══════════════════════════════════════════════════════\n";
echo "  SUMMARY\n";
echo "═══════════════════════════════════════════════════════\n";
echo "  Runs       : $RUNS\n";
echo "  Avg time   : " . round($avg, 1) . " ms\n";
echo "  Min time   : " . round($min, 1) . " ms\n";
echo "  Max time   : " . round($max, 1) . " ms\n";
echo "  P95 time   : " . round($p95, 1) . " ms\n";
echo "  Avg memory : {$avgMem} MB\n";
echo "  Status     : ";
if ($avg < 500) echo "\033[32mFAST\033[0m\n";
elseif ($avg < 2000) echo "\033[33mOK\033[0m\n";
else echo "\033[31mSLOW\033[0m\n";
echo "═══════════════════════════════════════════════════════\n";

// Save reports
$reportDir = __DIR__ . '/performance';
if (!is_dir($reportDir)) mkdir($reportDir, 0755, true);
$timestamp = date('Y-m-d H:i:s');
$htmlFile = $reportDir . '/cron_benchmark_' . date('Ymd_His') . '.html';
$mdFile = $reportDir . '/cron_benchmark_' . date('Ymd_His') . '.md';

$statusColor = $avg < 500 ? '#4ade80' : ($avg < 2000 ? '#fbbf24' : '#ef4444');
$statusLabel = $avg < 500 ? 'FAST' : ($avg < 2000 ? 'OK' : 'SLOW');

$html = "<!DOCTYPE html><html lang=\"en\"><head><meta charset=\"UTF-8\"><title>DigiGold Cron Benchmark</title>";
$html .= "<style>*{box-sizing:border-box;margin:0;padding:0}body{font-family:'Segoe UI',sans-serif;background:#0f172a;color:#e2e8f0;padding:20px}";
$html .= ".container{max-width:800px;margin:0 auto}h1{font-size:1.6rem;color:#fbbf24;margin-bottom:5px}";
$html .= ".subtitle{color:#94a3b8;font-size:0.8rem;margin-bottom:20px}.cards{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:25px}";
$html .= ".card{background:#1e293b;border-radius:12px;padding:14px;border:1px solid #334155}";
$html .= ".card-label{font-size:0.65rem;text-transform:uppercase;letter-spacing:0.1em;color:#94a3b8;margin-bottom:5px}";
$html .= ".card-value{font-size:1.4rem;font-weight:700;color:#fbbf24}";
$html .= "table{width:100%;border-collapse:collapse;background:#1e293b;border-radius:12px;overflow:hidden;border:1px solid #334155;margin-bottom:20px}";
$html .= "th{background:#334155;text-align:left;padding:10px 12px;font-size:0.7rem;text-transform:uppercase;color:#94a3b8}";
$html .= "td{padding:9px 12px;border-top:1px solid #1e293b;font-size:0.8rem}tr:hover td{background:#263344}";
$html .= ".fast{color:#4ade80}.ok{color:#fbbf24}.slow{color:#ef4444}.footer{text-align:center;color:#475569;font-size:0.7rem;margin-top:30px}";
$html .= ".bar-chart{margin-top:20px}.bar-row{display:flex;align-items:center;gap:10px;margin:6px 0;font-size:0.8rem}";
$html .= ".bar-label{width:100px;color:#94a3b8}.bar-track{flex:1;height:10px;background:#0f172a;border-radius:5px;overflow:hidden}.bar-fill{height:100%;border-radius:5px}";
$html .= "</style></head><body>";
$html .= "<div class=\"container\"><h1>DigiGold Cron Benchmark</h1>";
$html .= "<p class=\"subtitle\">Run: {$timestamp} | Script: cron/dg_cron.php | Runs: {$RUNS}</p>";
$html .= "<div class=\"cards\">";
$html .= "<div class=\"card\"><div class=\"card-label\">Avg Time</div><div class=\"card-value\">" . round($avg, 1) . "ms</div></div>";
$html .= "<div class=\"card\"><div class=\"card-label\">Min Time</div><div class=\"card-value\">" . round($min, 1) . "ms</div></div>";
$html .= "<div class=\"card\"><div class=\"card-label\">Max Time</div><div class=\"card-value\">" . round($max, 1) . "ms</div></div>";
$html .= "<div class=\"card\"><div class=\"card-label\">Avg Memory</div><div class=\"card-value\">{$avgMem}MB</div></div>";
$html .= "</div>";
$html .= "<table><thead><tr><th>Run</th><th>Exec Time (ms)</th><th>Memory Used</th><th>Status</th></tr></thead><tbody>";
foreach ($times as $i => $t) {
    $c = $t < 500 ? 'fast' : ($t < 2000 ? 'ok' : 'slow');
    $html .= "<tr><td>" . ($i + 1) . "</td><td class=\"{$c}\">" . round($t, 1) . "</td>";
    $html .= "<td>" . round($memories[$i] / 1024 / 1024, 2) . " MB</td>";
    $html .= "<td class=\"{$c}\">" . ($t < 500 ? 'FAST' : ($t < 2000 ? 'OK' : 'SLOW')) . "</td></tr>";
}
$html .= "</tbody></table>";
$html .= "<h2 style='color:#fbbf24;font-size:1rem;margin-top:20px'>Execution Time Distribution</h2>";
$html .= "<div class=\"bar-chart\">";
foreach ($times as $i => $t) {
    $pct = $max > 0 ? round($t / $max * 100, 1) : 0;
    $color = $t < 500 ? '#4ade80' : ($t < 2000 ? '#fbbf24' : '#ef4444');
    $html .= "<div class=\"bar-row\"><div class=\"bar-label\">Run " . ($i + 1) . "</div>";
    $html .= "<div class=\"bar-track\"><div class=\"bar-fill\" style=\"width:{$pct}%;background:{$color}\"></div></div>";
    $html .= "<div style=\"color:{$color};width:80px\">" . round($t, 1) . "ms</div></div>";
}
$html .= "</div><div class=\"footer\">DigiGold Cron Benchmark — {$timestamp}</div></div></body></html>";
file_put_contents($htmlFile, $html);
echo "\n\033[32m  HTML Report saved: $htmlFile\n\033[0m";

$md = "# DigiGold Cron Benchmark\n\n**Run:** {$timestamp}\n**Script:** cron/dg_cron.php\n**Runs:** {$RUNS}\n\n";
$md .= "| Run | Exec Time (ms) | Memory Used | Status |\n";
$md .= "|-----|----------------|-------------|--------|\n";
foreach ($times as $i => $t) {
    $status = $t < 500 ? 'FAST' : ($t < 2000 ? 'OK' : 'SLOW');
    $md .= "| " . ($i + 1) . " | " . round($t, 1) . " | " . round($memories[$i] / 1024 / 1024, 2) . " MB | {$status} |\n";
}
$md .= "\n**Summary:** Avg={$avg}ms, Min={$min}ms, Max={$max}ms, P95={$p95}ms\n";
file_put_contents($mdFile, $md);
echo "\033[32m  Markdown Report saved: $mdFile\n\n\033[0m";
echo "  Done!\n\n";