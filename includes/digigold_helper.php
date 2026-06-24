<?php
require_once 'config.php';

function dg_get_active_schemes($conn) {
    $stmt = $conn->prepare("SELECT * FROM dg_schemes WHERE status = 'active' ORDER BY id ASC");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function dg_get_scheme_by_id($conn, $scheme_id) {
    $stmt = $conn->prepare("SELECT * FROM dg_schemes WHERE id = ?");
    $stmt->execute([$scheme_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function dg_get_current_gold_rate($conn) {
    $stmt = $conn->query("SELECT rate_22k FROM dg_gold_rates ORDER BY effective_date DESC LIMIT 1");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result ? (float)$result['rate_22k'] : 0;
}

function dg_get_enrollment($conn, $user_id, $scheme_id) {
    $stmt = $conn->prepare("SELECT * FROM dg_enrollments WHERE user_id = ? AND scheme_id = ? AND status = 'active' LIMIT 1");
    $stmt->execute([$user_id, $scheme_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function dg_get_enrollment_by_id($conn, $enrollment_id, $user_id) {
    $stmt = $conn->prepare("SELECT e.*, s.scheme_name, s.scheme_code, s.total_days, s.tier1_days, s.tier2_days, s.tier3_days, s.tier4_days, s.no_benefit_start_day 
                        FROM dg_enrollments e 
                        JOIN dg_schemes s ON e.scheme_id = s.id 
                        WHERE e.id = ? AND e.user_id = ?");
    $stmt->execute([$enrollment_id, $user_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function dg_calculate_day_number($enrollment_date, $total_days = 330) {
    $enroll = strtotime($enrollment_date);
    $today = strtotime(date('Y-m-d'));
    $days = floor(($today - $enroll) / (60 * 60 * 24)) + 1;
    return $days > 0 ? min($days, $total_days) : 1;
}

function dg_get_benefit_tier($scheme, $day_number) {
    $noBenefitStart = $scheme['no_benefit_start_day'] ?? 301;
    $tier1Days = $scheme['tier1_days'] ?? 75;
    $tier2Days = $tier1Days + ($scheme['tier2_days'] ?? 75);
    $tier3Days = $tier2Days + ($scheme['tier3_days'] ?? 75);
    $tier4Days = $tier3Days + ($scheme['tier4_days'] ?? 75);
    
    if ($day_number >= $noBenefitStart) {
        return ['tier' => 0, 'pct' => 0.00];
    } elseif ($day_number <= $tier1Days) {
        return ['tier' => 1, 'pct' => (float)($scheme['tier1_benefit_pct'] ?? 5.00)];
    } elseif ($day_number <= $tier2Days) {
        return ['tier' => 2, 'pct' => (float)($scheme['tier2_benefit_pct'] ?? 3.75)];
    } elseif ($day_number <= $tier3Days) {
        return ['tier' => 3, 'pct' => (float)($scheme['tier3_benefit_pct'] ?? 2.00)];
    } else {
        return ['tier' => 4, 'pct' => (float)($scheme['tier4_benefit_pct'] ?? 0.75)];
    }
}

function dg_calculate_gold_grams($rupee_amount, $rate_per_gram) {
    if ($rate_per_gram <= 0) return 0;
    return round($rupee_amount / $rate_per_gram, 6);
}

function dg_calculate_benefit_grams($gold_grams, $benefit_pct) {
    return round($gold_grams * $benefit_pct / 100, 6);
}

function dg_validate_pan_requirement($total_invested) {
    return $total_invested > 175000;
}

function dg_get_user_enrollments($conn, $user_id) {
    $stmt = $conn->prepare("SELECT e.*, s.scheme_name, s.scheme_code, s.total_days 
                        FROM dg_enrollments e 
                        JOIN dg_schemes s ON e.scheme_id = s.id 
                        WHERE e.user_id = ? 
                        ORDER BY e.enrollment_date DESC");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function dg_get_enrollment_payments($conn, $enrollment_id) {
    $stmt = $conn->prepare("SELECT * FROM dg_payments WHERE enrollment_id = ? ORDER BY payment_date ASC, day_number ASC");
    $stmt->execute([$enrollment_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function dg_calculate_total_benefit_grams($conn, $enrollment_id) {
    $stmt = $conn->prepare("SELECT SUM(benefit_grams) as total FROM dg_payments WHERE enrollment_id = ? AND status = 'success' AND benefit_tier > 0");
    $stmt->execute([$enrollment_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return (float)($result['total'] ?? 0);
}

function dg_check_maturity($enrollment) {
    return strtotime(date('Y-m-d')) >= strtotime($enrollment['maturity_date']);
}

function dg_check_lock_in($enrollment) {
    $lock_days = $enrollment['lock_in_days'] ?? 30;
    $lock_end = strtotime($enrollment['enrollment_date']) + ($lock_days * 24 * 60 * 60);
    return strtotime(date('Y-m-d')) < $lock_end;
}

function dg_check_redemption_deadline($enrollment) {
    return strtotime(date('Y-m-d')) > strtotime($enrollment['redemption_deadline']);
}

function dg_log_action($conn, $actor_id, $actor_type, $action, $table = null, $target_id = null, $details = null) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $stmt = $conn->prepare("INSERT INTO dg_audit_log (actor_id, actor_type, action, target_table, target_id, details, ip_address) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$actor_id, $actor_type, $action, $table, $target_id, $details, $ip]);
}

function dg_format_grams($grams) {
    return number_format($grams, 4) . ' g';
}

function dg_get_all_enrollments_admin($conn, $filters = []) {
    $sql = "SELECT e.*, s.scheme_name, s.scheme_code, u.username, u.full_name, u.email, u.phone 
           FROM dg_enrollments e 
           JOIN dg_schemes s ON e.scheme_id = s.id 
           JOIN users u ON e.user_id = u.id 
           WHERE 1=1";
    $params = [];
    
    if (!empty($filters['status'])) {
        $sql .= " AND e.status = ?";
        $params[] = $filters['status'];
    }
    if (!empty($filters['scheme_id'])) {
        $sql .= " AND e.scheme_id = ?";
        $params[] = $filters['scheme_id'];
    }
    if (!empty($filters['from_date'])) {
        $sql .= " AND e.enrollment_date >= ?";
        $params[] = $filters['from_date'];
    }
    if (!empty($filters['to_date'])) {
        $sql .= " AND e.enrollment_date <= ?";
        $params[] = $filters['to_date'];
    }
    if (!empty($filters['search'])) {
        $sql .= " AND (u.full_name LIKE ? OR u.email LIKE ? OR u.username LIKE ?)";
        $search = "%{$filters['search']}%";
        $params[] = $search;
        $params[] = $search;
        $params[] = $search;
    }
    
    $sql .= " ORDER BY e.created_at DESC";
    // Pagination: default 50 per page
    $perPage = 50;
    $page = isset($filters['page']) && $filters['page'] > 0 ? (int)$filters['page'] : 1;
    $offset = ($page - 1) * $perPage;
    $sql .= " LIMIT {$perPage} OFFSET {$offset}";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function dg_update_enrollment_totals($conn, $enrollment_id) {
    $stmt = $conn->prepare("SELECT SUM(rupee_amount) as total_inr, SUM(gold_grams_credited) as total_grams 
                        FROM dg_payments WHERE enrollment_id = ? AND status = 'success'");
    $stmt->execute([$enrollment_id]);
    $totals = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $total_inr = (float)($totals['total_inr'] ?? 0);
    $total_grams = (float)($totals['total_grams'] ?? 0);
    
    $benefit_grams = dg_calculate_total_benefit_grams($conn, $enrollment_id);
    $pan_required = dg_validate_pan_requirement($total_inr) ? 1 : 0;
    
    $stmt = $conn->prepare("UPDATE dg_enrollments SET total_invested_inr = ?, total_gold_grams = ?, benefit_gold_grams = ?, pan_required = ? WHERE id = ?");
    $stmt->execute([$total_inr, $total_grams, $benefit_grams, $pan_required, $enrollment_id]);
}

function dg_get_stores($conn) {
    $stmt = $conn->query("SELECT * FROM dg_stores WHERE is_active = 1 ORDER BY city, store_name");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}