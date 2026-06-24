<?php
use PHPUnit\Framework\TestCase;

class DigigoldIntegrationTest extends TestCase
{
    private $db;
    private $userId;
    private $schemeId;
    private $enrollmentId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->db = getTestDb();
        $this->createTables();
        $this->seedScheme();
        $this->seedUser();
    }

    private function createTables(): void
    {
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS dg_schemes (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                scheme_name TEXT,
                scheme_code TEXT,
                min_amount REAL,
                max_amount REAL,
                total_days INTEGER,
                lock_in_days INTEGER,
                redemption_window_days INTEGER,
                status TEXT DEFAULT 'active',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS dg_enrollments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER,
                scheme_id INTEGER,
                enrollment_date DATE,
                maturity_date DATE,
                redemption_deadline DATE,
                total_invested_inr REAL DEFAULT 0,
                total_gold_grams REAL DEFAULT 0,
                total_benefit_grams REAL DEFAULT 0,
                status TEXT DEFAULT 'active',
                pan_required INTEGER DEFAULT 0,
                pan_submitted INTEGER DEFAULT 0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS dg_payments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                enrollment_id INTEGER,
                user_id INTEGER,
                payment_date DATE,
                day_number INTEGER,
                rupee_amount REAL,
                gold_rate_per_gram REAL,
                gold_grams_credited REAL,
                benefit_tier TEXT,
                benefit_pct REAL,
                benefit_grams REAL,
                transaction_id TEXT,
                payment_method TEXT,
                status TEXT DEFAULT 'pending',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS dg_redemptions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                enrollment_id INTEGER,
                user_id INTEGER,
                request_date DATE,
                redemption_type TEXT,
                total_gold_grams REAL,
                benefit_gold_grams REAL,
                total_with_benefit REAL,
                store_id INTEGER,
                kyc_document_type TEXT,
                kyc_document_number TEXT,
                status TEXT DEFAULT 'pending',
                admin_notes TEXT,
                processed_at DATETIME,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT,
                full_name TEXT,
                email TEXT,
                phone TEXT,
                role TEXT DEFAULT 'customer'
            )
        ");
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS dg_audit_log (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                actor_id INTEGER,
                actor_type TEXT,
                action TEXT,
                target_table TEXT,
                target_id INTEGER,
                details TEXT,
                ip_address TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
    }

    private function seedScheme(): void
    {
        $this->db->exec("
            INSERT INTO dg_schemes (scheme_name, scheme_code, min_amount, max_amount, total_days, lock_in_days, redemption_window_days, status)
            VALUES ('Gold Savings 330', 'DG330', 1000, 50000, 330, 30, 30, 'active')
        ");
        $this->schemeId = $this->db->lastInsertId();
    }

    private function seedUser(): void
    {
        $this->db->exec("
            INSERT INTO users (username, full_name, email, phone, role)
            VALUES ('testuser', 'Test User', 'test@example.com', '9999999999', 'customer')
        ");
        $this->userId = $this->db->lastInsertId();
    }

    private function createEnrollment(): int
    {
        $today = date('Y-m-d');
        $maturityDate = date('Y-m-d', strtotime('+330 days'));
        $redemptionDeadline = date('Y-m-d', strtotime('+360 days'));

        $stmt = $this->db->prepare("
            INSERT INTO dg_enrollments (user_id, scheme_id, enrollment_date, maturity_date, redemption_deadline, status)
            VALUES (?, ?, ?, ?, ?, 'active')
        ");
        $stmt->execute([$this->userId, $this->schemeId, $today, $maturityDate, $redemptionDeadline]);
        return $this->db->lastInsertId();
    }

    private function addPayment(int $enrollmentId, float $amount, float $goldRate, string $dayNumber = '1', float $benefitPct = 5.0): void
    {
        $today = date('Y-m-d');
        $goldGrams = $amount / $goldRate;
        $benefitGrams = $goldGrams * ($benefitPct / 100);
        $orderId = 'DG-TEST-' . time();

        $stmt = $this->db->prepare("
            INSERT INTO dg_payments (enrollment_id, user_id, payment_date, day_number, rupee_amount, gold_rate_per_gram, gold_grams_credited, benefit_tier, benefit_pct, benefit_grams, transaction_id, payment_method, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'online', 'success')
        ");
        $stmt->execute([$enrollmentId, $this->userId, $today, $dayNumber, $amount, $goldRate, $goldGrams, 'tier1', $benefitPct, $benefitGrams, $orderId]);

        // Update enrollment totals
        $stmt = $this->db->query("
            SELECT SUM(rupee_amount) as total_inr, SUM(gold_grams_credited) as total_grams
            FROM dg_payments WHERE enrollment_id = $enrollmentId AND status = 'success'
        ");
        $totals = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmtUpdate = $this->db->prepare("UPDATE dg_enrollments SET total_invested_inr = ?, total_gold_grams = ? WHERE id = ?");
        $stmtUpdate->execute([$totals['total_inr'], $totals['total_grams'], $enrollmentId]);
    }

    private function getEnrollmentTotals(int $enrollmentId): array
    {
        $stmt = $this->db->query("SELECT total_invested_inr, total_gold_grams, total_benefit_grams, status FROM dg_enrollments WHERE id = $enrollmentId");
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function requestRedemption(int $enrollmentId): int
    {
        $today = date('Y-m-d');
        $stmt = $this->db->prepare("
            INSERT INTO dg_redemptions (enrollment_id, user_id, request_date, redemption_type, total_gold_grams, benefit_gold_grams, total_with_benefit, status)
            VALUES (?, ?, ?, 'maturity', 0, 0, 0, 'pending')
        ");
        $stmt->execute([$enrollmentId, $this->userId, $today]);
        return $this->db->lastInsertId();
    }

    public function testEnrollmentCreation(): void
    {
        $enrollmentId = $this->createEnrollment();
        $this->assertIsNumeric($enrollmentId);
        $this->assertGreaterThan(0, $enrollmentId);

        $totals = $this->getEnrollmentTotals($enrollmentId);
        $this->assertEquals('active', $totals['status']);
        $this->assertEquals(0, $totals['total_invested_inr']);
        $this->assertEquals(0, $totals['total_gold_grams']);
    }

    public function testPaymentIncreasesEnrollmentTotals(): void
    {
        $enrollmentId = $this->createEnrollment();
        $this->addPayment($enrollmentId, 10000.0, 5000.0);

        $totals = $this->getEnrollmentTotals($enrollmentId);
        $this->assertEquals(10000.0, $totals['total_invested_inr']);
        $this->assertEqualsWithDelta(2.0, $totals['total_gold_grams'], 0.0001);
    }

    public function testMultiplePaymentsAccumulateTotals(): void
    {
        $enrollmentId = $this->createEnrollment();
        $this->addPayment($enrollmentId, 10000.0, 5000.0);
        $this->addPayment($enrollmentId, 15000.0, 5000.0);

        $totals = $this->getEnrollmentTotals($enrollmentId);
        $this->assertEquals(25000.0, $totals['total_invested_inr']);
        $this->assertEqualsWithDelta(5.0, $totals['total_gold_grams'], 0.0001);
    }

    public function testMaturityStatusChange(): void
    {
        $enrollmentId = $this->createEnrollment();
        $maturedDate = date('Y-m-d', strtotime('-1 day'));

        $stmt = $this->db->prepare("UPDATE dg_enrollments SET maturity_date = ?, status = 'active' WHERE id = ?");
        $stmt->execute([$maturedDate, $enrollmentId]);

        $stmt = $this->db->query("SELECT * FROM dg_enrollments WHERE id = $enrollmentId AND status = 'active' AND maturity_date <= '" . date('Y-m-d') . "'");
        $matured = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($matured) {
            $stmt = $this->db->prepare("UPDATE dg_enrollments SET status = 'matured' WHERE id = ?");
            $stmt->execute([$enrollmentId]);
        }

        $stmt = $this->db->query("SELECT status FROM dg_enrollments WHERE id = $enrollmentId");
        $enrollment = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertEquals('matured', $enrollment['status']);
    }

    public function testRedemptionRequest(): void
    {
        $enrollmentId = $this->createEnrollment();
        $this->addPayment($enrollmentId, 10000.0, 5000.0);
        $totals = $this->getEnrollmentTotals($enrollmentId);

        $redemptionId = $this->requestRedemption($enrollmentId);
        $this->assertIsNumeric($redemptionId);
        $this->assertGreaterThan(0, $redemptionId);

        $stmt = $this->db->query("SELECT status FROM dg_redemptions WHERE id = $redemptionId");
        $redemption = $stmt->fetch(PDO::FETCH_ASSOC);
        $this->assertEquals('pending', $redemption['status']);
    }

    public function testFullFlow(): void
    {
        $enrollmentId = $this->createEnrollment();
        $this->assertIsNumeric($enrollmentId);

        $this->addPayment($enrollmentId, 10000.0, 5000.0);
        $this->addPayment($enrollmentId, 10000.0, 5000.0);
        $this->addPayment($enrollmentId, 10000.0, 5000.0);

        $totals = $this->getEnrollmentTotals($enrollmentId);
        $this->assertEquals(30000.0, $totals['total_invested_inr']);
        $this->assertEqualsWithDelta(6.0, $totals['total_gold_grams'], 0.0001);

        $redemptionId = $this->requestRedemption($enrollmentId);
        $stmt = $this->db->prepare("UPDATE dg_redemptions SET total_gold_grams = ?, total_with_benefit = ? WHERE id = ?");
        $stmt->execute([6.0, 6.3, $redemptionId]);

        $stmt = $this->db->prepare("UPDATE dg_redemptions SET status = 'completed' WHERE id = ?");
        $stmt->execute([$redemptionId]);

        $stmt = $this->db->prepare("UPDATE dg_enrollments SET status = 'redeemed' WHERE id = ?");
        $stmt->execute([$enrollmentId]);

        $stmt = $this->db->query("SELECT status FROM dg_enrollments WHERE id = $enrollmentId");
        $enrollment = $stmt->fetch(PDO::FETCH_ASSOC);
        $this->assertEquals('redeemed', $enrollment['status']);

        $stmt = $this->db->query("SELECT status FROM dg_redemptions WHERE id = $redemptionId");
        $redemption = $stmt->fetch(PDO::FETCH_ASSOC);
        $this->assertEquals('completed', $redemption['status']);
    }

    public function testPaymentWithBenefitTier(): void
    {
        $enrollmentId = $this->createEnrollment();

        $this->addPayment($enrollmentId, 10000.0, 5000.0, '30', 5.0);
        $this->addPayment($enrollmentId, 10000.0, 5000.0, '80', 3.75);

        $totals = $this->getEnrollmentTotals($enrollmentId);
        $this->assertEquals(20000.0, $totals['total_invested_inr']);

        $stmt = $this->db->query("SELECT SUM(benefit_grams) as total_benefit FROM dg_payments WHERE enrollment_id = $enrollmentId");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $this->assertGreaterThan(0, $result['total_benefit']);
    }

    public function testAuditLogEntry(): void
    {
        $enrollmentId = $this->createEnrollment();

        $stmt = $this->db->prepare("
            INSERT INTO dg_audit_log (actor_id, actor_type, action, target_table, target_id, details, ip_address)
            VALUES (?, 'customer', 'enrollment_created', 'dg_enrollments', ?, 'Initial enrollment', '127.0.0.1')
        ");
        $stmt->execute([$this->userId, $enrollmentId]);

        $stmt = $this->db->query("SELECT * FROM dg_audit_log WHERE target_id = $enrollmentId AND action = 'enrollment_created'");
        $log = $stmt->fetch(PDO::FETCH_ASSOC);
        $this->assertNotEmpty($log);
        $this->assertEquals('customer', $log['actor_type']);
    }
}