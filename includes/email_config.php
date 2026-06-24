<?php
// includes/email_config.php

if (!defined('SMTP_HOST')) {
    define('SMTP_HOST', 'smtp.gmail.com');
}
if (!defined('SMTP_PORT')) {
    define('SMTP_PORT', 587);
}
if (!defined('SMTP_USERNAME')) {
    define('SMTP_USERNAME', 'thangarojajewellers@gmail.com');
}
if (!defined('SMTP_PASSWORD')) {
    define('SMTP_PASSWORD', 'urkk qirv skvk wefg');
}
if (!defined('SMTP_FROM_EMAIL')) {
    define('SMTP_FROM_EMAIL', 'thangarojajewellers@gmail.com');
}
if (!defined('SMTP_FROM_NAME')) {
    define('SMTP_FROM_NAME', 'Thanga Roja Digi-Gold Support');
}
if (!defined('SMTP_SECURE')) {
    define('SMTP_SECURE', 'tls');
}

// Test if email config is working
function testEmailConfig() {
    return !empty(SMTP_USERNAME) && !empty(SMTP_PASSWORD) && SMTP_USERNAME != 'thangarojajewellers@gmail.com';
}
?>