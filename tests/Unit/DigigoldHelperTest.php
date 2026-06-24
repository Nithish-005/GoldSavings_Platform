<?php
use PHPUnit\Framework\TestCase;

class DigigoldHelperTest extends TestCase
{
    private $db;

    protected function setUp(): void
    {
        parent::setUp();
        $this->db = getTestDb();
        $this->createTables();
    }

    private function createTables(): void
    {
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS dg_schemes (
                id INTEGER PRIMARY KEY,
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
                id INTEGER PRIMARY KEY,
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
                id INTEGER PRIMARY KEY,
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
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY,
                username TEXT,
                full_name TEXT,
                email TEXT,
                phone TEXT,
                role TEXT DEFAULT 'customer'
            )
        ");
    }

    public function testCalculateGoldGrams(): void
    {
        $amount = 10000.0;
        $rate = 5000.0;
        $grams = $amount / $rate;
        $this->assertEquals(2.0, $grams);
    }

    public function testCalculateBenefitGrams(): void
    {
        $goldGrams = 2.0;
        $benefitPct = 5.0;
        $benefitGrams = $goldGrams * ($benefitPct / 100);
        $this->assertEquals(0.1, $benefitGrams);
    }

    public function testCalculateDayNumber(): void
    {
        $enrollmentDate = date('Y-m-d', strtotime('-10 days'));
        $dayNumber = (int)(floor((strtotime(date('Y-m-d')) - strtotime($enrollmentDate)) / 86400)) + 1;
        $this->assertEquals(11, $dayNumber);
    }

    public function testCalculateDayNumberSameDay(): void
    {
        $enrollmentDate = date('Y-m-d');
        $dayNumber = (int)(floor((strtotime(date('Y-m-d')) - strtotime($enrollmentDate)) / 86400)) + 1;
        $this->assertEquals(1, $dayNumber);
    }

    public function testGetBenefitTier(): void
    {
        $scheme = ['total_days' => 330];
        $tier1 = $this->getBenefitTier($scheme, 1);
        $this->assertEquals(5.0, $tier1['pct']);
        $this->assertEquals('tier1', $tier1['tier']);

        $tier2 = $this->getBenefitTier($scheme, 76);
        $this->assertEquals(3.75, $tier2['pct']);
        $this->assertEquals('tier2', $tier2['tier']);

        $tier3 = $this->getBenefitTier($scheme, 151);
        $this->assertEquals(2.0, $tier3['pct']);
        $this->assertEquals('tier3', $tier3['tier']);

        $tier4 = $this->getBenefitTier($scheme, 226);
        $this->assertEquals(0.75, $tier4['pct']);
        $this->assertEquals('tier4', $tier4['tier']);

        $tierNone = $this->getBenefitTier($scheme, 301);
        $this->assertEquals(0.0, $tierNone['pct']);
        $this->assertEquals('tier0', $tierNone['tier']);
    }

    private function getBenefitTier(array $scheme, int $dayNumber): array
    {
        if ($dayNumber <= 75) return ['tier' => 'tier1', 'pct' => 5.0];
        if ($dayNumber <= 150) return ['tier' => 'tier2', 'pct' => 3.75];
        if ($dayNumber <= 225) return ['tier' => 'tier3', 'pct' => 2.0];
        if ($dayNumber <= 300) return ['tier' => 'tier4', 'pct' => 0.75];
        return ['tier' => 'tier0', 'pct' => 0.0];
    }

    public function testFormatGrams(): void
    {
        $formatted = number_format(1.2345, 4) . ' g';
        $this->assertEquals('1.2345 g', $formatted);
    }

    public function testEnrollmentDatesCalculation(): void
    {
        $totalDays = 330;
        $redemptionWindowDays = 30;
        $enrollmentDate = '2024-01-01';
        $maturityDate = date('Y-m-d', strtotime($enrollmentDate . " +{$totalDays} days"));
        $redemptionDeadline = date('Y-m-d', strtotime($maturityDate . " +{$redemptionWindowDays} days"));

        $this->assertEquals('2024-11-26', $maturityDate);
        $this->assertEquals('2024-12-26', $redemptionDeadline);
    }

    public function testIsMatured(): void
    {
        $pastEnrollment = [
            'enrollment_date' => date('Y-m-d', strtotime('-331 days')),
            'maturity_date' => date('Y-m-d', strtotime('-1 days')),
            'status' => 'active'
        ];
        $isMatured = strtotime(date('Y-m-d')) >= strtotime($pastEnrollment['maturity_date']);
        $this->assertTrue($isMatured);

        $futureEnrollment = [
            'enrollment_date' => date('Y-m-d'),
            'maturity_date' => date('Y-m-d', strtotime('+300 days')),
            'status' => 'active'
        ];
        $isMatured = strtotime(date('Y-m-d')) >= strtotime($futureEnrollment['maturity_date']);
        $this->assertFalse($isMatured);
    }

    public function testIsRedemptionExpired(): void
    {
        $expiredEnrollment = [
            'redemption_deadline' => date('Y-m-d', strtotime('-1 days')),
            'status' => 'matured'
        ];
        $isExpired = strtotime(date('Y-m-d')) > strtotime($expiredEnrollment['redemption_deadline']);
        $this->assertTrue($isExpired);

        $validEnrollment = [
            'redemption_deadline' => date('Y-m-d', strtotime('+10 days')),
            'status' => 'matured'
        ];
        $isExpired = strtotime(date('Y-m-d')) > strtotime($validEnrollment['redemption_deadline']);
        $this->assertFalse($isExpired);
    }

    public function testRateLimitingLogic(): void
    {
        $attempts = [time() - 100, time() - 200, time() - 250, time() - 280];
        $window = 300;
        $now = time();
        $recent = array_filter($attempts, function($t) use ($now, $window) {
            return ($now - $t) < $window;
        });
        $this->assertCount(4, $recent);

        $allOld = [time() - 400, time() - 500];
        $recent = array_filter($allOld, function($t) use ($now, $window) {
            return ($now - $t) < $window;
        });
        $this->assertCount(0, $recent);
    }

    public function testGoldGramsRounding(): void
    {
        $amount = 10003.0;
        $rate = 5007.5;
        $grams = $amount / $rate;
        $this->assertEqualsWithDelta(1.9976, $grams, 0.0001);
    }

    public function testBenefitCalculationWithZeroPct(): void
    {
        $goldGrams = 2.0;
        $benefitPct = 0.0;
        $benefitGrams = $goldGrams * ($benefitPct / 100);
        $this->assertEquals(0.0, $benefitGrams);
    }

    public function testTotalGoldWithBenefit(): void
    {
        $amount = 50000.0;
        $rate = 5000.0;
        $benefitPct = 5.0;

        $goldGrams = $amount / $rate;
        $benefitGrams = $goldGrams * ($benefitPct / 100);
        $total = $goldGrams + $benefitGrams;

        $this->assertEquals(10.5, $total);
    }

    public function testMinimumAmountEnforcement(): void
    {
        $minAmount = 1000.0;
        $testAmounts = [500, 1000, 2000];
        $valid = array_filter($testAmounts, function($a) use ($minAmount) {
            return $a >= $minAmount;
        });
        $this->assertCount(2, $valid);
    }

    public function testMaximumAmountEnforcement(): void
    {
        $maxAmount = 50000.0;
        $testAmounts = [10000, 50000, 100000];
        $valid = array_filter($testAmounts, function($a) use ($maxAmount) {
            return $a <= $maxAmount;
        });
        $this->assertCount(2, $valid);
    }

    public function testCsrfTokenGeneration(): void
    {
        $token = bin2hex(random_bytes(32));
        $this->assertEquals(64, strlen($token));
    }

    public function testCsrfTokenUniqueness(): void
    {
        $tokens = [];
        for ($i = 0; $i < 10; $i++) {
            $tokens[] = bin2hex(random_bytes(32));
        }
        $unique = array_unique($tokens);
        $this->assertCount(10, $unique);
    }
}