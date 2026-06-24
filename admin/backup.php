<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';

// Check admin access
Session::requireAdmin();

// Set headers for download
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="clienta_digigold_backup_' . date('Y-m-d_H-i-s') . '.sql"');

echo "-- Clienta Digigold Database Backup\n";
echo "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";

// Get all tables
$tables_query = $conn->query("SHOW TABLES");
while ($table = $tables_query->fetch(PDO::FETCH_NUM)) {
    $table_name = $table[0];
    
    // Get create table statement
    $create_query = $conn->query("SHOW CREATE TABLE `$table_name`");
    $create = $create_query->fetch(PDO::FETCH_ASSOC);
    
    echo "DROP TABLE IF EXISTS `$table_name`;\n";
    echo $create['Create Table'] . ";\n\n";
    
    // Get data
    $data_query = $conn->query("SELECT * FROM `$table_name`");
    while ($row = $data_query->fetch(PDO::FETCH_ASSOC)) {
        $columns = array_keys($row);
        $values = array_map(function($val) {
            if (is_null($val)) return 'NULL';
            return "'" . addslashes($val) . "'";
        }, array_values($row));
        
        echo "INSERT INTO `$table_name` (`" . implode('`, `', $columns) . "`) VALUES (" . implode(', ', $values) . ");\n";
    }
    
    echo "\n\n";
}

echo "-- Backup complete\n";
exit;