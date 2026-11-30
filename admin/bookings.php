<?php
require '../db.php';
require 'includes/auth.php';

// Handle booking deletion/cancellation
if (isset($_GET['cancel']) && !empty($_GET['cancel'])) {
    $booking_id = $_GET['cancel'];
    
    try {
        // Update booking status to cancelled
        $stmt = $pdo->prepare("UPDATE bookings SET status = 'Cancelled' WHERE booking_id = ?");
        $stmt->execute([$booking_id]);
        
        $success = "Booking cancelled successfully";
    } catch (PDOException $e) {
        $error = "Error cancelling booking: " . $e->getMessage();
    }
}

// Filter by status if provided
$statusFilter = isset($_GET['status']) ? $_GET['status'] : '';
$whereClause = '';
$params = [];

if (!empty($statusFilter)) {
    $whereClause = " WHERE b.status = ?";
    $params[] = $statusFilter;
}

// Get all bookings
$query = "
    SELECT b.*, u.username, m.title as movie_title, t.name as theater_name, 
           s.start_time, sc.screen_name, s.price
    FROM bookings b
    JOIN users u ON b.user_id = u.user_id
    JOIN showtimes s ON b.showtime_id = s.showtime_id
    JOIN movies m ON s.movie_id = m.movie_id
    JOIN screens sc ON s.screen_id = sc.screen_id
    JOIN theaters t ON sc.theater_id = t.theater_id
    " . $whereClause . "
    ORDER BY b.booking_date DESC
";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

// Include header
include 'includes/header.php';

// Function to get seat IDs for a booking
function getSeatIds($pdo, $bookingId) {
    $stmt = $pdo->prepare("
        SELECT seat_id
        FROM booking_seats
        WHERE booking_id = ?
    ");
    $stmt->execute([$bookingId]);
    $seats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $seatIds = [];
    foreach ($seats as $seat) {
        $seatIds[] = $seat['seat_id'];
    }
    
    return $seatIds;
}
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3">Bookings Management</h1>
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
    
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold">All Bookings</h6>
            <div class="btn-group">
                <a href="bookings.php" class="btn btn-sm <?php echo empty($statusFilter) ? 'btn-primary' : 'btn-outline-primary'; ?>">All</a>
                <a href="bookings.php?status=Confirmed" class="btn btn-sm <?php echo ($statusFilter == 'Confirmed') ? 'btn-success' : 'btn-outline-success'; ?>">Confirmed</a>
                <a href="bookings.php?status=Completed" class="btn btn-sm <?php echo ($statusFilter == 'Completed') ? 'btn-info' : 'btn-outline-info'; ?>">Completed</a>
                <a href="bookings.php?status=Cancelled" class="btn btn-sm <?php echo ($statusFilter == 'Cancelled') ? 'btn-danger' : 'btn-outline-danger'; ?>">Cancelled</a>
            </div>
        </div>
        <div class="card-body">
            <?php if (empty($bookings)): ?>
                <p class="text-center text-muted my-4">No bookings found</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered datatable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>User</th>
                                <th>Movie</th>
                                <th>Theater</th>
                                <th>Show Time</th>
                                <th>Seats</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bookings as $booking): ?>
                                <?php
                                // Format date and time
                                $startDateTime = new DateTime($booking['start_time']);
                                $showDate = $startDateTime->format('d M Y');
                                $showTime = $startDateTime->format('h:i A');
                                
                                // Get seat IDs
                                $seatIds = getSeatIds($pdo, $booking['booking_id']);
                                $seatCount = count($seatIds);
                                
                                // Calculate total price
                                $totalPrice = $booking['total_amount'];
                                ?>
                                <tr>
                                    <td><?php echo $booking['booking_id']; ?></td>
                                    <td><?php echo htmlspecialchars($booking['username']); ?></td>
                                    <td><?php echo htmlspecialchars($booking['movie_title']); ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($booking['theater_name']); ?>
                                        <small class="d-block text-muted">Screen: <?php echo htmlspecialchars($booking['screen_name']); ?></small>
                                    </td>
                                    <td>
                                        <?php echo $showDate; ?><br>
                                        <small><?php echo $showTime; ?></small>
                                    </td>
                                    <td>
                                        <?php echo implode(', ', $seatIds); ?>
                                        <small class="d-block text-muted">(<?php echo $seatCount; ?> seats)</small>
                                    </td>
                                    <td>₹<?php echo number_format($totalPrice, 2); ?></td>
                                    <td>
                                        <?php if ($booking['status'] == 'Confirmed'): ?>
                                            <span class="badge bg-success">Confirmed</span>
                                        <?php elseif ($booking['status'] == 'Completed'): ?>
                                            <span class="badge bg-info">Completed</span>
                                        <?php elseif ($booking['status'] == 'Cancelled'): ?>
                                            <span class="badge bg-danger">Cancelled</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary"><?php echo $booking['status']; ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="booking_details.php?id=<?php echo $booking['booking_id']; ?>" class="btn btn-sm btn-info" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <?php if ($booking['status'] == 'Confirmed'): ?>
                                                <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#cancelModal<?php echo $booking['booking_id']; ?>" title="Cancel Booking">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <!-- Cancel Booking Modal -->
                                        <?php if ($booking['status'] == 'Confirmed'): ?>
                                        <div class="modal fade" id="cancelModal<?php echo $booking['booking_id']; ?>" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Confirm Cancellation</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <p>Are you sure you want to cancel this booking?</p>
                                                        <div class="card mb-3">
                                                            <div class="card-body">
                                                                <p><strong>Movie:</strong> <?php echo htmlspecialchars($booking['movie_title']); ?></p>
                                                                <p><strong>User:</strong> <?php echo htmlspecialchars($booking['username']); ?></p>
                                                                <p><strong>Date & Time:</strong> <?php echo $showDate . ' at ' . $showTime; ?></p>
                                                                <p><strong>Seats:</strong> <?php echo implode(', ', $seatIds); ?></p>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                        <a href="bookings.php?cancel=<?php echo $booking['booking_id']; ?>" class="btn btn-danger">Cancel Booking</a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endif; ?>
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

<?php include 'includes/footer.php'; ?> 