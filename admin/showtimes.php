<?php
require '../db.php';
require 'includes/auth.php';

// Filter parameters
$theater_id = isset($_GET['theater_id']) ? $_GET['theater_id'] : null;
$movie_id = isset($_GET['movie_id']) ? $_GET['movie_id'] : null;
$date_filter = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$show_all = isset($_GET['show_all']) && $_GET['show_all'] == 1;

// Handle showtime deletion
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $showtime_id = $_GET['delete'];
    
    try {
        // Check if showtime has any bookings
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE showtime_id = ?");
        $stmt->execute([$showtime_id]);
        $bookingCount = $stmt->fetchColumn();
        
        if ($bookingCount > 0) {
            $error = "Cannot delete showtime with existing bookings. Please cancel the bookings first.";
        } else {
            // Delete showtime
            $stmt = $pdo->prepare("DELETE FROM showtimes WHERE showtime_id = ?");
            $stmt->execute([$showtime_id]);
            
            $success = "Showtime deleted successfully";
        }
    } catch (PDOException $e) {
        $error = "Error deleting showtime: " . $e->getMessage();
    }
}

// Get theaters for filter dropdown
$stmt = $pdo->query("SELECT theater_id, name FROM theaters ORDER BY name");
$theaters = $stmt->fetchAll();

// Get movies for filter dropdown
$stmt = $pdo->query("SELECT movie_id, title FROM movies ORDER BY title");
$movies = $stmt->fetchAll();

// Build query based on filters
$query = "
    SELECT s.*, 
           m.title as movie_title, 
           m.duration,
           sc.screen_name, 
           t.name as theater_name,
           t.theater_id,
           (SELECT COUNT(*) FROM bookings b WHERE b.showtime_id = s.showtime_id) as booking_count
    FROM showtimes s
    JOIN movies m ON s.movie_id = m.movie_id
    JOIN screens sc ON s.screen_id = sc.screen_id
    JOIN theaters t ON sc.theater_id = t.theater_id
    WHERE 1=1
";

$params = [];

if ($theater_id) {
    $query .= " AND t.theater_id = ?";
    $params[] = $theater_id;
}

if ($movie_id) {
    $query .= " AND m.movie_id = ?";
    $params[] = $movie_id;
}

if (!$show_all) {
    $query .= " AND DATE(s.start_time) = ?";
    $params[] = $date_filter;
}

$query .= " ORDER BY s.start_time ASC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$showtimes = $stmt->fetchAll();

// Include header
include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3">Showtimes</h1>
        <a href="add_showtime.php" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i>Add New Showtime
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
            <h6 class="m-0 font-weight-bold">Filter Showtimes</h6>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label for="theater_id" class="form-label">Theater</label>
                    <select class="form-select" id="theater_id" name="theater_id">
                        <option value="">All Theaters</option>
                        <?php foreach ($theaters as $theater): ?>
                            <option value="<?php echo $theater['theater_id']; ?>" <?php echo $theater_id == $theater['theater_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($theater['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label for="movie_id" class="form-label">Movie</label>
                    <select class="form-select" id="movie_id" name="movie_id">
                        <option value="">All Movies</option>
                        <?php foreach ($movies as $movie): ?>
                            <option value="<?php echo $movie['movie_id']; ?>" <?php echo $movie_id == $movie['movie_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($movie['title']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label for="date" class="form-label">Date</label>
                    <input type="date" class="form-control" id="date" name="date" value="<?php echo $date_filter; ?>">
                </div>
                
                <div class="col-md-3">
                    <label for="show_all" class="form-label">Time Range</label>
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" id="show_all" name="show_all" value="1" <?php echo $show_all ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="show_all">
                            Show all dates
                        </label>
                    </div>
                </div>
                
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">Apply Filters</button>
                    <a href="showtimes.php" class="btn btn-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>
    
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold">
                <?php if ($show_all): ?>
                    All Showtimes
                <?php else: ?>
                    Showtimes for <?php echo date('F j, Y', strtotime($date_filter)); ?>
                <?php endif; ?>
            </h6>
            <span class="badge bg-primary"><?php echo count($showtimes); ?> showtimes</span>
        </div>
        <div class="card-body">
            <?php if (empty($showtimes)): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    No showtimes found for the selected filters.
                    <a href="add_showtime.php" class="alert-link">Add a new showtime</a>.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered" id="showtimesTable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Movie</th>
                                <th>Theater / Screen</th>
                                <th>Date & Time</th>
                                <th>Price</th>
                                <th>Bookings</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($showtimes as $showtime): ?>
                                <?php
                                $startTime = new DateTime($showtime['start_time']);
                                $endTime = clone $startTime;
                                $endTime->add(new DateInterval('PT' . $showtime['duration'] . 'M'));
                                
                                $formattedDate = $startTime->format('M j, Y');
                                $formattedStartTime = $startTime->format('g:i A');
                                $formattedEndTime = $endTime->format('g:i A');
                                
                                $isPast = $startTime < new DateTime();
                                ?>
                                <tr <?php echo $isPast ? 'class="table-secondary"' : ''; ?>>
                                    <td><?php echo htmlspecialchars($showtime['movie_title']); ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($showtime['theater_name']); ?><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($showtime['screen_name']); ?></small>
                                    </td>
                                    <td>
                                        <?php echo $formattedDate; ?><br>
                                        <small><?php echo $formattedStartTime . ' - ' . $formattedEndTime; ?></small>
                                        <?php if ($isPast): ?>
                                            <span class="badge bg-secondary">Past</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>$<?php echo number_format($showtime['price'], 2); ?></td>
                                    <td>
                                        <a href="view_bookings.php?showtime_id=<?php echo $showtime['showtime_id']; ?>" class="text-decoration-none">
                                            <span class="badge bg-info"><?php echo $showtime['booking_count']; ?> bookings</span>
                                        </a>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="edit_showtime.php?id=<?php echo $showtime['showtime_id']; ?>" class="btn btn-primary" title="Edit Showtime">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="view_bookings.php?showtime_id=<?php echo $showtime['showtime_id']; ?>" class="btn btn-info" title="View Bookings">
                                                <i class="fas fa-ticket-alt"></i>
                                            </a>
                                            <?php if ($showtime['booking_count'] == 0): ?>
                                                <a href="showtimes.php?delete=<?php echo $showtime['showtime_id']; ?><?php echo $theater_id ? '&theater_id=' . $theater_id : ''; ?><?php echo $movie_id ? '&movie_id=' . $movie_id : ''; ?><?php echo $date_filter ? '&date=' . $date_filter : ''; ?><?php echo $show_all ? '&show_all=1' : ''; ?>" 
                                                   class="btn btn-danger" 
                                                   onclick="return confirm('Are you sure you want to delete this showtime? This cannot be undone.')"
                                                   title="Delete Showtime">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php else: ?>
                                                <button class="btn btn-secondary" disabled title="Cannot delete showtime with bookings">
                                                    <i class="fas fa-trash"></i>
                                                </button>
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

<script>
$(document).ready(function() {
    $('#showtimesTable').DataTable({
        order: [[2, 'asc']]
    });
});
</script>

<?php include 'includes/footer.php'; ?> 