<?php
require_once 'config.php';
require 'db.php';

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Set page title for header
$pageTitle = 'Select Seats';

// Check if required parameters are present
if (!isset($_GET['movie_id']) || !isset($_GET['theater_id']) || !isset($_GET['showtime_id'])) {
    header('Location: movies.php');
    exit;
}

$movie_id = $_GET['movie_id'];
$theater_id = $_GET['theater_id'];
$showtime_id = $_GET['showtime_id'];

// Debug information
error_log("Starting booking.php with parameters: movie_id=$movie_id, theater_id=$theater_id, showtime_id=$showtime_id");

// Get screen information first
try {
    $stmt = db_query("
        SELECT sc.*, t.name as theater_name, st.screen_id
        FROM showtimes st
        JOIN screens sc ON st.screen_id = sc.screen_id
        JOIN theaters t ON sc.theater_id = t.theater_id
        WHERE st.showtime_id = ?
    ", [$showtime_id]);
    
    $screen = $stmt->fetch();
    
    if (!$screen) {
        throw new Exception('Screen not found');
    }

    // Get movie details
    $stmt = db_query("
        SELECT m.title, st.price, st.start_time
        FROM showtimes st
        JOIN movies m ON st.movie_id = m.movie_id
        WHERE st.showtime_id = ?
    ", [$showtime_id]);
    
    $showtime = $stmt->fetch();
} catch (Exception $e) {
    error_log("Error fetching screen: " . $e->getMessage());
    $_SESSION['error'] = "Error loading screen information";
    header('Location: movies.php');
    exit;
}

// Debug: Check if we're getting the screen_id
error_log("Screen ID: " . $screen['screen_id']);

// Get seats for this screen
try {
    $stmt = db_query("
        SELECT COUNT(*) as seat_count 
        FROM seats 
        WHERE screen_id = ?
    ", [$screen['screen_id']]);
    
    $seat_count = $stmt->fetch()['seat_count'];
    error_log("Total seats found: " . $seat_count);

    // If no seats exist, create them
    if ($seat_count == 0) {
        error_log("No seats found, creating seats for screen " . $screen['screen_id']);
        
        // Create 100 seats (10 rows x 10 seats)
        $rows = 10;
        $seats_per_row = 10;
        
        for ($row = 1; $row <= $rows; $row++) {
            for ($seat = 1; $seat <= $seats_per_row; $seat++) {
                $seat_number = (($row - 1) * $seats_per_row) + $seat;
                db_query("
                    INSERT INTO seats (screen_id, seat_number, row_number, seat_type)
                    VALUES (?, ?, ?, 'standard')
                ", [$screen['screen_id'], $seat_number, $row]);
            }
        }
        error_log("Created seats for screen " . $screen['screen_id']);
    }

    // Now get all seats
    $stmt = db_query("
        SELECT s.seat_id, s.seat_number, s.row_number,
            CASE WHEN EXISTS (
                SELECT 1 FROM booking_seats bs 
                JOIN bookings b ON bs.booking_id = b.booking_id 
                WHERE bs.seat_id = s.seat_id 
                AND b.showtime_id = ? 
                AND b.status != 'cancelled'
            ) THEN true ELSE false END as is_booked
        FROM seats s
        WHERE s.screen_id = ?
        ORDER BY s.row_number, s.seat_number
    ", [$showtime_id, $screen['screen_id']]);
    
    $seats = $stmt->fetchAll();
    error_log("Retrieved " . count($seats) . " seats");
    
    // Group seats by row
    $rows = [];
    foreach ($seats as $seat) {
        $rows[$seat['row_number']][] = $seat;
    }
    
} catch (Exception $e) {
    error_log("Error managing seats: " . $e->getMessage());
    $_SESSION['error'] = "Error loading seats";
    header('Location: movies.php');
    exit;
}

// Include header (which will check authentication) 
include 'header.php';

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['seats']) || empty($_POST['seats'])) {
        $error = "Please select at least one seat.";
    } else {
        // Create the form and submit it
        ?>
        <form id="process-form" action="process_booking.php" method="POST">
            <input type="hidden" name="movie_id" value="<?php echo htmlspecialchars($movie_id); ?>">
            <input type="hidden" name="theater_id" value="<?php echo htmlspecialchars($theater_id); ?>">
            <input type="hidden" name="showtime_id" value="<?php echo htmlspecialchars($showtime_id); ?>">
            <input type="hidden" name="selected_seats" value="<?php echo htmlspecialchars(implode(',', $_POST['seats'])); ?>">
        </form>
        <script>
            document.getElementById('process-form').submit();
        </script>
        <?php
        exit;
    }
}
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-12">
            <h3 class="mb-4">Select Seats</h3>
            
            <!-- Movie and Show Info -->
            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="card-title"><?php echo htmlspecialchars($showtime['title']); ?></h5>
                    <p class="card-text">
                        <strong>Theater:</strong> <?php echo htmlspecialchars($screen['theater_name']); ?><br>
                        <strong>Screen:</strong> <?php echo htmlspecialchars($screen['screen_name']); ?><br>
                        <strong>Time:</strong> <?php echo date('h:i A', strtotime($showtime['start_time'])); ?><br>
                        <strong>Price:</strong> ₹<?php echo number_format($showtime['price'], 2); ?> per seat
                    </p>
                </div>
            </div>

            <!-- Screen Indicator -->
            <div class="text-center mb-5">
                <div class="screen-indicator">
                    <div class="screen">SCREEN</div>
                </div>
            </div>

            <form action="process_booking.php" method="POST">
                <input type="hidden" name="movie_id" value="<?php echo htmlspecialchars($movie_id); ?>">
                <input type="hidden" name="theater_id" value="<?php echo htmlspecialchars($theater_id); ?>">
                <input type="hidden" name="showtime_id" value="<?php echo htmlspecialchars($showtime_id); ?>">
                
                <!-- Seat Map -->
                <div class="seat-map mb-4">
                    <?php
                    if (empty($rows)) {
                        echo '<div class="alert alert-warning">No seats available for this screen.</div>';
                    } else {
                        foreach ($rows as $row_number => $row_seats) {
                            ?>
                            <div class="row mb-2">
                                <div class="col-12 text-center">
                                    <div class="d-inline-block me-3" style="width: 50px;">
                                        Row <?php echo $row_number; ?>
                                    </div>
                                    <?php
                                    foreach ($row_seats as $seat) {
                                        ?>
                                        <div class="seat-wrapper d-inline-block">
                                            <input type="checkbox" 
                                                   name="selected_seats[]" 
                                                   value="<?php echo htmlspecialchars($seat['seat_id']); ?>" 
                                                   <?php echo $seat['is_booked'] ? 'disabled' : ''; ?> 
                                                   class="seat-checkbox" 
                                                   id="seat-<?php echo $seat['seat_id']; ?>">
                                            <label for="seat-<?php echo $seat['seat_id']; ?>" 
                                                   class="seat-label <?php echo $seat['is_booked'] ? 'booked' : ''; ?>">
                                                <?php echo $seat['seat_number']; ?>
                                            </label>
                                        </div>
                                        <?php
                                    }
                                    ?>
                                </div>
                            </div>
                            <?php
                        }
                    }
                    ?>
                </div>

                <!-- Seat Legend -->
                <div class="text-center mb-4">
                    <div class="d-inline-block mx-3">
                        <span class="seat-label"></span> Available
                    </div>
                    <div class="d-inline-block mx-3">
                        <span class="seat-label booked"></span> Booked
                    </div>
                    <div class="d-inline-block mx-3">
                        <span class="seat-label selected"></span> Selected
                    </div>
                </div>

                <div class="text-center">
                    <button type="submit" class="btn btn-danger">Book Selected Seats</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.screen-indicator {
    background: #e9ecef;
    padding: 20px;
    margin: 0 auto;
    max-width: 600px;
    border-radius: 5px;
}

.screen {
    background: #dee2e6;
    padding: 5px;
    text-align: center;
    border-radius: 3px;
    color: #6c757d;
    font-size: 0.8rem;
}

.seat-wrapper {
    margin: 3px;
}

.seat-checkbox {
    display: none;
}

.seat-label {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 35px;
    height: 35px;
    background-color: #fff;
    border: 2px solid #ddd;
    border-radius: 5px;
    cursor: pointer;
    transition: all 0.2s ease;
    font-size: 0.8rem;
}

.seat-checkbox:checked + .seat-label {
    background-color: #007bff;
    border-color: #0056b3;
    color: white;
}

.seat-label.booked {
    background-color: #f5f5f5;
    border-color: #ddd;
    cursor: not-allowed;
    color: #999;
}

.seat-checkbox:disabled + .seat-label {
    background-color: #f5f5f5;
    border-color: #ddd;
    cursor: not-allowed;
    color: #999;
}
</style>

<?php include 'footer.php'; ?> 