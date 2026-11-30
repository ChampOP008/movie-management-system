<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    echo "Testing database connection...<br>";
    
    // Database configuration
    $host = 'localhost';
    $dbname = 'movies';
    $username = 'postgres';
    $password = 'postgres'; // Default PostgreSQL password
    
    echo "Attempting to connect to database...<br>";
    echo "Host: $host<br>";
    echo "Database: $dbname<br>";
    echo "Username: $username<br>";
    
    $pdo = new PDO("pgsql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Successfully connected to database!<br>";
    
    // Test query
    $stmt = $pdo->query("SELECT 1");
    echo "Test query executed successfully!<br>";
    
} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage() . "<br>";
    echo "Error code: " . $e->getCode() . "<br>";
    echo "<br>Please check your PostgreSQL connection settings:<br>";
    echo "1. Make sure PostgreSQL service is running<br>";
    echo "2. Verify the password in pg_hba.conf<br>";
    echo "3. Check if the database 'movies' exists<br>";
} 