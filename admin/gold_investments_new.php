<?php
/**
 * Clienta Digigold - DigiGold Investments (Legacy - Use dg_payments.php instead)
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';

Session::requireAdmin();

// Redirect to newdg_payments.php instead
header('Location: dg_payments.php');
exit();

// Legacy code removed - this file should not be used
// Use admin/dg_payments.php for DigiGold payment tracking
?>