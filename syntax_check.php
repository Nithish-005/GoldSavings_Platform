<?php
/**
 * DigiGold Syntax & Lint Check
 * Runs php -l on all PHP files in the project.
 * Run: php syntax_check.php [--fix]
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

$BASE_DIR = __DIR__;
$REPORT_HTML = in_array('--html', $argv);
$REPORT_MD = in_array('--md', $argv);

echo "\n";
echo "═══════════════════════════════════════════════════════\n";
echo "  DIGIGOLD SYNTAX & LINT CHECK\n";
echo "═══════════════════════════════════════════════════════\n\n";

// Collect all PHP files
$files = [];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($BASE_DIR));
foreach ($iterator as $file) {
    if (!$file->isFile()) continue;
    if ($file->getExtension() !== 'php') continue;
    $path = $file->getPathname();
    if (strpos($path, '/vendor/') !== false) continue;
    if (strpos($path, '/tests/') !== false) continue;
    if (strpos($path, '/.git/') !== false) continue;
    $files[] = $path;
}
sort($files);

echo "  Scanning " . count($files) . " PHP files...\n\n";

$results = [];
$passed = 0;
$failed = 0;
$totalTime = 0;

foreach ($files as $file) {
    $rel = str_replace(__DIR__ . '/', '', $file);
    echo sprintf("  %-60s ", substr($rel, 0, 60));
    flush();

    $start = microtime(true);
    $output = shell_exec('php -l ' . escapeshellarg($file) . ' 2>&1');
    $execTime = round((microtime(true) - $start) * 1000, 1);
    $totalTime += $execTime;

    $ok = strpos($output, 'No syntax errors') !== false;
    $results[$rel] = [
        'path' => $file,
        'ok' => $ok,
        'output' => trim($output),
        'exec_ms' => $execTime,
    ];

    if ($ok) {
        $passed++;
        echo "\033[32m" . "OK\033[0m" . "  ({$execTime}ms)\n";
    } else {
        $failed++;
        echo "\033[31m" . "FAIL\033[0m" . "  ({$execTime}ms)\n";
        $errLines = explode("\n", trim($output));
        foreach (array_slice($errLines, 0, 3) as $line) {
            echo "    \033[31m" . trim($line) . "\033[0m\n";
        }
    }
}

echo "\n";
echo "═══════════════════════════════════════════════════════\n";
echo "  SUMMARY\n";
echo "═══════════════════════════════════════════════════════\n";
echo "  Total files : " . count($files) . "\n";
echo "  Passed      : \033[32m{$passed}\033[0m\n";
echo "  Failed      : \033[31m{$failed}\033[0m\n";
echo "  Total time  : " . round($totalTime, 1) . "ms\n";
echo "═══════════════════════════════════════════════════════\n";

if ($failed > 0) {
    echo "\n  Failed files:\n";
    foreach ($results as $rel => $r) {
        if (!$r['ok']) echo "    \033[31m{$rel}\033[0m\n";
    }
}

// Save reports
$reportDir = __DIR__ . '/performance';
if (!is_dir($reportDir)) mkdir($reportDir, 0755, true);
$timestamp = date('Y-m-d H:i:s');
$htmlFile = $reportDir . '/syntax_check_report_' . date('Ymd_His') . '.html';
$mdFile = $reportDir . '/syntax_check_report_' . date('Ymd_His') . '.md';

$html = "<!DOCTYPE html><html lang=\"en\"><head><meta charset=\"UTF-8\"><title>DigiGold Syntax Check</title>";
$html .= "<style>*{box-sizing:border-box;margin:0;padding:0}body{font-family:'Segoe UI',sans-serif;background:#0f172a;color:#e2e8f0;padding:20px}";
$html .= ".container{max-width:1200px;margin:0 auto}h1{font-size:1.6rem;color:#fbbf24;margin-bottom:5px}";
$html .= ".subtitle{color:#94a3b8;font-size:0.8rem;margin-bottom:20px}";
$html .= ".cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin-bottom:25px}";
$html .= ".card{background:#1e293b;border-radius:12px;padding:14px;border:1px solid #334155}";
$html .= ".card-label{font-size:0.65rem;text-transform:uppercase;letter-spacing:0.1em;color:#94a3b8;margin-bottom:5px}";
$html .= ".card-value{font-size:1.4rem;font-weight:700;color:#fbbf24}";
$html .= "table{width:100%;border-collapse:collapse;background:#1e293b;border-radius:12px;overflow:hidden;border:1px solid #334155;margin-bottom:20px}";
$html .= "th{background:#334155;text-align:left;padding:10px 12px;font-size:0.7rem;text-transform:uppercase;color:#94a3b8}";
$html .= "td{padding:9px 12px;border-top:1px solid #1e293b;font-size:0.8rem}tr:hover td{background:#263344}";
$html .= ".ok{color:#4ade80}.fail{color:#ef4444}.err-box{background:#0f172a;border:1px solid #334155;border-radius:8px;padding:10px;margin:4px 0;font-size:0.7rem;font-family:monospace;color:#ef4444;white-space:pre-wrap}";
$html .= ".footer{text-align:center;color:#475569;font-size:0.7rem;margin-top:30px}</style></head><body>";
$html .= "<div class=\"container\"><h1>DigiGold Syntax Check</h1>";
$html .= "<p class=\"subtitle\">Run: {$timestamp}</p>";
$html .= "<div class=\"cards\">";
$html .= "<div class=\"card\"><div class=\"card-label\">Total Files</div><div class=\"card-value\">" . count($files) . "</div></div>";
$html .= "<div class=\"card\"><div class=\"card-label\">Passed</div><div class=\"card-value\" style=\"color:#4ade80\">{$passed}</div></div>";
$html .= "<div class=\"card\"><div class=\"card-label\">Failed</div><div class=\"card-value\" style=\"color:#ef4444\">{$failed}</div></div>";
$html .= "<div class=\"card\"><div class=\"card-label\">Total Time</div><div class=\"card-value\">" . round($totalTime, 1) . "ms</div></div>";
$html .= "</div><table><thead><tr><th>#</th><th>File</th><th>Status</th><th>Exec (ms)</th><th>Details</th></tr></thead><tbody>";

foreach ($results as $i => $r) {
    $rel = array_keys($results)[$i];
    $statusClass = $r['ok'] ? 'ok' : 'fail';
    $statusLabel = $r['ok'] ? 'OK' : 'FAIL';
    $errBox = $r['ok'] ? '' : "<div class=\"err-box\">" . htmlspecialchars($r['output']) . "</div>";
    $html .= "<tr><td>{$i}</td><td><code>{$rel}</code></td>";
    $html .= "<td class=\"{$statusClass}\">{$statusLabel}</td>";
    $html .= "<td>{$r['exec_ms']}</td>";
    $html .= "<td>{$errBox}</td></tr>";
}

$html .= "</tbody></table><div class=\"footer\">DigiGold Syntax Check — {$timestamp}</div></div></body></html>";
file_put_contents($htmlFile, $html);
echo "\n\033[32m  HTML Report saved: $htmlFile\n\033[0m";

$md = "# DigiGold Syntax & Lint Check\n\n**Run:** {$timestamp}\n\n";
$md .= "| # | File | Status | Exec (ms) |\n";
$md .= "|---|------|--------|----------|\n";
foreach ($results as $i => $r) {
    $rel = array_keys($results)[$i];
    $md .= "| {$i} | {$rel} | " . ($r['ok'] ? 'OK' : 'FAIL') . " | {$r['exec_ms']} |\n";
}
file_put_contents($mdFile, $md);
echo "\033[32m  Markdown Report saved: $mdFile\n\n\033[0m";
echo "  Done!\n\n";