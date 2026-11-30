<?php
require_once 'config.php';

require 'db.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Validate POST data
if (!isset($_POST['movie_id']) || !isset($_POST['theater_id']) || 
    !isset($_POST['showtime_id']) || !isset($_POST['selected_seats']) || 
    empty($_POST['selected_seats'])) {
    $_SESSION['error'] = "Please select seats to continue.";
    header("Location: booking.php?movie_id=" . $_POST['movie_id'] . 
           "&theater_id=" . $_POST['theater_id'] . 
           "&showtime_id=" . $_POST['showtime_id']);
    exit;
}

try {
    // Get input data
    $user_id = $_SESSION['user_id'];
    $movie_id = $_POST['movie_id'];
    $theater_id = $_POST['theater_id'];
    $showtime_id = $_POST['showtime_id'];
    $selected_seats = $_POST['selected_seats']; // This is already an array

    // Debug log
    error_log("Processing booking with data:");
    error_log("User ID: " . $user_id);
    error_log("Movie ID: " . $movie_id);
    error_log("Theater ID: " . $theater_id);
    error_log("Showtime ID: " . $showtime_id);
    error_log("Selected seats: " . print_r($selected_seats, true));

    // Validate showtime exists and get price
    $stmt = db_query("SELECT showtime_id, price FROM showtimes WHERE showtime_id = ?", [$showtime_id]);
    $showtime = $stmt->fetch();
    if (!$showtime) {
        throw new Exception('Invalid showtime');
    }

    // Calculate total amount
    $total_amount = count($selected_seats) * $showtime['price'];

    // Start transaction
    global $pdo;
    $pdo->beginTransaction();

    // Create booking
    $stmt = $pdo->prepare(
        "INSERT INTO bookings (user_id, showtime_id, booking_date, total_amount, status) 
         VALUES (?, ?, NOW(), ?, 'confirmed')"
    );
    $stmt->execute([$user_id, $showtime_id, $total_amount]);

    // Get the booking ID
    $booking_id = $pdo->lastInsertId();

    // Insert seat bookings
    $stmt = $pdo->prepare(
        "INSERT INTO booking_seats (booking_id, seat_id) VALUES (?, ?)"
    );
    
    foreach ($selected_seats as $seat_id) {
        $stmt->execute([$booking_id, $seat_id]);
    }

    // Commit transaction
    $pdo->commit();

    // Redirect to booking confirmation
    header("Location: booking_confirmation.php?booking_id=" . $booking_id);
    exit;

} catch (Exception $e) {
    // Rollback transaction on error
    global $pdo;
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    error_log("Error processing booking: " . $e->getMessage());
    $_SESSION['error'] = "Error processing booking: " . $e->getMessage();
    header("Location: booking.php?movie_id=$movie_id&theater_id=$theater_id&showtime_id=$showtime_id");
    exit;
}
?> 