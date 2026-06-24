<?php
/**
 * DigiGold Benchmark Script
 * Measures HTTP response time for all PHP pages using curl.
 * Run: php benchmark.php [OPTIONS]
 * 
 * Options:
 *   --runs N      Number of test runs per page (default: 5)
 *   --url URL     Base URL (default: http://localhost/clientagold)
 *   --html        Generate HTML report
 *   --md          Generate Markdown report
 *   --public      Test public pages only
 *   --customer    Test customer pages only
 *   --admin       Test admin pages only
 *   --api         Test API endpoints only
 */

$BASE_URL = 'http://localhost/clientagold';
$RUNS = 1;
$REPORT_HTML = false;
$REPORT_MD = false;
$FILTER = 'all';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

foreach ($argv as $i => $arg) {
    if ($i === 0) continue;
    if ($arg === '--runs' && isset($argv[$i + 1])) {
        $RUNS = (int)$argv[$i + 1];
    } elseif ($arg === '--url' && isset($argv[$i + 1])) {
        $BASE_URL = rtrim($argv[$i + 1], '/');
    } elseif ($arg === '--html') {
        $REPORT_HTML = true;
    } elseif ($arg === '--md') {
        $REPORT_MD = true;
    } elseif (in_array($arg, ['public', 'customer', 'admin', 'api'])) {
        $FILTER = $arg;
    }
}

// ──────────────────────────────────────────────
// Page definitions
// ──────────────────────────────────────────────
$pages = [
    'public' => [
        ['name' => 'login.php', 'url' => '/login.php', 'auth' => 'none', 'method' => 'GET'],
        ['name' => 'register.php', 'url' => '/register.php', 'auth' => 'none', 'method' => 'GET'],
        ['name' => 'forgot_password.php', 'url' => '/forgot_password.php', 'auth' => 'none', 'method' => 'GET'],
        ['name' => 'reset_password.php', 'url' => '/reset_password.php', 'auth' => 'none', 'method' => 'GET'],
        ['name' => 'logout.php', 'url' => '/logout.php', 'auth' => 'none', 'method' => 'GET'],
        ['name' => 'privacy.php', 'url' => '/privacy.php', 'auth' => 'none', 'method' => 'GET'],
        ['name' => 'term.php', 'url' => '/term.php', 'auth' => 'none', 'method' => 'GET'],
        ['name' => 'index.php', 'url' => '/index.php', 'auth' => 'none', 'method' => 'GET'],
        ['name' => 'webapp.php', 'url' => '/webapp.php', 'auth' => 'none', 'method' => 'GET'],
    ],
    'customer' => [
        ['name' => 'customer/dashboard.php', 'url' => '/customer/dashboard.php', 'auth' => 'customer', 'method' => 'GET'],
        ['name' => 'customer/sidebar.php', 'url' => '/customer/sidebar.php', 'auth' => 'customer', 'method' => 'GET'],
        ['name' => 'customer/scheme_list.php', 'url' => '/customer/scheme_list.php', 'auth' => 'customer', 'method' => 'GET'],
        ['name' => 'customer/scheme_detail.php', 'url' => '/customer/scheme_detail.php?id=1', 'auth' => 'customer', 'method' => 'GET'],
        ['name' => 'customer/scheme_enroll.php', 'url' => '/customer/scheme_enroll.php?scheme_id=1', 'auth' => 'customer', 'method' => 'GET'],
        ['name' => 'customer/scheme_pay.php', 'url' => '/customer/scheme_pay.php?id=1', 'auth' => 'customer', 'method' => 'GET'],
        ['name' => 'customer/scheme_receipt.php', 'url' => '/customer/scheme_receipt.php?id=1', 'auth' => 'customer', 'method' => 'GET'],
        ['name' => 'customer/scheme_redeem.php', 'url' => '/customer/scheme_redeem.php?id=1', 'auth' => 'customer', 'method' => 'GET'],
        ['name' => 'customer/scheme_dashboard.php', 'url' => '/customer/scheme_dashboard.php', 'auth' => 'customer', 'method' => 'GET'],
        ['name' => 'customer/dg_scheme_list.php', 'url' => '/customer/dg_scheme_list.php', 'auth' => 'customer', 'method' => 'GET'],
        ['name' => 'customer/dg_scheme_detail.php', 'url' => '/customer/dg_scheme_detail.php?id=1', 'auth' => 'customer', 'method' => 'GET'],
        ['name' => 'customer/dg_scheme_enroll.php', 'url' => '/customer/dg_scheme_enroll.php?scheme_id=1', 'auth' => 'customer', 'method' => 'GET'],
        ['name' => 'customer/dg_payment.php', 'url' => '/customer/dg_payment.php?id=1', 'auth' => 'customer', 'method' => 'GET'],
        ['name' => 'customer/dg_my_schemes.php', 'url' => '/customer/dg_my_schemes.php', 'auth' => 'customer', 'method' => 'GET'],
        ['name' => 'customer/dg_redeem.php', 'url' => '/customer/dg_redeem.php?id=1', 'auth' => 'customer', 'method' => 'GET'],
        ['name' => 'customer/dg_dashboard_widget.php', 'url' => '/customer/dg_dashboard_widget.php', 'auth' => 'customer', 'method' => 'GET'],
        ['name' => 'customer/dg_sidebar.php', 'url' => '/customer/dg_sidebar.php', 'auth' => 'customer', 'method' => 'GET'],
        ['name' => 'customer/payments.php', 'url' => '/customer/payments.php', 'auth' => 'customer', 'method' => 'GET'],
        ['name' => 'customer/payment_response.php', 'url' => '/customer/payment_response.php', 'auth' => 'customer', 'method' => 'GET'],
        ['name' => 'customer/payment_webhook.php', 'url' => '/customer/payment_webhook.php', 'auth' => 'customer', 'method' => 'GET'],
        ['name' => 'customer/receipt.php', 'url' => '/customer/receipt.php?id=1', 'auth' => 'customer', 'method' => 'GET'],
        ['name' => 'customer/cashfree_request.php', 'url' => '/customer/cashfree_request.php', 'auth' => 'customer', 'method' => 'GET'],
        ['name' => 'customer/invest.php', 'url' => '/customer/invest.php', 'auth' => 'customer', 'method' => 'GET'],
        ['name' => 'customer/invest_history.php', 'url' => '/customer/invest_history.php', 'auth' => 'customer', 'method' => 'GET'],
        ['name' => 'customer/investment_receipt.php', 'url' => '/customer/investment_receipt.php', 'auth' => 'customer', 'method' => 'GET'],
        ['name' => 'customer/profile.php', 'url' => '/customer/profile.php', 'auth' => 'customer', 'method' => 'GET'],
        ['name' => 'customer/support.php', 'url' => '/customer/support.php', 'auth' => 'customer', 'method' => 'GET'],
        ['name' => 'customer/new_arrivals.php', 'url' => '/customer/new_arrivals.php', 'auth' => 'customer', 'method' => 'GET'],
        ['name' => 'customer/schemes.php', 'url' => '/customer/schemes.php', 'auth' => 'customer', 'method' => 'GET'],
        ['name' => 'customer/pwa-check.php', 'url' => '/customer/pwa-check.php', 'auth' => 'customer', 'method' => 'GET'],
        ['name' => 'customer/create-icons.php', 'url' => '/customer/create-icons.php', 'auth' => 'customer', 'method' => 'GET'],
        ['name' => 'customer/generate-vapid-keys.php', 'url' => '/customer/generate-vapid-keys.php', 'auth' => 'customer', 'method' => 'GET'],
    ],
    'admin' => [
        ['name' => 'admin/index.php', 'url' => '/admin/index.php', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/login.php', 'url' => '/admin/login.php', 'auth' => 'none', 'method' => 'GET'],
        ['name' => 'admin/sidebar.php', 'url' => '/admin/sidebar.php', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/customers.php', 'url' => '/admin/customers.php', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/customer_details.php', 'url' => '/admin/customer_details.php?id=1', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/customer_payments.php', 'url' => '/admin/customer_payments.php?id=1', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/dg_enrollments.php', 'url' => '/admin/dg_enrollments.php', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/dg_gold_rates.php', 'url' => '/admin/dg_gold_rates.php', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/dg_kyc_download.php', 'url' => '/admin/dg_kyc_download.php?id=1', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/dg_payments.php', 'url' => '/admin/dg_payments.php', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/dg_redemptions.php', 'url' => '/admin/dg_redemptions.php', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/dg_reports.php', 'url' => '/admin/dg_reports.php', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/dg_schemes.php', 'url' => '/admin/dg_schemes.php', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/dg_settings.php', 'url' => '/admin/dg_settings.php', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/schemes.php', 'url' => '/admin/schemes.php', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/scheme_details.php', 'url' => '/admin/scheme_details.php?id=1', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/scheme_enrollments.php', 'url' => '/admin/scheme_enrollments.php', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/scheme_redemptions.php', 'url' => '/admin/scheme_redemptions.php', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/scheme_reports.php', 'url' => '/admin/scheme_reports.php', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/scheme_add_installment.php', 'url' => '/admin/scheme_add_installment.php', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/gold_investments.php', 'url' => '/admin/gold_investments.php', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/payments.php', 'url' => '/admin/payments.php', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/payment_receipt.php', 'url' => '/admin/payment_receipt.php?id=1', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/investment_receipt.php', 'url' => '/admin/investment_receipt.php?id=1', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/final_scheme.php', 'url' => '/admin/final_scheme.php', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/digigold_schemes.php', 'url' => '/admin/digigold_schemes.php', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/get_customer_schemes.php', 'url' => '/admin/get_customer_schemes.php', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/new_arrivals.php', 'url' => '/admin/new_arrivals.php', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/reportss.php', 'url' => '/admin/reportss.php', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/send-notification.php', 'url' => '/admin/send-notification.php', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/settings.php', 'url' => '/admin/settings.php', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/support.php', 'url' => '/admin/support.php', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/support_man.php', 'url' => '/admin/support_man.php', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/system_logs.php', 'url' => '/admin/system_logs.php', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/backup.php', 'url' => '/admin/backup.php', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/cache_stats.php', 'url' => '/admin/cache_stats.php', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'admin/clear_cache.php', 'url' => '/admin/clear_cache.php', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'update_admin.php', 'url' => '/update_admin.php', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'quick_test.php', 'url' => '/quick_test.php', 'auth' => 'admin', 'method' => 'GET'],
        ['name' => 'scrape_rates.php', 'url' => '/scrape_rates.php', 'auth' => 'admin', 'method' => 'GET'],
    ],
    'api' => [
        ['name' => 'api/get_gold_rate.php', 'url' => '/api/get_gold_rate.php', 'auth' => 'none', 'method' => 'GET'],
        ['name' => 'api/process_gold_investment.php', 'url' => '/api/process_gold_investment.php', 'auth' => 'none', 'method' => 'POST'],
        ['name' => 'api/auth.php', 'url' => '/api/auth.php', 'auth' => 'none', 'method' => 'POST'],
        ['name' => 'api/auth_guard.php', 'url' => '/api/auth_guard.php', 'auth' => 'none', 'method' => 'GET'],
        ['name' => 'api/cache.php', 'url' => '/api/cache.php', 'auth' => 'none', 'method' => 'GET'],
        ['name' => 'api/check-subscription.php', 'url' => '/api/check-subscription.php', 'auth' => 'none', 'method' => 'GET'],
        ['name' => 'api/customers.php', 'url' => '/api/customers.php', 'auth' => 'none', 'method' => 'GET'],
        ['name' => 'api/notifications.php', 'url' => '/api/notifications.php', 'auth' => 'none', 'method' => 'GET'],
        ['name' => 'api/payments.php', 'url' => '/api/payments.php', 'auth' => 'none', 'method' => 'GET'],
        ['name' => 'api/schemes.php', 'url' => '/api/schemes.php', 'auth' => 'none', 'method' => 'GET'],
        ['name' => 'api/send-real-push.php', 'url' => '/api/send-real-push.php', 'auth' => 'none', 'method' => 'POST'],
    ],
];

// Filter pages based on --public / --customer / --admin / --api
if ($FILTER === 'public') {
    $testPages = $pages['public'];
} elseif ($FILTER === 'customer') {
    $testPages = $pages['customer'];
} elseif ($FILTER === 'admin') {
    $testPages = $pages['admin'];
} elseif ($FILTER === 'api') {
    $testPages = $pages['api'];
} else {
    $testPages = array_merge(
        $pages['public'],
        $pages['customer'],
        $pages['admin'],
        $pages['api']
    );
}

// ──────────────────────────────────────────────
// Helper: measure page with curl
// ──────────────────────────────────────────────
function measurePage(string $url, int $runs = 5): array {
    $times = [];
    $httpCode = 0;
    $redirects = 0;
    $size = 0;
    $error = null;

    for ($i = 0; $i < $runs; $i++) {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_NOBODY => false,
            CURLOPT_HEADER => false,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
        ]);
        $start = microtime(true);
        $response = curl_exec($ch);
        $time = (microtime(true) - $start) * 1000;
        $times[] = $time;
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $size = curl_getinfo($ch, CURLINFO_SIZE_DOWNLOAD);
        $redirects = curl_getinfo($ch, CURLINFO_REDIRECT_COUNT);
        $error = curl_error($ch);
        curl_close($ch);
        usleep(50000); // 50ms between runs
    }

    sort($times);
    $avg = array_sum($times) / count($times);
    $min = $times[0];
    $max = $times[count($times) - 1];
    $p95Index = (int)floor(count($times) * 0.95);
    $p95 = $times[$p95Index] ?? $max;

    return [
        'times' => $times,
        'avg' => round($avg, 2),
        'min' => round($min, 2),
        'max' => round($max, 2),
        'p95' => round($p95, 2),
        'http_code' => $httpCode,
        'redirects' => $redirects,
        'size_bytes' => $size,
        'error' => $error,
    ];
}

// ──────────────────────────────────────────────
// Console output helpers
// ──────────────────────────────────────────────
function color(string $text, string $color): string {
    $colors = [
        'green' => "\033[32m",
        'yellow' => "\033[33m",
        'red' => "\033[31m",
        'cyan' => "\033[36m",
        'bold' => "\033[1m",
        'reset' => "\033[0m",
    ];
    return ($colors[$color] ?? '') . $text . $colors['reset'];
}

function statusColor(float $ms): string {
    if ($ms < 200) return 'green';
    if ($ms < 500) return 'yellow';
    return 'red';
}

function statusLabel(float $ms): string {
    if ($ms < 200) return 'FAST';
    if ($ms < 500) return 'OK';
    if ($ms < 1000) return 'SLOW';
    return 'VERY_SLOW';
}

// ──────────────────────────────────────────────
// Run benchmark
// ──────────────────────────────────────────────
echo "\n";
echo color("═══════════════════════════════════════════════════════\n", 'cyan');
echo color("  DIGIGOLD PERFORMANCE BENCHMARK", 'bold') . "\n";
echo color("═══════════════════════════════════════════════════════\n", 'cyan');
echo "  Base URL   : $BASE_URL\n";
echo "  Runs/page  : $RUNS\n";
echo "  Total pages: " . count($testPages) . "\n";
echo color("═══════════════════════════════════════════════════════\n\n", 'cyan');

$results = [];
$startAll = microtime(true);
$passed = 0;
$failed = 0;
$slow = 0;

foreach ($testPages as $page) {
    $fullUrl = $BASE_URL . $page['url'];
    $category = $page['auth'];
    $name = $page['name'];

    echo sprintf("  %-50s ", "[$category] " . substr($name, 0, 47));
    flush();

    $result = measurePage($fullUrl, $RUNS);
    $results[] = array_merge($page, $result);

    $avg = $result['avg'];
    $label = statusLabel($avg);
    $color = statusColor($avg);

    echo sprintf("  %8s ms  ", color("$avg", $color));
    echo sprintf("min:%6s  max:%8s  p95:%8s  ", "{$result['min']}ms", "{$result['max']}ms", "{$result['p95']}ms");
    echo sprintf("HTTP:%d  ", $result['http_code']);
    if ($result['size_bytes'] > 0) {
        echo sprintf("Size:%s", number_format($result['size_bytes']));
    }
    if ($result['error']) {
        echo " ERROR: " . color($result['error'], 'red');
    }
    echo "\n";

    if ($result['http_code'] >= 200 && $result['http_code'] < 400) {
        $passed++;
    } else {
        $failed++;
    }
    if ($avg >= 500) {
        $slow++;
    }
}

$totalTime = round((microtime(true) - $startAll), 2);

// ──────────────────────────────────────────────
// Summary
// ──────────���───────────────────────────────────
echo "\n";
echo color("═══════════════════════════════════════════════════════\n", 'cyan');
echo color("  SUMMARY", 'bold') . "\n";
echo color("═══════════════════════════════════════════════════════\n", 'cyan');
echo "  Total pages : " . count($testPages) . "\n";
echo "  Passed      : " . color("$passed", 'green') . "\n";
echo "  Failed      : " . color("$failed", $failed > 0 ? 'red' : 'green') . "\n";
echo "  Slow (>500ms): " . color("$slow", $slow > 0 ? 'yellow' : 'green') . "\n";
echo "  Total time  : " . color("{$totalTime}s", 'cyan') . "\n";
echo color("═══════════════════════════════════════════════════════\n", 'cyan');

// ──────────────────────────────────────────────
// Slowest pages
// ──────────────────────────────────────────────
echo "\n";
echo color("  SLOWEST PAGES:\n", 'yellow');
usort($results, fn($a, $b) => $b['avg'] <=> $a['avg']);
foreach (array_slice($results, 0, 10) as $r) {
    echo sprintf("    %-45s %8s ms\n", substr($r['name'], 0, 45), color("{$r['avg']}ms", statusColor($r['avg'])));
}

// ──────────────────────────────────────────────
// Fastest pages
// ──────────────────────────────────────────────
echo "\n";
echo color("  FASTEST PAGES:\n", 'green');
usort($results, fn($a, $b) => $a['avg'] <=> $b['avg']);
foreach (array_slice($results, 0, 5) as $r) {
    echo sprintf("    %-45s %8s ms\n", substr($r['name'], 0, 45), color("{$r['avg']}ms", statusColor($r['avg'])));
}

// ──────────────────────────────────────────────
// Generate HTML Report
// ──────────────────────────────────────────────
$reportDir = __DIR__ . '/performance';
if (!is_dir($reportDir)) {
    mkdir($reportDir, 0755, true);
}

$timestamp = date('Y-m-d H:i:s');
$htmlFile = $reportDir . '/benchmark_report_' . date('Ymd_His') . '.html';
$mdFile = $reportDir . '/benchmark_report_' . date('Ymd_His') . '.md';

// HTML Report
$html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>DigiGold Performance Benchmark</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #0f172a; color: #e2e8f0; padding: 20px; }
  .container { max-width: 1400px; margin: 0 auto; }
  h1 { font-size: 1.8rem; color: #fbbf24; margin-bottom: 5px; }
  .subtitle { color: #94a3b8; font-size: 0.85rem; margin-bottom: 20px; }
  .summary-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; margin-bottom: 30px; }
  .card { background: #1e293b; border-radius: 12px; padding: 16px; border: 1px solid #334155; }
  .card-label { font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.1em; color: #94a3b8; margin-bottom: 6px; }
  .card-value { font-size: 1.6rem; font-weight: 700; }
  .card-value.green { color: #4ade80; }
  .card-value.yellow { color: #fbbf24; }
  .card-value.red { color: #f87171; }
  .card-value.cyan { color: #22d3ee; }
  .tabs { display: flex; gap: 4px; margin-bottom: 20px; flex-wrap: wrap; }
  .tab { background: #1e293b; border: 1px solid #334155; color: #94a3b8; padding: 8px 16px; border-radius: 8px 8px 0 0; cursor: pointer; font-size: 0.8rem; }
  .tab.active { background: #334155; color: #fbbf24; border-bottom-color: #334155; }
  table { width: 100%; border-collapse: collapse; background: #1e293b; border-radius: 0 12px 12px 12px; overflow: hidden; border: 1px solid #334155; }
  th { background: #334155; text-align: left; padding: 10px 12px; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.05em; color: #94a3b8; position: sticky; top: 0; }
  td { padding: 8px 12px; border-top: 1px solid #1e293b; font-size: 0.8rem; }
  tr:hover td { background: #263344; }
  .fast { color: #4ade80; }
  .ok { color: #fbbf24; }
  .slow { color: #f87171; }
  .very-slow { color: #ef4444; font-weight: 700; }
  .badge { display: inline-block; padding: 2px 6px; border-radius: 4px; font-size: 0.65rem; font-weight: 600; }
  .badge-green { background: #052e16; color: #4ade80; }
  .badge-yellow { background: #422006; color: #fbbf24; }
  .badge-red { background: #450a0a; color: #f87171; }
  .badge-gray { background: #1e293b; color: #94a3b8; border: 1px solid #334155; }
  .badge-cyan { background: #083344; color: #22d3ee; }
  .http-2xx { color: #4ade80; }
  .http-3xx { color: #fbbf24; }
  .http-4xx { color: #f97316; }
  .http-5xx { color: #ef4444; }
  .section-title { font-size: 1.1rem; color: #fbbf24; margin: 25px 0 10px; }
  .filter-bar { display: flex; gap: 8px; margin-bottom: 15px; flex-wrap: wrap; }
  .filter-btn { background: #1e293b; border: 1px solid #334155; color: #94a3b8; padding: 6px 12px; border-radius: 6px; cursor: pointer; font-size: 0.75rem; }
  .filter-btn:hover { background: #334155; }
  .filter-btn.active { background: #fbbf24; color: #0f172a; border-color: #fbbf24; }
  #search { background: #1e293b; border: 1px solid #334155; color: #e2e8f0; padding: 6px 12px; border-radius: 6px; font-size: 0.8rem; width: 250px; }
  #search:focus { outline: none; border-color: #fbbf24; }
  .table-wrap { overflow-x: auto; border-radius: 12px; }
  .chart { background: #1e293b; border-radius: 12px; padding: 20px; margin: 20px 0; border: 1px solid #334155; }
  .chart-title { color: #fbbf24; font-size: 0.9rem; margin-bottom: 15px; }
  .bar-chart { display: flex; flex-direction: column; gap: 6px; }
  .bar-row { display: flex; align-items: center; gap: 10px; font-size: 0.75rem; }
  .bar-label { width: 280px; color: #94a3b8; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .bar-track { flex: 1; height: 8px; background: #0f172a; border-radius: 4px; overflow: hidden; }
  .bar-fill { height: 100%; border-radius: 4px; transition: width 0.3s; }
  .bar-val { width: 70px; text-align: right; font-weight: 600; }
  .footer { text-align: center; color: #475569; font-size: 0.7rem; margin-top: 30px; padding: 15px; }
</style>
</head>
<body>
<div class="container">
  <h1>DigiGold Performance Benchmark</h1>
  <p class="subtitle">Run at: {$timestamp} &nbsp;|&nbsp; {$BASE_URL} &nbsp;|&nbsp; {$RUNS} runs per page</p>

  <div class="summary-cards">
    <div class="card">
      <div class="card-label">Total Pages</div>
      <div class="card-value cyan">{$passed}</div>
    </div>
    <div class="card">
      <div class="card-label">Passed (2xx/3xx)</div>
      <div class="card-value green">{$passed}</div>
    </div>
    <div class="card">
      <div class="card-label">Failed (4xx/5xx)</div>
      <div class="card-value . ($failed > 0 ? 'red' : 'green') . "> . {$failed} . </div>
    </div>
    <div class="card">
      <div class="card-label">Slow Pages (>500ms)</div>
      <div class="card-value . ($slow > 0 ? 'yellow' : 'green') . "> . {$slow} . </div>
    </div>
    <div class="card">
      <div class="card-label">Avg RT (all)</div>
      <div class="card-value yellow">{$avg}ms</div>
    </div>
    <div class="card">
      <div class="card-label">Total Test Time</div>
      <div class="card-value cyan">{$totalTime}s</div>
    </div>
  </div>

  <div class="filter-bar">
    <button class="filter-btn active" onclick="filterTable('all')">All ({$passed})</button>
    <button class="filter-btn" onclick="filterTable('public')">Public</button>
    <button class="filter-btn" onclick="filterTable('customer')">Customer</button>
    <button class="filter-btn" onclick="filterTable('admin')">Admin</button>
    <button class="filter-btn" onclick="filterTable('api')">API</button>
    <input type="text" id="search" placeholder="Search page name..." oninput="filterTable('search')">
  </div>

  <div class="table-wrap">
    <table id="resultsTable">
      <thead>
        <tr>
          <th>#</th>
          <th>Page</th>
          <th>Category</th>
          <th>Avg (ms)</th>
          <th>Min (ms)</th>
          <th>Max (ms)</th>
          <th>P95 (ms)</th>
          <th>Status</th>
          <th>Redirects</th>
          <th>Size</th>
        </tr>
      </thead>
      <tbody>
HTML;

usort($results, fn($a, $b) => $a['avg'] <=> $b['avg']);

foreach ($results as $i => $r) {
    $avgClass = $r['avg'] < 200 ? 'fast' : ($r['avg'] < 500 ? 'ok' : ($r['avg'] < 1000 ? 'slow' : 'very-slow'));
    $statusClass = $r['http_code'] >= 200 && $r['http_code'] < 300 ? 'http-2xx' : ($r['http_code'] >= 300 && $r['http_code'] < 400 ? 'http-3xx' : ($r['http_code'] >= 400 && $r['http_code'] < 500 ? 'http-4xx' : 'http-5xx'));
    $size = $r['size_bytes'] > 0 ? number_format($r['size_bytes']) . ' B' : '-';

    $html .= <<<ROW
        <tr data-category="{$r['auth']}">
          <td>{$i}</td>
          <td><code>{$r['name']}</code></td>
          <td><span class="badge badge-{$r['auth']}">{$r['auth']}</span></td>
          <td class="{$avgClass}"><strong>{$r['avg']}</strong></td>
          <td>{$r['min']}</td>
          <td>{$r['max']}</td>
          <td>{$r['p95']}</td>
          <td class="{$statusClass}">{$r['http_code']}</td>
          <td>{$r['redirects']}</td>
          <td>{$size}</td>
        </tr>
ROW;
}

$html .= <<<HTML
      </tbody>
    </table>
  </div>

  <h2 class="section-title">Response Time Distribution (Top 20 Slowest)</h2>
  <div class="chart">
    <div class="bar-chart">
HTML;

usort($results, fn($a, $b) => $b['avg'] <=> $a['avg']);
$maxAvg = max(array_column($results, 'avg'));
foreach (array_slice($results, 0, 20) as $r) {
    $pct = $maxAvg > 0 ? ($r['avg'] / $maxAvg * 100) : 0;
    $barColor = $r['avg'] < 200 ? '#4ade80' : ($r['avg'] < 500 ? '#fbbf24' : ($r['avg'] < 1000 ? '#f97316' : '#ef4444'));
    $html .= <<<BAR
      <div class="bar-row">
        <div class="bar-label" title="{$r['name']}">{$r['name']}</div>
        <div class="bar-track"><div class="bar-fill" style="width:{$pct}%;background:{$barColor}"></div></div>
        <div class="bar-val" style="color:{$barColor}">{$r['avg']}ms</div>
      </div>
BAR;
}

$html .= <<<HTML
    </div>
  </div>

  <div class="footer">
    DigiGold Performance Benchmark &mdash; Generated at {$timestamp}
  </div>
</div>
<script>
function filterTable(type) {
  var rows = document.querySelectorAll('#resultsTable tbody tr');
  var search = document.getElementById('search').value.toLowerCase();
  var btns = document.querySelectorAll('.filter-btn');
  btns.forEach(function(b) { b.classList.remove('active'); if (b.textContent.includes(type)) b.classList.add('active'); });
  rows.forEach(function(row) {
    var cat = row.getAttribute('data-category');
    var match = (type === 'all' || type === 'search' ? true : cat === type);
    var searchMatch = search ? row.textContent.toLowerCase().includes(search) : true;
    row.style.display = match && searchMatch ? '' : 'none';
  });
}
document.getElementById('search').addEventListener('input', function() { filterTable('search'); });
</script>
</body>
</html>
HTML;

file_put_contents($htmlFile, $html);
echo color("\n  HTML Report saved: $htmlFile\n", 'green');

// Markdown Report
$md = <<<MD
# DigiGold Performance Benchmark

**Run at:** {$timestamp}  
**Base URL:** {$BASE_URL}  
**Runs per page:** {$RUNS}

---

## Summary

| Metric | Value |
|--------|-------|
| Total pages tested | {$passed} |
| Passed (2xx/3xx) | {$passed} |
| Failed (4xx/5xx) | {$failed} |
| Slow pages (>500ms) | {$slow} |
| Total test time | {$totalTime}s |

---

## Results (sorted by avg response time)

| # | Page | Category | Avg (ms) | Min | Max | P95 | HTTP | Redirects | Size |
|---|------|----------|----------|-----|-----|-----|------|----------|------|
MD;

foreach ($results as $i => $r) {
    $size = $r['size_bytes'] > 0 ? number_format($r['size_bytes']) . 'B' : '-';
    $md .= "| {$i} | `{$r['name']}` | {$r['auth']} | {$r['avg']} | {$r['min']} | {$r['max']} | {$r['p95']} | {$r['http_code']} | {$r['redirects']} | {$size} |\n";
}

$md .= "\n---\n*Generated at {$timestamp}*\n";
file_put_contents($mdFile, $md);
echo color("  Markdown Report saved: $mdFile\n\n", 'green');
echo color("  Done!\n\n", 'green');