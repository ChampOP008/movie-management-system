<?php
require_once 'config.php';

require 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Check if booking ID is provided
if (!isset($_GET['booking_id'])) {
    header('Location: movies.php');
    exit;
}

$booking_id = $_GET['booking_id'];

try {
    // Get booking details
    $stmt = db_query('
        SELECT b.*, m.title as movie_title, m.poster_url, 
               t.name as theater_name, t.location,
               st.start_time, st.price as ticket_price,
               COUNT(bs.seat_id) as total_seats
        FROM bookings b
        JOIN showtimes st ON b.showtime_id = st.showtime_id
        JOIN movies m ON st.movie_id = m.movie_id
        JOIN screens s ON st.screen_id = s.screen_id
        JOIN theaters t ON s.theater_id = t.theater_id
        JOIN booking_seats bs ON b.booking_id = bs.booking_id
        WHERE b.booking_id = ? AND b.user_id = ?
        GROUP BY b.booking_id, m.title, m.poster_url, t.name, t.location, st.start_time, st.price
    ', [$booking_id, $_SESSION['user_id']]);
    
    $booking = $stmt->fetch();
    
    if (!$booking) {
        throw new Exception('Booking not found');
    }
    
    // Get booked seats with seat numbers and row numbers
    $stmt = db_query('
        SELECT CONCAT(\'Row \', s.row_number, \' Seat \', s.seat_number) as seat_label
        FROM booking_seats bs
        JOIN seats s ON bs.seat_id = s.seat_id
        WHERE bs.booking_id = ?
        ORDER BY s.row_number, s.seat_number
    ', [$booking_id]);
    $seats = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Set page title
    $pageTitle = 'Booking Confirmation';
    
    // Include header
    include 'header.php';
    ?>
    
    <main>
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="card shadow-sm">
                        <div class="card-body p-4">
                            <div class="text-center mb-4">
                                <i class="fas fa-check-circle text-success fa-4x mb-3"></i>
                                <h2 class="card-title">Booking Confirmed!</h2>
                                <p class="text-muted">Thank you for choosing MovieBooking</p>
                            </div>
                            
                            <div class="row g-4">
                                <div class="col-md-4">
                                    <?php if (!empty($booking['poster_url'])): ?>
                                        <img src="<?php echo htmlspecialchars($booking['poster_url']); ?>" 
                                             alt="<?php echo htmlspecialchars($booking['movie_title']); ?>"
                                             class="img-fluid rounded">
                                    <?php endif; ?>
                                </div>
                                
                                <div class="col-md-8">
                                    <h4><?php echo htmlspecialchars($booking['movie_title']); ?></h4>
                                    <p class="mb-2">
                                        <i class="fas fa-building me-2"></i>
                                        <?php echo htmlspecialchars($booking['theater_name']); ?>
                                    </p>
                                    <p class="mb-2">
                                        <i class="fas fa-map-marker-alt me-2"></i>
                                        <?php echo htmlspecialchars($booking['location']); ?>
                                    </p>
                                    <p class="mb-2">
                                        <i class="fas fa-calendar-alt me-2"></i>
                                        <?php echo date('D, M d, Y', strtotime($booking['start_time'])); ?>
                                    </p>
                                    <p class="mb-2">
                                        <i class="fas fa-clock me-2"></i>
                                        <?php echo date('h:i A', strtotime($booking['start_time'])); ?>
                                    </p>
                                    <p class="mb-2">
                                        <i class="fas fa-chair me-2"></i>
                                        Seats: <?php echo implode(', ', $seats); ?>
                                    </p>
                                    <p class="mb-2">
                                        <i class="fas fa-ticket-alt me-2"></i>
                                        Total Amount: ₹<?php echo number_format($booking['total_amount'], 2); ?>
                                    </p>
                                </div>
                            </div>
                            
                            <div class="mt-4 text-center">
                                <a href="bookings.php" class="btn btn-primary me-2">
                                    <i class="fas fa-list me-2"></i>View All Bookings
                                </a>
                                <a href="movies.php" class="btn btn-outline-primary">
                                    <i class="fas fa-film me-2"></i>Book Another Movie
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <?php
    include 'footer.php';
    
} catch (Exception $e) {
    error_log("Booking confirmation error: " . $e->getMessage());
    include 'header.php';
    ?>
    <main>
        <div class="container py-5">
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?php echo htmlspecialchars($e->getMessage()); ?>
            </div>
        </div>
    </main>
    <?php
    include 'footer.php';
}
?> 