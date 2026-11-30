<?php
require '../db.php';
require 'includes/auth.php';

// Check if user ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: users.php');
    exit;
}

$user_id = $_GET['id'];

// Verify user exists
$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    $_SESSION['error'] = "User not found";
    header('Location: users.php');
    exit;
}

// Handle booking cancellation
if (isset($_GET['cancel']) && !empty($_GET['cancel'])) {
    $booking_id = $_GET['cancel'];
    
    try {
        // Update booking status to cancelled
        $stmt = $pdo->prepare("UPDATE bookings SET status = 'Cancelled' WHERE booking_id = ? AND user_id = ?");
        $stmt->execute([$booking_id, $user_id]);
        
        $success = "Booking cancelled successfully";
    } catch (PDOException $e) {
        $error = "Error cancelling booking: " . $e->getMessage();
    }
}

// Get all bookings for this user
$stmt = $pdo->prepare("
    SELECT b.*, m.title as movie_title, t.name as theater_name, 
           s.start_time, sc.screen_name, s.price
    FROM bookings b
    JOIN showtimes s ON b.showtime_id = s.showtime_id
    JOIN movies m ON s.movie_id = m.movie_id
    JOIN screens sc ON s.screen_id = sc.screen_id
    JOIN theaters t ON sc.theater_id = t.theater_id
    WHERE b.user_id = ?
    ORDER BY b.booking_date DESC
");
$stmt->execute([$user_id]);
$bookings = $stmt->fetchAll();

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

// Include header
include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3">Bookings for <?php echo htmlspecialchars($user['username']); ?></h1>
        <a href="users.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Users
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
    
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold">User Information</h6>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <p><strong>Username:</strong> <?php echo htmlspecialchars($user['username']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                    <p><strong>Name:</strong> <?php echo htmlspecialchars(trim($user['first_name'] . ' ' . $user['last_name'])); ?></p>
                </div>
                <div class="col-md-6">
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></p>
                    <p><strong>Registered:</strong> <?php echo (new DateTime($user['created_at']))->format('d M Y'); ?></p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold">Booking History</h6>
        </div>
        <div class="card-body">
            <?php if (empty($bookings)): ?>
                <p class="text-center text-muted my-4">No bookings found for this user</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered datatable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Movie</th>
                                <th>Theater</th>
                                <th>Show Time</th>
                                <th>Seats</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Booking Date</th>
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
                                $bookingDateTime = new DateTime($booking['booking_date']);
                                $bookingDate = $bookingDateTime->format('d M Y h:i A');
                                
                                // Get seat IDs
                                $seatIds = getSeatIds($pdo, $booking['booking_id']);
                                $seatCount = count($seatIds);
                                
                                // Calculate total price
                                $totalPrice = $booking['total_amount'];
                                ?>
                                <tr>
                                    <td><?php echo $booking['booking_id']; ?></td>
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
                                    <td><?php echo $bookingDate; ?></td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="booking_details.php?id=<?php echo $booking['booking_id']; ?>" class="btn btn-sm btn-info" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <?php if ($booking['status'] == 'Confirmed'): ?>
                                                <a href="user_bookings.php?id=<?php echo $user_id; ?>&cancel=<?php echo $booking['booking_id']; ?>" class="btn btn-sm btn-danger" title="Cancel Booking" onclick="return confirm('Are you sure you want to cancel this booking?')">
                                                    <i class="fas fa-times"></i>
                                                </a>
                                            <?php endif; ?>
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

<?php include 'includes/footer.php'; ?> 