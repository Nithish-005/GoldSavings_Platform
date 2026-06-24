<?php
// generate-vapid-keys.php
require_once 'vendor/autoload.php';

use Minishlink\WebPush\VAPID;

$vapidKeys = VAPID::createVapidKeys();

echo "Public Key: " . $vapidKeys['publicKey'] . "\n";
echo "Private Key: " . $vapidKeys['privateKey'] . "\n";
echo "\nCopy these keys to your configuration.\n";
?>