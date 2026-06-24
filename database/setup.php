<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
    header('Location: ../login.php');
    exit();
}

// Check if database already exists
$check_db = $conn->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = 'clinta_chit'");

if ($check_db->rowCount() > 0) {
    echo "<div class='alert alert-warning'>Database already exists!</div>";
} else {
    // Read SQL file
    $sql_file = 'clinta_chit.sql';
    $sql = file_get_contents($sql_file);
    
    try {
        // Execute SQL
        $conn->exec($sql);
        echo "<div class='alert alert-success'>Database setup completed successfully!</div>";
    } catch(PDOException $e) {
        echo "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Setup | CLINTA DIGI-GOLD</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="card">
            <div class="card-header">
                <h3>Database Setup</h3>
            </div>
            <div class="card-body">
                <?php
                if ($check_db->rowCount() > 0) {
                    echo "<p>Database is already set up. You can:</p>";
                    echo "<a href='../admin/' class='btn btn-primary'>Go to Admin Panel</a>";
                } else {
                    echo "<p>Click the button below to set up the database:</p>";
                    echo "<form method='post'>";
                    echo "<button type='submit' name='setup' class='btn btn-primary'>Setup Database</button>";
                    echo "</form>";
                }
                ?>
            </div>
        </div>
    </div>
</body>
</html>