<?php
require '../db.php';
require 'includes/auth.php';

// Check if theater ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: theaters.php');
    exit;
}

$theater_id = $_GET['id'];

// Get theater details
$stmt = $pdo->prepare("SELECT * FROM theaters WHERE theater_id = ?");
$stmt->execute([$theater_id]);
$theater = $stmt->fetch();

if (!$theater) {
    header('Location: theaters.php');
    exit;
}

// Handle theater update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_theater'])) {
    $name = trim($_POST['name']);
    $location = trim($_POST['location']);
    $address = trim($_POST['address']);
    $total_screens = isset($_POST['total_screens']) ? (int)$_POST['total_screens'] : $theater['total_screens'];
    
    // Validate required fields
    $errors = [];
    
    if (empty($name)) {
        $errors[] = "Theater name is required";
    }
    
    if (empty($location)) {
        $errors[] = "Location is required";
    }
    
    if (empty($address)) {
        $errors[] = "Address is required";
    }
    
    if ($total_screens <= 0) {
        $errors[] = "Total screens must be a positive number";
    }
    
    // If no errors, update the theater
    if (empty($errors)) {
        try {
            $sql = "UPDATE theaters SET name = ?, location = ?, address = ?, total_screens = ? WHERE theater_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$name, $location, $address, $total_screens, $theater_id]);
            
            $success = "Theater updated successfully";
            
            // Refresh theater data
            $stmt = $pdo->prepare("SELECT * FROM theaters WHERE theater_id = ?");
            $stmt->execute([$theater_id]);
            $theater = $stmt->fetch();
            
        } catch (PDOException $e) {
            $errors[] = "Error updating theater: " . $e->getMessage();
        }
    }
}

// Handle screen deletion
if (isset($_GET['delete_screen']) && !empty($_GET['delete_screen'])) {
    $screen_id = $_GET['delete_screen'];
    
    try {
        // Check if screen belongs to this theater
        $stmt = $pdo->prepare("SELECT * FROM screens WHERE screen_id = ? AND theater_id = ?");
        $stmt->execute([$screen_id, $theater_id]);
        $screen = $stmt->fetch();
        
        if ($screen) {
            // Check if screen has any showtimes
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM showtimes WHERE screen_id = ?");
            $stmt->execute([$screen_id]);
            $showtimeCount = $stmt->fetchColumn();
            
            if ($showtimeCount > 0) {
                $errors[] = "Cannot delete screen with existing showtimes. Please delete the showtimes first.";
            } else {
                // Delete screen
                $stmt = $pdo->prepare("DELETE FROM screens WHERE screen_id = ?");
                $stmt->execute([$screen_id]);
                
                $success = "Screen deleted successfully";
            }
        } else {
            $errors[] = "Screen not found or does not belong to this theater";
        }
    } catch (PDOException $e) {
        $errors[] = "Error deleting screen: " . $e->getMessage();
    }
}

// Get all screens for this theater
$stmt = $pdo->prepare("SELECT * FROM screens WHERE theater_id = ? ORDER BY screen_name");
$stmt->execute([$theater_id]);
$screens = $stmt->fetchAll();

// Include header
include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3">Edit Theater</h1>
        <div>
            <a href="add_screen.php?theater_id=<?php echo $theater_id; ?>" class="btn btn-success me-2">
                <i class="fas fa-plus me-2"></i>Add Screen
            </a>
            <a href="theaters.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back to Theaters
            </a>
        </div>
    </div>
    
    <?php if (isset($success)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo $success; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?php echo $error; ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <div class="row">
        <div class="col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold">Theater Information</h6>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label for="name" class="form-label">Theater Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($theater['name']); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="location" class="form-label">Location <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="location" name="location" value="<?php echo htmlspecialchars($theater['location']); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="address" class="form-label">Full Address <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="address" name="address" rows="2" required><?php echo htmlspecialchars($theater['address']); ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="total_screens" class="form-label">Total Screens <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="total_screens" name="total_screens" value="<?php echo $theater['total_screens']; ?>" min="1" required>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <button type="submit" name="update_theater" class="btn btn-primary">Update Theater</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold">Screens</h6>
                    <span class="badge bg-primary"><?php echo count($screens); ?> of <?php echo $theater['total_screens']; ?> screens added</span>
                </div>
                <div class="card-body">
                    <?php if (empty($screens)): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            No screens have been added to this theater yet.
                            <a href="add_screen.php?theater_id=<?php echo $theater_id; ?>" class="alert-link">Add your first screen</a>.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Screen Name</th>
                                        <th>Seating Capacity</th>
                                        <th>Screen Type</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($screens as $screen): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($screen['screen_name']); ?></td>
                                            <td><?php echo $screen['seating_capacity']; ?> seats</td>
                                            <td><?php echo htmlspecialchars($screen['screen_type'] ?? 'Standard'); ?></td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="edit_screen.php?id=<?php echo $screen['screen_id']; ?>" class="btn btn-primary">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="edit_theater.php?id=<?php echo $theater_id; ?>&delete_screen=<?php echo $screen['screen_id']; ?>" 
                                                       class="btn btn-danger" 
                                                       onclick="return confirm('Are you sure you want to delete this screen? This cannot be undone.')">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                    
                    <div class="mt-3">
                        <a href="add_screen.php?theater_id=<?php echo $theater_id; ?>" class="btn btn-success w-100">
                            <i class="fas fa-plus me-2"></i>Add New Screen
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold">Upcoming Showtimes</h6>
                </div>
                <div class="card-body">
                    <?php
                    // Get upcoming showtimes for this theater
                    $stmt = $pdo->prepare("
                        SELECT s.*, m.title as movie_title, sc.screen_name
                        FROM showtimes s
                        JOIN movies m ON s.movie_id = m.movie_id
                        JOIN screens sc ON s.screen_id = sc.screen_id
                        WHERE sc.theater_id = ? AND s.start_time > NOW()
                        ORDER BY s.start_time ASC
                        LIMIT 5
                    ");
                    $stmt->execute([$theater_id]);
                    $showtimes = $stmt->fetchAll();
                    ?>
                    
                    <?php if (empty($showtimes)): ?>
                        <p class="text-muted">No upcoming showtimes for this theater</p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($showtimes as $showtime): ?>
                                <?php
                                $startTime = new DateTime($showtime['start_time']);
                                $formattedDate = $startTime->format('d M Y');
                                $formattedTime = $startTime->format('h:i A');
                                ?>
                                <li class="list-group-item">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <strong><?php echo htmlspecialchars($showtime['movie_title']); ?></strong>
                                            <small class="d-block text-muted">Screen: <?php echo htmlspecialchars($showtime['screen_name']); ?></small>
                                            <small class="d-block"><?php echo $formattedDate . ' at ' . $formattedTime; ?></small>
                                        </div>
                                        <a href="edit_showtime.php?id=<?php echo $showtime['showtime_id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <div class="mt-3">
                            <a href="showtimes.php?theater_id=<?php echo $theater_id; ?>" class="btn btn-sm btn-outline-secondary w-100">View All Showtimes</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?> 