<?php
require_once 'config.php';
require 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Set page title
$pageTitle = 'My Bookings';

// Get all bookings for the user
try {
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
        WHERE b.user_id = ?
        GROUP BY b.booking_id, m.title, m.poster_url, t.name, t.location, st.start_time, st.price
        ORDER BY b.booking_date DESC
    ', [$_SESSION['user_id']]);
    
    $bookings = $stmt->fetchAll();
    
    // Include header
    include 'header.php';
    ?>
    
    <main>
        <div class="container py-5">
            <h1 class="mb-4">My Bookings</h1>
            
            <?php if (empty($bookings)): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    You haven't made any bookings yet.
                    <a href="movies.php" class="alert-link">Browse movies</a> to make your first booking!
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($bookings as $booking): ?>
                        <div class="col-md-6">
                            <div class="card h-100">
                                <div class="row g-0">
                                    <div class="col-md-4">
                                        <?php if (!empty($booking['poster_url'])): ?>
                                            <img src="<?php echo htmlspecialchars($booking['poster_url']); ?>" 
                                                 alt="<?php echo htmlspecialchars($booking['movie_title']); ?>"
                                                 class="img-fluid rounded-start h-100 w-100 object-fit-cover">
                                        <?php else: ?>
                                            <div class="poster-placeholder h-100 rounded-start">
                                                <div class="poster-title"><?php echo htmlspecialchars($booking['movie_title']); ?></div>
                                                <div class="poster-label">No Poster</div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="col-md-8">
                                        <div class="card-body">
                                            <h5 class="card-title"><?php echo htmlspecialchars($booking['movie_title']); ?></h5>
                                            
                                            <div class="mb-3">
                                                <p class="mb-1">
                                                    <i class="fas fa-building me-2"></i>
                                                    <?php echo htmlspecialchars($booking['theater_name']); ?>
                                                </p>
                                                <p class="mb-1">
                                                    <i class="fas fa-map-marker-alt me-2"></i>
                                                    <?php echo htmlspecialchars($booking['location']); ?>
                                                </p>
                                                <p class="mb-1">
                                                    <i class="fas fa-calendar-alt me-2"></i>
                                                    <?php echo date('D, M d, Y', strtotime($booking['start_time'])); ?>
                                                </p>
                                                <p class="mb-1">
                                                    <i class="fas fa-clock me-2"></i>
                                                    <?php echo date('h:i A', strtotime($booking['start_time'])); ?>
                                                </p>
                                                <p class="mb-1">
                                                    <i class="fas fa-chair me-2"></i>
                                                    <?php echo $booking['total_seats']; ?> seat<?php echo $booking['total_seats'] > 1 ? 's' : ''; ?>
                                                </p>
                                                <p class="mb-0">
                                                    <i class="fas fa-ticket-alt me-2"></i>
                                                    Total Amount: ₹<?php echo number_format($booking['total_amount'], 2); ?>
                                                </p>
                                            </div>
                                            
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span class="badge bg-<?php echo $booking['status'] === 'Confirmed' ? 'success' : 'warning'; ?>">
                                                    <?php echo htmlspecialchars($booking['status']); ?>
                                                </span>
                                                <a href="booking_confirmation.php?booking_id=<?php echo $booking['booking_id']; ?>" 
                                                   class="btn btn-outline-primary btn-sm">
                                                    View Details
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
    
    <?php
    include 'footer.php';
    
} catch (Exception $e) {
    error_log("Error fetching bookings: " . $e->getMessage());
    include 'header.php';
    ?>
    <main>
        <div class="container py-5">
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle me-2"></i>
                An error occurred while fetching your bookings. Please try again later.
            </div>
        </div>
    </main>
    <?php
    include 'footer.php';
}
?> 