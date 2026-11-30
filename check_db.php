<?php
require_once 'config.php';
require 'db.php';

try {
    echo "Checking database connection...<br>";
    
    // Check if screens table exists
    $stmt = db_query("SHOW TABLES LIKE 'screens'");
    if ($stmt->rowCount() === 0) {
        echo "Error: screens table does not exist!<br>";
        exit;
    }
    echo "screens table exists.<br>";
    
    // Check if seats table exists
    $stmt = db_query("SHOW TABLES LIKE 'seats'");
    if ($stmt->rowCount() === 0) {
        echo "Error: seats table does not exist!<br>";
        exit;
    }
    echo "seats table exists.<br>";
    
    // Get screens count
    $stmt = db_query("SELECT COUNT(*) as count FROM screens");
    $screens = $stmt->fetch();
    echo "Number of screens: " . $screens['count'] . "<br>";
    
    // Get seats count
    $stmt = db_query("SELECT COUNT(*) as count FROM seats");
    $seats = $stmt->fetch();
    echo "Number of seats: " . $seats['count'] . "<br>";
    
    echo "<br>Database check completed successfully!";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "<br>";
    error_log("Database check error: " . $e->getMessage());
} 