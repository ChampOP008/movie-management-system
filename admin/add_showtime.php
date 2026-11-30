<?php
require '../db.php';
require 'includes/auth.php';

$success = $error = '';

// Get all movies
$movies = $pdo->query("SELECT movie_id, title FROM movies WHERE status = 'Now Showing' ORDER BY title")->fetchAll();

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
            // Insert showtime into database
            $stmt = $pdo->prepare("
                INSERT INTO showtimes (movie_id, screen_id, start_time, price)
                VALUES (?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $movie_id, $screen_id, $start_time, $price
            ]);
            
            $success = "Showtime added successfully";
            
            // Clear form data after successful submission
            $movie_id = $screen_id = $start_time = $price = '';
        } catch (PDOException $e) {
            $error = "Error adding showtime: " . $e->getMessage();
        }
    }
}

// Include header
include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3">Add New Showtime</h1>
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
                            <select class="form-select" id="movie_id" name="movie_id" required>
                                <option value="">Select Movie</option>
                                <?php foreach ($movies as $movie): ?>
                                    <option value="<?php echo $movie['movie_id']; ?>" <?php echo (isset($movie_id) && $movie_id == $movie['movie_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($movie['title']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="theater_id" class="form-label">Theater <span class="text-danger">*</span></label>
                            <select class="form-select" id="theater_id" name="theater_id" required>
                                <option value="">Select Theater</option>
                                <?php foreach ($theaters as $theater): ?>
                                    <option value="<?php echo $theater['theater_id']; ?>">
                                        <?php echo htmlspecialchars($theater['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="screen_id" class="form-label">Screen <span class="text-danger">*</span></label>
                            <select class="form-select" id="screen_id" name="screen_id" required disabled>
                                <option value="">Select Theater First</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="start_date" class="form-label">Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="start_date" name="start_date" required min="<?php echo date('Y-m-d'); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label for="start_time" class="form-label">Time <span class="text-danger">*</span></label>
                            <input type="time" class="form-control" id="start_time" name="start_time" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="price" class="form-label">Ticket Price (₹) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="price" name="price" step="0.01" min="0" required>
                        </div>
                    </div>
                </div>
                
                <div class="text-end mt-4">
                    <button type="reset" class="btn btn-secondary me-2">Reset</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Save Showtime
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
});
</script>

<?php include 'includes/footer.php'; ?> 