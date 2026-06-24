<?php
/**
 * Secure Session Configuration
 * Must be included BEFORE session_start() is called.
 */

ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.use_strict_mode', '1');
ini_set('session.gc_maxlifetime', '7200');

// Only enable secure cookies in production (when using HTTPS)
if (defined('APP_ENV') && APP_ENV === 'production') {
    ini_set('session.cookie_secure', '1');
}