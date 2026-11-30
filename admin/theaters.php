<?php
require '../db.php';
require 'includes/auth.php';

// Handle theater deletion
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $theater_id = $_GET['delete'];
    
    try {
        // Check if theater has any screens
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM screens WHERE theater_id = ?");
        $stmt->execute([$theater_id]);
        $screenCount = $stmt->fetchColumn();
        
        if ($screenCount > 0) {
            $error = "Cannot delete theater with existing screens. Please delete the screens first.";
        } else {
            // Delete theater
            $stmt = $pdo->prepare("DELETE FROM theaters WHERE theater_id = ?");
            $stmt->execute([$theater_id]);
            
            $success = "Theater deleted successfully";
        }
    } catch (PDOException $e) {
        $error = "Error deleting theater: " . $e->getMessage();
    }
}

// Get all theaters with screen count
$stmt = $pdo->query("
    SELECT t.*, COUNT(s.screen_id) as screen_count
    FROM theaters t
    LEFT JOIN screens s ON t.theater_id = s.theater_id
    GROUP BY t.theater_id
    ORDER BY t.name
");
$theaters = $stmt->fetchAll();

// Include header
include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3">Theaters</h1>
        <a href="add_theater.php" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i>Add New Theater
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
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold">All Theaters</h6>
            <span class="badge bg-primary"><?php echo count($theaters); ?> theaters</span>
        </div>
        <div class="card-body">
            <?php if (empty($theaters)): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    No theaters have been added yet.
                    <a href="add_theater.php" class="alert-link">Add your first theater</a>.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered" id="theatersTable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Location</th>
                                <th>Address</th>
                                <th>Screens</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($theaters as $theater): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($theater['name']); ?></td>
                                    <td><?php echo htmlspecialchars($theater['location']); ?></td>
                                    <td><?php echo htmlspecialchars($theater['address']); ?></td>
                                    <td>
                                        <span class="badge bg-info"><?php echo $theater['screen_count']; ?> / <?php echo $theater['total_screens']; ?></span>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="edit_theater.php?id=<?php echo $theater['theater_id']; ?>" class="btn btn-primary" title="Edit Theater">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="showtimes.php?theater_id=<?php echo $theater['theater_id']; ?>" class="btn btn-info" title="View Showtimes">
                                                <i class="fas fa-film"></i>
                                            </a>
                                            <a href="theaters.php?delete=<?php echo $theater['theater_id']; ?>" 
                                               class="btn btn-danger" 
                                               onclick="return confirm('Are you sure you want to delete this theater? This cannot be undone.')"
                                               title="Delete Theater">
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
        </div>
    </div>
    
    <div class="row">
        <div class="col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold">Theater Management Guide</h6>
                </div>
                <div class="card-body">
                    <h5>Managing Theaters</h5>
                    <p>From this page, you can:</p>
                    <ul>
                        <li>View all theaters in your system</li>
                        <li>Add new theaters</li>
                        <li>Edit existing theater details</li>
                        <li>View showtimes for a specific theater</li>
                        <li>Delete theaters (only if they have no screens)</li>
                    </ul>
                    
                    <h5>Theater Workflow</h5>
                    <ol>
                        <li>Add a theater with basic information</li>
                        <li>Add screens to the theater</li>
                        <li>Schedule showtimes for movies on those screens</li>
                    </ol>
                </div>
            </div>
        </div>
        
        <div class="col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold">Recent Showtimes</h6>
                </div>
                <div class="card-body">
                    <?php
                    // Get upcoming showtimes across all theaters
                    $stmt = $pdo->query("
                        SELECT s.start_time, m.title as movie_title, t.name as theater_name, sc.screen_name
                        FROM showtimes s
                        JOIN movies m ON s.movie_id = m.movie_id
                        JOIN screens sc ON s.screen_id = sc.screen_id
                        JOIN theaters t ON sc.theater_id = t.theater_id
                        WHERE s.start_time > NOW()
                        ORDER BY s.start_time ASC
                        LIMIT 5
                    ");
                    $recentShowtimes = $stmt->fetchAll();
                    ?>
                    
                    <?php if (empty($recentShowtimes)): ?>
                        <p class="text-muted">No upcoming showtimes</p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($recentShowtimes as $showtime): ?>
                                <?php
                                $startTime = new DateTime($showtime['start_time']);
                                $formattedDate = $startTime->format('d M Y');
                                $formattedTime = $startTime->format('h:i A');
                                ?>
                                <li class="list-group-item">
                                    <strong><?php echo htmlspecialchars($showtime['movie_title']); ?></strong>
                                    <div class="text-muted">
                                        <?php echo htmlspecialchars($showtime['theater_name']); ?> - 
                                        <?php echo htmlspecialchars($showtime['screen_name']); ?>
                                    </div>
                                    <small><?php echo $formattedDate . ' at ' . $formattedTime; ?></small>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <div class="mt-3">
                            <a href="showtimes.php" class="btn btn-sm btn-outline-secondary w-100">View All Showtimes</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#theatersTable').DataTable({
        order: [[0, 'asc']]
    });
});
</script>

<?php include 'includes/footer.php'; ?> 