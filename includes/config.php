<?php
require_once __DIR__ . '/../vendor/autoload.php';
use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->safeLoad();

// Database configuration
define('DB_HOST', $_ENV['DB_HOST'] ?? '127.0.0.1');
define('DB_USER', $_ENV['DB_USER'] ?? 'root');
define('DB_PASS', $_ENV['DB_PASS'] ?? '');
define('DB_PORT', $_ENV['DB_PORT'] ?? '3306');
define('DB_NAME', $_ENV['DB_NAME'] ?? 'clientagold');

// Application configuration
define('APP_NAME', $_ENV['APP_NAME'] ?? 'DigiGold');
define('APP_URL', $_ENV['APP_URL'] ?? 'http://localhost');
define('APP_PATH', dirname(dirname(__FILE__)));
define('ADMIN_EMAIL', $_ENV['ADMIN_EMAIL'] ?? 'admin@example.com');
define('APP_ENV', $_ENV['APP_ENV'] ?? 'development');
define('SITE_URL', $_ENV['SITE_URL'] ?? 'http://localhost');

// Cashfree Configuration
define('CASHFREE_APP_ID', $_ENV['CASHFREE_APP_ID'] ?? '');
define('CASHFREE_SECRET_KEY', $_ENV['CASHFREE_SECRET_KEY'] ?? '');
define('CASHFREE_MODE', $_ENV['CASHFREE_MODE'] ?? 'PROD');
define('CASHFREE_RETURN_URL', $_ENV['CASHFREE_RETURN_URL'] ?? SITE_URL . '/customer/payment_response.php');
define('CASHFREE_NOTIFY_URL', $_ENV['CASHFREE_NOTIFY_URL'] ?? SITE_URL . '/customer/payment_webhook.php');

// SMTP settings
define('SMTP_HOST', $_ENV['SMTP_HOST'] ?? 'smtp.gmail.com');
define('SMTP_PORT', (int)($_ENV['SMTP_PORT'] ?? 587));
define('SMTP_USERNAME', $_ENV['SMTP_USERNAME'] ?? '');
define('SMTP_PASSWORD', $_ENV['SMTP_PASSWORD'] ?? '');
define('SMTP_FROM_EMAIL', $_ENV['SMTP_FROM_EMAIL'] ?? '');
define('SMTP_FROM_NAME', $_ENV['SMTP_FROM_NAME'] ?? 'DigiGold Support');
define('SMTP_SECURE', $_ENV['SMTP_SECURE'] ?? 'tls');

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Include session security config BEFORE session_start
require_once __DIR__ . '/session_config.php';

// Include CSRF protection helpers
require_once __DIR__ . '/csrf.php';

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Create database connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// ──────────────────────────────────────────────
// DB Query Profiler — wraps $pdo for benchmarking
// Usage: $conn = new DBProfiler($pdo);
//        Then use $conn->query() / $conn->prepare() normally.
//        Call DBProfiler::getStats() to get metrics.
// ──────────────────────────────────────────────
class DBProfiler {
    private $pdo;
    public static int $queryCount = 0;
    public static float $totalTime = 0;
    public static float $slowThresholdMs = 100;
    public static array $slowQueries = [];
    public static array $allQueries = [];
    protected static bool $enabled = true;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function prepare(string $sql): ProfiledStatement {
        return new ProfiledStatement($this->pdo->prepare($sql), $sql);
    }

    public function query(string $sql): PDOStatement {
        return $this->exec($sql);
    }

    public function exec(string $sql): PDOStatement {
        self::$queryCount++;
        $start = microtime(true);
        $result = $this->pdo->query($sql);
        $time = (microtime(true) - $start) * 1000;
        self::$totalTime += $time;
        $sqlShort = trim(preg_replace('/\s+/', ' ', substr($sql, 0, 200)));
        $entry = ['sql' => $sqlShort, 'time_ms' => round($time, 2)];
        self::$allQueries[] = $entry;
        if ($time > self::$slowThresholdMs) {
            self::$slowQueries[] = $entry;
        }
        return $result;
    }

    public function lastInsertId(): string {
        return $this->pdo->lastInsertId();
    }

    public function beginTransaction(): bool {
        return $this->pdo->beginTransaction();
    }

    public function commit(): bool {
        return $this->pdo->commit();
    }

    public function rollBack(): bool {
        return $this->pdo->rollBack();
    }

    public function quote(string $str): string {
        return $this->pdo->quote($str);
    }

    public function setAttribute(int $attr, $value): bool {
        return $this->pdo->setAttribute($attr, $value);
    }

    public function getAttribute(int $attr) {
        return $this->pdo->getAttribute($attr);
    }

    public static function getStats(): array {
        return [
            'query_count' => self::$queryCount,
            'total_time_ms' => round(self::$totalTime, 2),
            'avg_time_ms' => self::$queryCount > 0 ? round(self::$totalTime / self::$queryCount, 2) : 0,
            'slow_queries' => self::$slowQueries,
            'all_queries' => self::$allQueries,
        ];
    }

    public static function reset(): void {
        self::$queryCount = 0;
        self::$totalTime = 0;
        self::$slowQueries = [];
        self::$allQueries = [];
    }

    public static function setSlowThreshold(float $ms): void {
        self::$slowThresholdMs = $ms;
    }

    public static function isEnabled(): bool {
        return self::$enabled;
    }

    public static function disable(): void {
        self::$enabled = false;
    }

    public static function enable(): void {
        self::$enabled = true;
    }
}

class ProfiledStatement implements IteratorAggregate {
    private PDOStatement $stmt;
    private string $sql;
    private float $execTime = 0;

    public function __construct(PDOStatement $stmt, string $sql) {
        $this->stmt = $stmt;
        $this->sql = $sql;
    }

    public function execute(?array $params = null): bool {
        DBProfiler::reset(); // just track count in exec
        $start = microtime(true);
        $result = $this->stmt->execute($params);
        $time = (microtime(true) - $start) * 1000;
        $this->execTime = $time;
        $sqlShort = trim(preg_replace('/\s+/', ' ', substr($this->sql, 0, 200)));
        DBProfiler::$queryCount++;
        DBProfiler::$totalTime += $time;
        $entry = ['sql' => $sqlShort, 'time_ms' => round($time, 2)];
        DBProfiler::$allQueries[] = $entry;
        if ($time > DBProfiler::$slowThresholdMs) {
            DBProfiler::$slowQueries[] = $entry;
        }
        return $result;
    }

    public function fetch($mode = null, $cursorOrientation = null, $cursorOffset = 0): mixed {
        if ($mode === null) {
            return $this->stmt->fetch();
        }
        $orient = $cursorOrientation === null ? PDO::FETCH_ORI_NEXT : $cursorOrientation;
        return $this->stmt->fetch($mode, $orient, $cursorOffset);
    }

    public function fetchAll($mode = null, $cursorOrientation = null, $cursorOffset = 0): array {
        if ($mode === null) {
            return $this->stmt->fetchAll();
        }
        return $this->stmt->fetchAll($mode);
    }

    public function rowCount(): int {
        return $this->stmt->rowCount();
    }

    public function fetchColumn(int $column = 0): mixed {
        return $this->stmt->fetchColumn($column);
    }

    public function errorCode(): ?string {
        return $this->stmt->errorCode();
    }

    public function errorInfo(): array {
        return $this->stmt->errorInfo();
    }

    public function getExecTime(): float {
        return $this->execTime;
    }

    public function getIterator(): Traversable {
        return $this->stmt;
    }
}

// Use profiled connection by default
$conn = new DBProfiler($pdo);

// Error reporting (disable in production)
if (defined('APP_ENV') && APP_ENV === 'production') {
    error_reporting(0);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', __DIR__ . '/logs/php_errors.log');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
}
?>