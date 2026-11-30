<?php
require '../db.php';
require_once 'includes/auth.php';

// Handle movie deletion
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $movie_id = $_GET['delete'];
    
    try {
        // Begin transaction
        $pdo->beginTransaction();
        
        // Delete related showtimes first
        $stmt = $pdo->prepare("DELETE FROM showtimes WHERE movie_id = ?");
        $stmt->execute([$movie_id]);
        
        // Delete the movie
        $stmt = $pdo->prepare("DELETE FROM movies WHERE movie_id = ?");
        $stmt->execute([$movie_id]);
        
        // Commit transaction
        $pdo->commit();
        
        $success = "Movie deleted successfully";
    } catch (PDOException $e) {
        // Rollback transaction on error
        $pdo->rollBack();
        $error = "Error deleting movie: " . $e->getMessage();
    }
}

// Filter by status if provided
$statusFilter = isset($_GET['status']) ? $_GET['status'] : '';
$whereClause = '';
$params = [];

if (!empty($statusFilter)) {
    $whereClause = " WHERE status = ?";
    $params[] = $statusFilter;
}

// Get all movies
$query = "SELECT * FROM movies" . $whereClause . " ORDER BY release_date DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$movies = $stmt->fetchAll();

// Include header
include 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3">Movies Management</h1>
    <a href="add_movie.php" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>Add New Movie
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
        <h6 class="m-0 font-weight-bold">All Movies</h6>
        <div class="btn-group">
            <a href="movies.php" class="btn btn-sm <?php echo empty($statusFilter) ? 'btn-primary' : 'btn-outline-primary'; ?>">All</a>
            <a href="movies.php?status=Now+Showing" class="btn btn-sm <?php echo $statusFilter == 'Now Showing' ? 'btn-primary' : 'btn-outline-primary'; ?>">Now Showing</a>
            <a href="movies.php?status=Coming+Soon" class="btn btn-sm <?php echo $statusFilter == 'Coming Soon' ? 'btn-primary' : 'btn-outline-primary'; ?>">Coming Soon</a>
            <a href="movies.php?status=Archived" class="btn btn-sm <?php echo $statusFilter == 'Archived' ? 'btn-primary' : 'btn-outline-primary'; ?>">Archived</a>
        </div>
    </div>
    <div class="card-body">
        <?php if (empty($movies)): ?>
            <p class="text-center text-muted my-4">No movies found</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered datatable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Poster</th>
                            <th>Title</th>
                            <th>Genre</th>
                            <th>Duration</th>
                            <th>Release Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($movies as $movie): ?>
                            <tr>
                                <td><?php echo $movie['movie_id']; ?></td>
                                <td>
                                    <?php if (!empty($movie['poster_url'])): ?>
                                        <img src="<?php echo htmlspecialchars($movie['poster_url']); ?>" alt="Poster" width="50" height="75" class="img-thumbnail">
                                    <?php else: ?>
                                        <div class="bg-light text-center p-2" style="width: 50px; height: 75px;">
                                            <small>No<br>Image</small>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($movie['title']); ?></td>
                                <td><?php echo htmlspecialchars($movie['genre']); ?></td>
                                <td><?php echo $movie['duration']; ?> mins</td>
                                <td><?php echo date('d M Y', strtotime($movie['release_date'])); ?></td>
                                <td>
                                    <?php if ($movie['status'] == 'Now Showing'): ?>
                                        <span class="badge bg-success">Now Showing</span>
                                    <?php elseif ($movie['status'] == 'Coming Soon'): ?>
                                        <span class="badge bg-warning text-dark">Coming Soon</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Archived</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <a href="../movie_details.php?id=<?php echo $movie['movie_id']; ?>" class="btn btn-sm btn-info" target="_blank" title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="edit_movie.php?id=<?php echo $movie['movie_id']; ?>" class="btn btn-sm btn-primary" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?php echo $movie['movie_id']; ?>" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                    
                                    <!-- Delete Confirmation Modal -->
                                    <div class="modal fade" id="deleteModal<?php echo $movie['movie_id']; ?>" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Confirm Delete</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <p>Are you sure you want to delete the movie <strong><?php echo htmlspecialchars($movie['title']); ?></strong>?</p>
                                                    <p class="text-danger">This will also delete all showtimes associated with this movie.</p>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <a href="movies.php?delete=<?php echo $movie['movie_id']; ?>" class="btn btn-danger">Delete</a>
                                                </div>
                                            </div>
                                        </div>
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

<?php include 'includes/footer.php'; ?> 