<?php
// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h1>Database Connection Test</h1>";

// Include your db configuration
require_once 'config.php';
require_once 'db.php';

try {
    echo "<h2>Connection settings</h2>";
    echo "<pre>";
    // Print defined constants
    echo "Defined constants:\n";
    $constants = get_defined_constants(true);
    foreach ($constants['user'] as $name => $value) {
        if (strpos($name, 'DB_') === 0) {
            echo "$name = " . (strpos($name, 'PASSWORD') !== false ? '[HIDDEN]' : $value) . "\n";
        }
    }
    echo "</pre>";
    
    echo "<h2>Testing DB connection</h2>";
    
    // Try a simple query
    $result = db_query("SELECT 1 as test");
    $data = $result->fetch();
    
    if ($data && isset($data['test']) && $data['test'] == 1) {
        echo "<div style='color: green; font-weight: bold;'>✅ Database connection successful!</div>";
    } else {
        echo "<div style='color: red; font-weight: bold;'>❌ Query returned unexpected result.</div>";
    }
    
    // Check for specific tables
    echo "<h2>Checking tables</h2>";
    
    $tables = [
        'movies',
        'theaters',
        'screens',
        'showtimes',
        'seats',
        'bookings',
        'booking_seats',
        'users'
    ];
    
    echo "<ul>";
    foreach ($tables as $table) {
        try {
            $result = db_query("SELECT COUNT(*) as count FROM $table");
            $count = $result->fetch()['count'];
            echo "<li style='color: green;'>✅ Table '$table' exists with $count records</li>";
        } catch (Exception $e) {
            echo "<li style='color: red;'>❌ Table '$table' issue: " . $e->getMessage() . "</li>";
        }
    }
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<div style='color: red; font-weight: bold;'>❌ Database connection failed: " . $e->getMessage() . "</div>";
    
    // Show the PDO connection code for reference
    echo "<h2>Check your db.php file</h2>";
    echo "<p>Make sure your database connection settings are correct.</p>";
}
?> 