<?php
/**
 * DigiGold Scheme Helper Functions
 * Contains all benefit calculation and scheme management functions
 */

/**
 * Get benefit tier and percentage based on day number
 * @param int $dayNumber Day within scheme (1-330)
 * @return array ['tier' => 1-5, 'pct' => X.XX]
 */
function get_benefit_tier($dayNumber) {
    if ($dayNumber >= 301) {
        return ['tier' => 5, 'pct' => 0.00];
    } elseif ($dayNumber >= 226) {
        return ['tier' => 4, 'pct' => 0.75];
    } elseif ($dayNumber >= 151) {
        return ['tier' => 3, 'pct' => 2.00];
    } elseif ($dayNumber >= 76) {
        return ['tier' => 2, 'pct' => 3.75];
    } else {
        return ['tier' => 1, 'pct' => 5.00];
    }
}

/**
 * Calculate benefit gold for an enrollment
 * @param PDO $conn Database connection
 * @param int $enrollmentId User scheme enrollment ID
 * @return array ['base_grams' => X, 'benefit_grams' => Y, 'total_grams' => X+Y]
 */
function calculate_benefit_gold($conn, $enrollmentId) {
    $stmt = $conn->prepare("
        SELECT day_number, gold_grams_credited 
        FROM scheme_installments 
        WHERE enrollment_id = ? AND payment_status = 'completed'
        ORDER BY installment_number
    ");
    $stmt->execute([$enrollmentId]);
    $installments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $baseGrams = 0;
    $benefitGrams = 0;
    
    foreach ($installments as $inst) {
        $dayNumber = (int)$inst['day_number'];
        $grams = (float)$inst['gold_grams_credited'];
        $baseGrams += $grams;
        
        $tierData = get_benefit_tier($dayNumber);
        $benefitGrams += $grams * ($tierData['pct'] / 100);
    }
    
    return [
        'base_grams' => round($baseGrams, 4),
        'benefit_grams' => round($benefitGrams, 4),
        'total_grams' => round($baseGrams + $benefitGrams, 4)
    ];
}

/**
 * Check if scheme is mature (completed 330 days)
 * @param PDO $conn Database connection
 * @param int $enrollmentId User scheme enrollment ID
 * @return bool
 */
function is_scheme_mature($conn, $enrollmentId) {
    $stmt = $conn->prepare("SELECT maturity_date FROM user_scheme_enrollments WHERE id = ?");
    $stmt->execute([$enrollmentId]);
    $enrollment = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$enrollment) return false;
    
    return strtotime($enrollment['maturity_date']) <= time();
}

/**
 * Get current day number for an enrollment
 * @param PDO $conn Database connection
 * @param int $enrollmentId User scheme enrollment ID
 * @return int
 */
function get_current_day_number($conn, $enrollmentId) {
    $stmt = $conn->prepare("SELECT enrollment_date FROM user_scheme_enrollments WHERE id = ?");
    $stmt->execute([$enrollmentId]);
    $enrollment = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$enrollment) return 0;
    
    $enrollDate = strtotime($enrollment['enrollment_date']);
    $today = time();
    $dayNumber = (int)(($today - $enrollDate) / 86400) + 1;
    
    return max(1, min($dayNumber, 330));
}

/**
 * Get enrollment summary with all stats
 * @param PDO $conn Database connection
 * @param int $enrollmentId User scheme enrollment ID
 * @return array
 */
function get_enrollment_summary($conn, $enrollmentId) {
    $stmt = $conn->prepare("
        SELECT ue.*, gs.scheme_name, gs.benefit_tier_1_pct, gs.benefit_tier_2_pct, 
               gs.benefit_tier_3_pct, gs.benefit_tier_4_pct, gs.benefit_tier_5_pct,
               u.full_name, u.phone, u.email
        FROM user_scheme_enrollments ue
        JOIN gold_schemes gs ON ue.scheme_id = gs.id
        JOIN users u ON ue.user_id = u.id
        WHERE ue.id = ?
    ");
    $stmt->execute([$enrollmentId]);
    $enrollment = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$enrollment) return null;
    
    $benefit = calculate_benefit_gold($conn, $enrollmentId);
    $dayNumber = get_current_day_number($conn, $enrollmentId);
    $matured = is_scheme_mature($conn, $enrollmentId);
    
    return [
        'id' => $enrollment['id'],
        'user_id' => $enrollment['user_id'],
        'full_name' => $enrollment['full_name'],
        'phone' => $enrollment['phone'],
        'email' => $enrollment['email'],
        'scheme_name' => $enrollment['scheme_name'],
        'enrollment_date' => $enrollment['enrollment_date'],
        'maturity_date' => $enrollment['maturity_date'],
        'monthly_amount' => $enrollment['monthly_amount'],
        'status' => $enrollment['status'],
        'total_paid_inr' => $enrollment['total_paid_inr'],
        'total_gold_grams' => $benefit['base_grams'],
        'benefit_gold_grams' => $matured ? $benefit['benefit_grams'] : 0,
        'total_gold_with_benefit' => $benefit['total_grams'],
        'current_day' => $dayNumber,
        'is_mature' => $matured
    ];
}

/**
 * Format grams for display
 * @param float $grams
 * @return string
 */
function format_grams($grams) {
    return number_format($grams, 4) . ' g';
}

/**
 * Get active schemes list
 * @param PDO $conn Database connection
 * @return array
 */
function get_active_schemes($conn) {
    $stmt = $conn->query("SELECT * FROM gold_schemes WHERE is_active = 1 ORDER BY scheme_name");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Get user's active enrollment in a scheme
 * @param PDO $conn Database connection
 * @param int $userId
 * @param int $schemeId
 * @return array|null
 */
function get_user_scheme_enrollment($conn, $userId, $schemeId) {
    $stmt = $conn->prepare("
        SELECT * FROM user_scheme_enrollments 
        WHERE user_id = ? AND scheme_id = ? AND status IN ('active', 'matured')
    ");
    $stmt->execute([$userId, $schemeId]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Get user's all enrollments
 * @param PDO $conn Database connection
 * @param int $userId
 * @return array
 */
function get_user_enrollments($conn, $userId) {
    $stmt = $conn->prepare("
        SELECT ue.*, gs.scheme_name
        FROM user_scheme_enrollments ue
        JOIN gold_schemes gs ON ue.scheme_id = gs.id
        WHERE ue.user_id = ?
        ORDER BY ue.created_at DESC
    ");
    $stmt->execute([$userId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Get scheme by ID
 * @param PDO $conn Database connection
 * @param int $schemeId
 * @return array|null
 */
function get_scheme_by_id($conn, $schemeId) {
    $stmt = $conn->prepare("SELECT * FROM gold_schemes WHERE id = ?");
    $stmt->execute([$schemeId]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Get enrollment by ID
 * @param PDO $conn Database connection
 * @param int $enrollmentId
 * @return array|null
 */
function get_enrollment_by_id($conn, $enrollmentId) {
    $stmt = $conn->prepare("
        SELECT ue.*, gs.scheme_name, u.full_name, u.phone, u.email
        FROM user_scheme_enrollments ue
        JOIN gold_schemes gs ON ue.scheme_id = gs.id
        JOIN users u ON ue.user_id = u.id
        WHERE ue.id = ?
    ");
    $stmt->execute([$enrollmentId]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Get installments for an enrollment
 * @param PDO $conn Database connection
 * @param int $enrollmentId
 * @return array
 */
function get_enrollment_installments($conn, $enrollmentId) {
    $stmt = $conn->prepare("
        SELECT * FROM scheme_installments 
        WHERE enrollment_id = ?
        ORDER BY installment_number
    ");
    $stmt->execute([$enrollmentId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Check if installment paid for current month
 * @param PDO $conn Database connection
 * @param int $enrollmentId
 * @return bool
 */
function is_current_month_installment_paid($conn, $enrollmentId) {
    $currentMonth = date('Y-m');
    $stmt = $conn->prepare("
        SELECT COUNT(*) FROM scheme_installments 
        WHERE enrollment_id = ? AND DATE_FORMAT(payment_date, '%Y-%m') = ? AND payment_status = 'completed'
    ");
    $stmt->execute([$enrollmentId, $currentMonth]);
    return $stmt->fetchColumn() > 0;
}

/**
 * Get gold rate for scheme calculations
 * @param PDO $conn Database connection
 * @return float
 */
function get_scheme_gold_rate($conn) {
    $stmt = $conn->query("SELECT gold_22k FROM gold_rates ORDER BY effective_date DESC LIMIT 1");
    $rate = $stmt->fetch(PDO::FETCH_ASSOC);
    return $rate ? (float)$rate['gold_22k'] : 5000;
}

/**
 * Get scheme stats for admin dashboard
 * @param PDO $conn Database connection
 * @return array
 */
function get_scheme_stats($conn) {
    $stats = $conn->query("
        SELECT 
            COUNT(*) as total_schemes
        FROM gold_schemes WHERE is_active = 1
    ")->fetch(PDO::FETCH_ASSOC);
    
    $enrollStats = $conn->query("
        SELECT 
            COUNT(*) as total_enrollments,
            SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_enrollments,
            SUM(CASE WHEN status = 'matured' THEN 1 ELSE 0 END) as matured,
            SUM(CASE WHEN status = 'redeemed' THEN 1 ELSE 0 END) as redeemed,
            SUM(total_paid_inr) as total_collection,
            SUM(total_gold_grams) as total_gold
        FROM user_scheme_enrollments
    ")->fetch(PDO::FETCH_ASSOC);
    
    return array_merge($stats, $enrollStats);
}