<?php
require '../db.php';
require 'includes/auth.php';

// Check if movie ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: movies.php');
    exit;
}

$movie_id = $_GET['id'];
$success = $error = '';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $duration = $_POST['duration'] ?? '';
    $release_date = $_POST['release_date'] ?? '';
    $status = $_POST['status'] ?? '';
    $genre = $_POST['genre'] ?? '';
    $language = $_POST['language'] ?? '';
    $director = $_POST['director'] ?? '';
    $cast_members = $_POST['cast_members'] ?? '';
    $trailer_url = $_POST['trailer_url'] ?? '';

    // Validate required fields
    if (empty($title) || empty($duration) || empty($release_date) || empty($status)) {
        $error = "Please fill in all required fields";
    } else {
        try {
            // Handle poster upload if new file is selected
            $poster_url = $_POST['existing_poster'] ?? ''; // Keep existing poster by default
            if (isset($_FILES['poster']) && $_FILES['poster']['error'] === UPLOAD_ERR_OK) {
                $poster_url = handle_poster_upload($_FILES['poster']);
            }

            // Update movie in database
            $stmt = $pdo->prepare("
                UPDATE movies 
                SET title = ?, description = ?, duration = ?, release_date = ?, 
                    status = ?, genre = ?, language = ?, director = ?, 
                    cast_members = ?, poster_url = ?, trailer_url = ?
                WHERE movie_id = ?
            ");
            
            $stmt->execute([
                $title, 
                $description, 
                $duration, 
                $release_date, 
                $status, 
                $genre, 
                $language, 
                $director, 
                $cast_members,
                $poster_url,
                $trailer_url,
                $movie_id
            ]);
            
            $success = "Movie updated successfully";
        } catch (PDOException $e) {
            $error = "Error updating movie: " . $e->getMessage();
        }
    }
}

// Get movie details
try {
    $stmt = $pdo->prepare("SELECT * FROM movies WHERE movie_id = ?");
    $stmt->execute([$movie_id]);
    $movie = $stmt->fetch();
    
    if (!$movie) {
        header('Location: movies.php');
        exit;
    }
} catch (PDOException $e) {
    $error = "Error fetching movie details: " . $e->getMessage();
}

// Include header
include 'includes/header.php';
?>

<div class="container mt-4">
    <h2>Edit Movie</h2>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <div class="mb-3">
            <label for="title" class="form-label">Title</label>
            <input type="text" class="form-control" id="title" name="title" 
                   value="<?php echo htmlspecialchars($movie['title'] ?? ''); ?>" required>
        </div>

        <div class="mb-3">
            <label for="description" class="form-label">Description</label>
            <textarea class="form-control" id="description" name="description" rows="3"
                      ><?php echo htmlspecialchars($movie['description'] ?? ''); ?></textarea>
        </div>

        <div class="mb-3">
            <label for="duration" class="form-label">Duration (minutes)</label>
            <input type="number" class="form-control" id="duration" name="duration" 
                   value="<?php echo htmlspecialchars($movie['duration'] ?? ''); ?>" required>
        </div>

        <div class="mb-3">
            <label for="release_date" class="form-label">Release Date</label>
            <input type="date" class="form-control" id="release_date" name="release_date" 
                   value="<?php echo htmlspecialchars($movie['release_date'] ?? ''); ?>" required>
        </div>

        <div class="mb-3">
            <label for="status" class="form-label">Status</label>
            <select class="form-control" id="status" name="status" required>
                <option value="Now Showing" <?php echo ($movie['status'] ?? '') == 'Now Showing' ? 'selected' : ''; ?>>Now Showing</option>
                <option value="Coming Soon" <?php echo ($movie['status'] ?? '') == 'Coming Soon' ? 'selected' : ''; ?>>Coming Soon</option>
                <option value="Ended" <?php echo ($movie['status'] ?? '') == 'Ended' ? 'selected' : ''; ?>>Ended</option>
            </select>
        </div>

        <div class="mb-3">
            <label for="genre" class="form-label">Genre</label>
            <input type="text" class="form-control" id="genre" name="genre" 
                   value="<?php echo htmlspecialchars($movie['genre'] ?? ''); ?>">
        </div>

        <div class="mb-3">
            <label for="language" class="form-label">Language</label>
            <input type="text" class="form-control" id="language" name="language" 
                   value="<?php echo htmlspecialchars($movie['language'] ?? ''); ?>">
        </div>

        <div class="mb-3">
            <label for="director" class="form-label">Director</label>
            <input type="text" class="form-control" id="director" name="director" 
                   value="<?php echo htmlspecialchars($movie['director'] ?? ''); ?>">
        </div>

        <div class="mb-3">
            <label for="cast_members" class="form-label">Cast</label>
            <input type="text" class="form-control" id="cast_members" name="cast_members" 
                   value="<?php echo htmlspecialchars($movie['cast_members'] ?? ''); ?>">
        </div>

        <div class="mb-3">
            <label for="trailer_url" class="form-label">Trailer URL (YouTube)</label>
            <input type="url" class="form-control" id="trailer_url" name="trailer_url" 
                   value="<?php echo htmlspecialchars($movie['trailer_url'] ?? ''); ?>" 
                   placeholder="https://www.youtube.com/embed/...">
            <small class="form-text text-muted">Enter the YouTube embed URL (e.g., https://www.youtube.com/embed/TcMBFSGVi1c)</small>
        </div>

        <div class="mb-3">
            <label for="poster" class="form-label">Movie Poster</label>
            <?php if (!empty($movie['poster_url'])): ?>
                <div class="mb-2">
                    <img src="<?php echo htmlspecialchars($movie['poster_url']); ?>" alt="Current poster" style="max-width: 200px;">
                </div>
            <?php endif; ?>
            <input type="file" class="form-control" id="poster" name="poster" accept="image/*">
            <input type="hidden" name="existing_poster" value="<?php echo htmlspecialchars($movie['poster_url'] ?? ''); ?>">
        </div>

        <button type="submit" class="btn btn-primary">Update Movie</button>
        <a href="movies.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>

<?php include 'includes/footer.php'; ?> 