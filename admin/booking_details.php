<?php
require '../db.php';
require 'includes/auth.php';

// Check if booking ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: bookings.php');
    exit;
}

$booking_id = $_GET['id'];

// Handle booking cancellation
if (isset($_POST['cancel_booking']) && $_POST['cancel_booking'] == 1) {
    try {
        // Update booking status to cancelled
        $stmt = $pdo->prepare("UPDATE bookings SET status = 'Cancelled' WHERE booking_id = ?");
        $stmt->execute([$booking_id]);
        
        $success = "Booking cancelled successfully";
    } catch (PDOException $e) {
        $error = "Error cancelling booking: " . $e->getMessage();
    }
}

// Handle booking completion
if (isset($_POST['complete_booking']) && $_POST['complete_booking'] == 1) {
    try {
        // Update booking status to completed
        $stmt = $pdo->prepare("UPDATE bookings SET status = 'Completed' WHERE booking_id = ?");
        $stmt->execute([$booking_id]);
        
        $success = "Booking marked as completed successfully";
    } catch (PDOException $e) {
        $error = "Error updating booking: " . $e->getMessage();
    }
}

// Get booking details
$stmt = $pdo->prepare("
    SELECT b.*, u.username, u.email, u.first_name, u.last_name, u.phone,
           m.title as movie_title, m.poster_url, t.name as theater_name, 
           s.start_time, sc.screen_name, s.price
    FROM bookings b
    JOIN users u ON b.user_id = u.user_id
    JOIN showtimes s ON b.showtime_id = s.showtime_id
    JOIN movies m ON s.movie_id = m.movie_id
    JOIN screens sc ON s.screen_id = sc.screen_id
    JOIN theaters t ON sc.theater_id = t.theater_id
    WHERE b.booking_id = ?
");
$stmt->execute([$booking_id]);
$booking = $stmt->fetch();

if (!$booking) {
    header('Location: bookings.php');
    exit;
}

// Get seats for this booking
$stmt = $pdo->prepare("
    SELECT seat_id
    FROM booking_seats
    WHERE booking_id = ?
    ORDER BY seat_id
");
$stmt->execute([$booking_id]);
$seats = $stmt->fetchAll();

// Format date and time
$startDateTime = new DateTime($booking['start_time']);
$showDate = $startDateTime->format('d M Y');
$showTime = $startDateTime->format('h:i A');
$bookingDateTime = new DateTime($booking['booking_date']);
$bookingDate = $bookingDateTime->format('d M Y h:i A');

// Include header
include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3">Booking Details</h1>
        <a href="bookings.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Bookings
        </a>
    </div>
    
    <?php if (isset($success)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo $success; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <div class="row">
        <div class="col-md-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold">Booking #<?php echo $booking['booking_id']; ?></h6>
                    <div>
                        <?php if ($booking['status'] == 'Confirmed'): ?>
                            <span class="badge bg-success">Confirmed</span>
                        <?php elseif ($booking['status'] == 'Completed'): ?>
                            <span class="badge bg-info">Completed</span>
                        <?php elseif ($booking['status'] == 'Cancelled'): ?>
                            <span class="badge bg-danger">Cancelled</span>
                        <?php else: ?>
                            <span class="badge bg-secondary"><?php echo $booking['status']; ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h5 class="mb-3">Movie Details</h5>
                            <p><strong>Movie:</strong> <?php echo htmlspecialchars($booking['movie_title']); ?></p>
                            <p><strong>Theater:</strong> <?php echo htmlspecialchars($booking['theater_name']); ?></p>
                            <p><strong>Screen:</strong> <?php echo htmlspecialchars($booking['screen_name']); ?></p>
                            <p><strong>Date:</strong> <?php echo $showDate; ?></p>
                            <p><strong>Time:</strong> <?php echo $showTime; ?></p>
                        </div>
                        <div class="col-md-6">
                            <h5 class="mb-3">Booking Details</h5>
                            <p><strong>Booking ID:</strong> <?php echo $booking['booking_id']; ?></p>
                            <p><strong>Booking Date:</strong> <?php echo $bookingDate; ?></p>
                            <p><strong>Ticket Price:</strong> ₹<?php echo number_format($booking['price'], 2); ?> per seat</p>
                            <p><strong>Total Amount:</strong> ₹<?php echo number_format($booking['total_amount'], 2); ?></p>
                            <p><strong>Payment Method:</strong> <?php echo htmlspecialchars($booking['payment_method'] ?? 'Online'); ?></p>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <h5 class="mb-3">User Details</h5>
                            <p><strong>Username:</strong> <?php echo htmlspecialchars($booking['username']); ?></p>
                            <p><strong>Name:</strong> <?php echo htmlspecialchars(trim($booking['first_name'] . ' ' . $booking['last_name'])); ?></p>
                            <p><strong>Email:</strong> <?php echo htmlspecialchars($booking['email']); ?></p>
                            <p><strong>Phone:</strong> <?php echo htmlspecialchars($booking['phone'] ?? 'N/A'); ?></p>
                        </div>
                        <div class="col-md-6">
                            <h5 class="mb-3">Seat Details</h5>
                            <div class="d-flex flex-wrap">
                                <?php foreach ($seats as $seat): ?>
                                    <span class="badge bg-primary me-2 mb-2 p-2">Seat #<?php echo $seat['seat_id']; ?></span>
                                <?php endforeach; ?>
                            </div>
                            <p class="mt-2"><strong>Total Seats:</strong> <?php echo count($seats); ?></p>
                        </div>
                    </div>
                    
                    <?php if ($booking['status'] == 'Confirmed'): ?>
                        <hr>
                        <div class="d-flex justify-content-end">
                            <button type="button" class="btn btn-danger me-2" data-bs-toggle="modal" data-bs-target="#cancelModal">
                                <i class="fas fa-times me-2"></i>Cancel Booking
                            </button>
                            <form method="POST" action="">
                                <input type="hidden" name="complete_booking" value="1">
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-check me-2"></i>Mark as Completed
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold">Movie Poster</h6>
                </div>
                <div class="card-body text-center">
                    <?php if (!empty($booking['poster_url'])): ?>
                        <img src="<?php echo htmlspecialchars($booking['poster_url']); ?>" alt="<?php echo htmlspecialchars($booking['movie_title']); ?>" class="img-fluid rounded" style="max-height: 400px;">
                    <?php else: ?>
                        <div class="alert alert-info">No poster available</div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold">Actions</h6>
                </div>
                <div class="card-body">
                    <a href="user_bookings.php?id=<?php echo $booking['user_id']; ?>" class="btn btn-primary btn-block mb-2">
                        <i class="fas fa-user me-2"></i>View User's Bookings
                    </a>
                    <a href="mailto:<?php echo htmlspecialchars($booking['email']); ?>" class="btn btn-info btn-block">
                        <i class="fas fa-envelope me-2"></i>Email User
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Cancel Booking Modal -->
    <?php if ($booking['status'] == 'Confirmed'): ?>
    <div class="modal fade" id="cancelModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Cancellation</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to cancel this booking?</p>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        This action cannot be undone. The seats will be released for booking by other users.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <form method="POST" action="">
                        <input type="hidden" name="cancel_booking" value="1">
                        <button type="submit" class="btn btn-danger">Cancel Booking</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?> 