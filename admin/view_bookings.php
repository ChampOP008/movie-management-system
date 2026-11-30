<?php
require '../db.php';
require 'includes/auth.php';

// Check if showtime ID is provided
if (!isset($_GET['showtime_id']) || empty($_GET['showtime_id'])) {
    header('Location: showtimes.php');
    exit;
}

$showtime_id = $_GET['showtime_id'];

// Get showtime details with movie, screen and theater info
$stmt = $pdo->prepare("
    SELECT s.*, 
           m.title as movie_title, 
           m.poster_url,
           sc.screen_name, 
           sc.seating_capacity,
           t.name as theater_name,
           t.theater_id
    FROM showtimes s
    JOIN movies m ON s.movie_id = m.movie_id
    JOIN screens sc ON s.screen_id = sc.screen_id
    JOIN theaters t ON sc.theater_id = t.theater_id
    WHERE s.showtime_id = ?
");
$stmt->execute([$showtime_id]);
$showtime = $stmt->fetch();

if (!$showtime) {
    header('Location: showtimes.php');
    exit;
}

// Format date and time
$startTime = new DateTime($showtime['start_time']);
$formattedDate = $startTime->format('l, F j, Y');
$formattedTime = $startTime->format('h:i A');

// Get all bookings for this showtime
$stmt = $pdo->prepare("
    SELECT b.*,
           u.username as customer_name,
           u.email as customer_email,
           u.phone as customer_phone,
           string_agg(CONCAT('Row ', s.row_number::text, ' Seat ', s.seat_number::text), ', ' ORDER BY s.row_number, s.seat_number) as seat_info
    FROM bookings b
    LEFT JOIN users u ON b.user_id = u.user_id
    LEFT JOIN booking_seats bs ON b.booking_id = bs.booking_id
    LEFT JOIN seats s ON bs.seat_id = s.seat_id
    WHERE b.showtime_id = ?
    GROUP BY b.booking_id, b.user_id, b.showtime_id, b.booking_date, b.total_amount, b.status, b.payment_method,
             u.username, u.email, u.phone
    ORDER BY b.booking_id DESC
");
$stmt->execute([$showtime_id]);
$bookings = $stmt->fetchAll();

// Calculate statistics
$totalSeats = $showtime['seating_capacity'];
$bookedSeats = count($bookings);
$availableSeats = $totalSeats - $bookedSeats;
$occupancyRate = ($totalSeats > 0) ? ($bookedSeats / $totalSeats) * 100 : 0;

// Calculate revenue
$totalRevenue = 0;
foreach ($bookings as $booking) {
    $totalRevenue += $booking['total_amount'];
}

// Handle booking cancellation
if (isset($_GET['cancel_booking']) && !empty($_GET['cancel_booking'])) {
    $booking_id = $_GET['cancel_booking'];
    
    try {
        // Check if booking belongs to this showtime
        $stmt = $pdo->prepare("SELECT * FROM bookings WHERE booking_id = ? AND showtime_id = ?");
        $stmt->execute([$booking_id, $showtime_id]);
        $booking = $stmt->fetch();
        
        if ($booking) {
            // Cancel booking
            $stmt = $pdo->prepare("DELETE FROM bookings WHERE booking_id = ?");
            $stmt->execute([$booking_id]);
            
            $success = "Booking #" . $booking_id . " cancelled successfully";
            
            // Refresh page to update statistics
            header("Location: view_bookings.php?showtime_id=" . $showtime_id . "&success=" . urlencode($success));
            exit;
        } else {
            $error = "Booking not found or does not belong to this showtime";
        }
    } catch (PDOException $e) {
        $error = "Error cancelling booking: " . $e->getMessage();
    }
}

// Check for success message in URL
if (isset($_GET['success'])) {
    $success = $_GET['success'];
}

// Include header
include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3">Bookings for Showtime</h1>
        <div>
            <a href="edit_showtime.php?id=<?php echo $showtime_id; ?>" class="btn btn-primary me-2">
                <i class="fas fa-edit me-2"></i>Edit Showtime
            </a>
            <a href="showtimes.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back to Showtimes
            </a>
        </div>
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
        <div class="col-lg-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold">Showtime Details</h6>
                </div>
                <div class="card-body">
                    <div class="text-center mb-3">
                        <?php if (!empty($showtime['poster_url'])): ?>
                            <img src="../<?php echo $showtime['poster_url']; ?>" alt="<?php echo htmlspecialchars($showtime['movie_title']); ?>" 
                                class="img-fluid rounded" style="max-height: 200px;">
                        <?php else: ?>
                            <div class="bg-light rounded p-4 text-center">
                                <i class="fas fa-film fa-3x text-secondary"></i>
                                <p class="mt-2 text-muted">No poster available</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <h5 class="text-center"><?php echo htmlspecialchars($showtime['movie_title']); ?></h5>
                    
                    <hr>
                    
                    <p><strong>Date:</strong> <?php echo $formattedDate; ?></p>
                    <p><strong>Time:</strong> <?php echo $formattedTime; ?></p>
                    <p><strong>Theater:</strong> <?php echo htmlspecialchars($showtime['theater_name']); ?></p>
                    <p><strong>Screen:</strong> <?php echo htmlspecialchars($showtime['screen_name']); ?></p>
                    <p><strong>Price:</strong> $<?php echo number_format($showtime['price'], 2); ?></p>
                    
                    <div class="mt-3">
                        <a href="../movie.php?id=<?php echo $showtime['movie_id']; ?>" target="_blank" class="btn btn-sm btn-outline-primary w-100">
                            <i class="fas fa-external-link-alt me-2"></i>View Movie Page
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold">Occupancy Statistics</h6>
                </div>
                <div class="card-body">
                    <div class="mb-4">
                        <h6 class="small font-weight-bold">Occupancy Rate <span class="float-end"><?php echo round($occupancyRate, 1); ?>%</span></h6>
                        <div class="progress mb-4">
                            <div class="progress-bar <?php echo $occupancyRate > 80 ? 'bg-danger' : ($occupancyRate > 50 ? 'bg-warning' : 'bg-success'); ?>" role="progressbar" style="width: <?php echo $occupancyRate; ?>%"
                                aria-valuenow="<?php echo $occupancyRate; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>
                    
                    <div class="row text-center">
                        <div class="col-md-4 mb-3">
                            <div class="card border-left-primary shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                                Total Seats</div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $totalSeats; ?></div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="fas fa-chair fa-2x text-gray-300"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <div class="card border-left-success shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                                Booked</div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $bookedSeats; ?></div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="fas fa-ticket-alt fa-2x text-gray-300"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <div class="card border-left-warning shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                                Available</div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $availableSeats; ?></div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="fas fa-couch fa-2x text-gray-300"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-center mt-3">
                        <h4>Total Revenue</h4>
                        <h2 class="text-success">$<?php echo number_format($totalRevenue, 2); ?></h2>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold">All Bookings</h6>
                    <span class="badge bg-primary"><?php echo count($bookings); ?> bookings</span>
                </div>
                <div class="card-body">
                    <?php if (empty($bookings)): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            No bookings have been made for this showtime yet.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-bordered" id="bookingsTable" width="100%" cellspacing="0">
                                <thead>
                                    <tr>
                                        <th>Booking ID</th>
                                        <th>Customer</th>
                                        <th>Seats</th>
                                        <th>Amount</th>
                                        <th>Booking Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($bookings as $booking): ?>
                                        <?php
                                        $bookingDate = new DateTime($booking['booking_date']);
                                        $formattedBookingDate = $bookingDate->format('M j, Y g:i A');
                                        ?>
                                        <tr>
                                            <td>#<?php echo $booking['booking_id']; ?></td>
                                            <td>
                                                <?php if (!empty($booking['customer_name'])): ?>
                                                    <strong><?php echo htmlspecialchars($booking['customer_name']); ?></strong><br>
                                                    <small><?php echo htmlspecialchars($booking['customer_email'] ?? 'No email provided'); ?></small>
                                                    <?php if (!empty($booking['customer_phone'])): ?>
                                                        <br><small><?php echo htmlspecialchars($booking['customer_phone']); ?></small>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="text-muted">Guest Booking</span><br>
                                                    <small><?php echo htmlspecialchars($booking['customer_email'] ?? 'No email provided'); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php 
                                                if (!empty($booking['seat_info'])) {
                                                    $seats = explode(',', $booking['seat_info']);
                                                    echo count($seats) . ' seats<br>';
                                                    echo '<small class="text-muted">' . implode(', ', $seats) . '</small>';
                                                } else {
                                                    echo 'No seats found';
                                                }
                                                ?>
                                            </td>
                                            <td>$<?php echo number_format($booking['total_amount'], 2); ?></td>
                                            <td><?php echo $formattedBookingDate; ?></td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="view_booking.php?id=<?php echo $booking['booking_id']; ?>" class="btn btn-info" title="View Details">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="view_bookings.php?showtime_id=<?php echo $showtime_id; ?>&cancel_booking=<?php echo $booking['booking_id']; ?>" 
                                                       class="btn btn-danger" 
                                                       onclick="return confirm('Are you sure you want to cancel this booking? This cannot be undone.')"
                                                       title="Cancel Booking">
                                                        <i class="fas fa-times"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#bookingsTable').DataTable({
        order: [[0, 'desc']]
    });
});
</script>

<?php include 'includes/footer.php'; ?> 