<?php
require_once 'config.php';

try {
    $dsn = "pgsql:host=" . DB_HOST . ";port=" . (defined('DB_PORT') ? DB_PORT : '5432') . ";dbname=" . DB_NAME;
    $pdo = new PDO(
        $dsn,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
    
    // Test the connection
    $pdo->query('SELECT 1');
} catch (PDOException $e) {
    error_log("Database Connection Error: " . $e->getMessage());
    error_log("DSN: pgsql:host=" . DB_HOST . ";dbname=" . DB_NAME);
    error_log("User: " . DB_USER);
    die("Database connection failed. Please try again later.");
}

// Helper function for database queries
function db_query($sql, $params = []) {
    global $pdo;
    try {
        error_log("Executing query: " . $sql);
        error_log("Parameters: " . print_r($params, true));
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    } catch (PDOException $e) {
        error_log("Query Error: " . $e->getMessage());
        error_log("SQL State: " . $e->getCode());
        error_log("Error Info: " . print_r($e->errorInfo, true));
        error_log("SQL Query: " . $sql);
        error_log("Parameters: " . print_r($params, true));
        
        // Throw the actual error message in development
        if (defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
            throw new Exception($e->getMessage());
        } else {
            // Generic error in production
            throw new Exception("A database error occurred. Please try again later.");
        }
    }
}
?>
