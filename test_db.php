<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require 'db.php';

try {
    echo "<h2>Database Connection Test</h2>";
    
    // Test connection
    $pdo->query('SELECT 1');
    echo "<p style='color: green;'>✓ Database connection successful</p>";
    
    // List all tables
    echo "<h3>Database Tables:</h3>";
    $tables = $pdo->query("SELECT table_name FROM information_schema.tables WHERE table_schema = 'public'")->fetchAll();
    echo "<ul>";
    foreach ($tables as $table) {
        echo "<li>" . $table['table_name'] . "</li>";
    }
    echo "</ul>";
    
    // Check required tables structure
    $required_tables = ['bookings', 'showtimes', 'movies', 'screens', 'theaters'];
    echo "<h3>Required Tables Check:</h3>";
    foreach ($required_tables as $table) {
        try {
            $columns = $pdo->query("SELECT column_name, data_type FROM information_schema.columns WHERE table_name = '$table'")->fetchAll();
            echo "<h4>$table:</h4>";
            echo "<ul>";
            foreach ($columns as $column) {
                echo "<li>" . $column['column_name'] . " (" . $column['data_type'] . ")</li>";
            }
            echo "</ul>";
        } catch (PDOException $e) {
            echo "<p style='color: red;'>✗ Error checking table $table: " . $e->getMessage() . "</p>";
        }
    }
    
    // Test the bookings query
    echo "<h3>Test Bookings Query:</h3>";
    $test_user_id = 1; // Replace with a valid user ID from your database
    $stmt = $pdo->prepare('
        SELECT 
            b.booking_id,
            b.booking_date,
            b.total_amount,
            b.status as booking_status,
            b.payment_method,
            m.title as movie_title,
            m.poster_url,
            m.duration,
            t.name as theater_name,
            t.location as theater_location,
            s.screen_name,
            st.start_time,
            st.end_time,
            st.price as ticket_price
        FROM bookings b
        JOIN showtimes st ON b.showtime_id = st.showtime_id
        JOIN movies m ON st.movie_id = m.movie_id
        JOIN screens s ON st.screen_id = s.screen_id
        JOIN theaters t ON s.theater_id = t.theater_id
        WHERE b.user_id = :user_id
        ORDER BY b.booking_date DESC
    ');
    
    $stmt->execute(['user_id' => $test_user_id]);
    $bookings = $stmt->fetchAll();
    
    echo "<p>Number of bookings found: " . count($bookings) . "</p>";
    if (!empty($bookings)) {
        echo "<pre>";
        print_r($bookings[0]);
        echo "</pre>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>✗ Database Error: " . $e->getMessage() . "</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ General Error: " . $e->getMessage() . "</p>";
}
?> 