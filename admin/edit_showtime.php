<?php
require '../db.php';
require 'includes/auth.php';

$success = $error = '';

// Check if showtime ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: showtimes.php');
    exit;
}

$showtime_id = $_GET['id'];

// Get all movies
$movies = $pdo->query("SELECT movie_id, title FROM movies ORDER BY title")->fetchAll();

// Get all theaters
$theaters = $pdo->query("SELECT theater_id, name FROM theaters ORDER BY name")->fetchAll();

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $movie_id = $_POST['movie_id'] ?? '';
    $screen_id = $_POST['screen_id'] ?? '';
    $start_time = $_POST['start_date'] . ' ' . $_POST['start_time'] ?? '';
    $price = $_POST['price'] ?? '';
    
    // Validate required fields
    if (empty($movie_id) || empty($screen_id) || empty($start_time) || empty($price)) {
        $error = "Please fill in all required fields";
    } else {
        try {
            // Check if there are any bookings for this showtime
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE showtime_id = ?");
            $stmt->execute([$showtime_id]);
            $bookingCount = $stmt->fetchColumn();
            
            if ($bookingCount > 0) {
                // If there are bookings, only update the price
                $stmt = $pdo->prepare("UPDATE showtimes SET price = ? WHERE showtime_id = ?");
                $stmt->execute([$price, $showtime_id]);
                
                $success = "Showtime price updated successfully. Other details cannot be changed because there are existing bookings.";
            } else {
                // If no bookings, update all details
                $stmt = $pdo->prepare("
                    UPDATE showtimes 
                    SET movie_id = ?, screen_id = ?, start_time = ?, price = ?
                    WHERE showtime_id = ?
                ");
                
                $stmt->execute([
                    $movie_id, $screen_id, $start_time, $price, $showtime_id
                ]);
                
                $success = "Showtime updated successfully";
            }
        } catch (PDOException $e) {
            $error = "Error updating showtime: " . $e->getMessage();
        }
    }
}

// Fetch showtime details
$stmt = $pdo->prepare("
    SELECT s.*, m.title as movie_title, sc.screen_name, sc.theater_id, t.name as theater_name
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

// Get screens for the theater
$stmt = $pdo->prepare("SELECT screen_id, screen_name FROM screens WHERE theater_id = ? ORDER BY screen_name");
$stmt->execute([$showtime['theater_id']]);
$screens = $stmt->fetchAll();

// Check if there are any bookings for this showtime
$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE showtime_id = ?");
$stmt->execute([$showtime_id]);
$hasBookings = $stmt->fetchColumn() > 0;

// Format date and time
$startDateTime = new DateTime($showtime['start_time']);
$showDate = $startDateTime->format('Y-m-d');
$showTime = $startDateTime->format('H:i');

// Include header
include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3">Edit Showtime</h1>
        <a href="showtimes.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Showtimes
        </a>
    </div>
    
    <?php if (!empty($success)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo $success; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <?php if ($hasBookings): ?>
        <div class="alert alert-warning" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>
            This showtime has existing bookings. You can only update the ticket price.
        </div>
    <?php endif; ?>
    
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold">Showtime Information</h6>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="movie_id" class="form-label">Movie <span class="text-danger">*</span></label>
                            <select class="form-select" id="movie_id" name="movie_id" required <?php echo $hasBookings ? 'disabled' : ''; ?>>
                                <option value="">Select Movie</option>
                                <?php foreach ($movies as $movie): ?>
                                    <option value="<?php echo $movie['movie_id']; ?>" <?php echo ($showtime['movie_id'] == $movie['movie_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($movie['title']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ($hasBookings): ?>
                                <input type="hidden" name="movie_id" value="<?php echo $showtime['movie_id']; ?>">
                            <?php endif; ?>
                        </div>
                        
                        <div class="mb-3">
                            <label for="theater_id" class="form-label">Theater <span class="text-danger">*</span></label>
                            <select class="form-select" id="theater_id" name="theater_id" required <?php echo $hasBookings ? 'disabled' : ''; ?>>
                                <option value="">Select Theater</option>
                                <?php foreach ($theaters as $theater): ?>
                                    <option value="<?php echo $theater['theater_id']; ?>" <?php echo ($showtime['theater_id'] == $theater['theater_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($theater['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="screen_id" class="form-label">Screen <span class="text-danger">*</span></label>
                            <select class="form-select" id="screen_id" name="screen_id" required <?php echo $hasBookings ? 'disabled' : ''; ?>>
                                <?php foreach ($screens as $screen): ?>
                                    <option value="<?php echo $screen['screen_id']; ?>" <?php echo ($showtime['screen_id'] == $screen['screen_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($screen['screen_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ($hasBookings): ?>
                                <input type="hidden" name="screen_id" value="<?php echo $showtime['screen_id']; ?>">
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="start_date" class="form-label">Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo $showDate; ?>" required <?php echo $hasBookings ? 'disabled' : ''; ?>>
                            <?php if ($hasBookings): ?>
                                <input type="hidden" name="start_date" value="<?php echo $showDate; ?>">
                            <?php endif; ?>
                        </div>
                        
                        <div class="mb-3">
                            <label for="start_time" class="form-label">Time <span class="text-danger">*</span></label>
                            <input type="time" class="form-control" id="start_time" name="start_time" value="<?php echo $showTime; ?>" required <?php echo $hasBookings ? 'disabled' : ''; ?>>
                            <?php if ($hasBookings): ?>
                                <input type="hidden" name="start_time" value="<?php echo $showTime; ?>">
                            <?php endif; ?>
                        </div>
                        
                        <div class="mb-3">
                            <label for="price" class="form-label">Ticket Price (₹) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="price" name="price" step="0.01" min="0" value="<?php echo $showtime['price']; ?>" required>
                        </div>
                    </div>
                </div>
                
                <div class="text-end mt-4">
                    <a href="showtimes.php" class="btn btn-secondary me-2">Cancel</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Update Showtime
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- JavaScript for dynamic screen selection -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const theaterSelect = document.getElementById('theater_id');
    const screenSelect = document.getElementById('screen_id');
    
    <?php if (!$hasBookings): ?>
    theaterSelect.addEventListener('change', function() {
        const theaterId = this.value;
        
        // Reset screen select
        screenSelect.innerHTML = '<option value="">Select Screen</option>';
        screenSelect.disabled = true;
        
        if (theaterId) {
            // Fetch screens for selected theater
            fetch(`get_screens.php?theater_id=${theaterId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.length > 0) {
                        data.forEach(screen => {
                            const option = document.createElement('option');
                            option.value = screen.screen_id;
                            option.textContent = screen.screen_name;
                            screenSelect.appendChild(option);
                        });
                        screenSelect.disabled = false;
                    } else {
                        screenSelect.innerHTML = '<option value="">No screens available</option>';
                    }
                })
                .catch(error => {
                    console.error('Error fetching screens:', error);
                });
        }
    });
    <?php endif; ?>
});
</script>

<?php include 'includes/footer.php'; ?> 