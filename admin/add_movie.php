<?php
require '../db.php';
require 'includes/auth.php';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $duration = (int)$_POST['duration'];
    $release_date = $_POST['release_date'];
    $genre = trim($_POST['genre']);
    $language = trim($_POST['language']);
    $director = trim($_POST['director']);
    $cast_members = trim($_POST['cast_members']);
    $trailer_url = trim($_POST['trailer_url']);
    $status = $_POST['status'];
    $featured = isset($_POST['featured']) ? true : false;
    
    // Validate required fields
    $errors = [];
    
    if (empty($title)) {
        $errors[] = "Movie title is required";
    }
    
    if (empty($description)) {
        $errors[] = "Movie description is required";
    }
    
    if ($duration <= 0) {
        $errors[] = "Duration must be a positive number";
    }
    
    if (empty($release_date)) {
        $errors[] = "Release date is required";
    }
    
    if (empty($genre)) {
        $errors[] = "Genre is required";
    }
    
    if (empty($language)) {
        $errors[] = "Language is required";
    }
    
    // If no errors, add the movie
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // Handle poster upload
            $poster_url = 'images/posters/default-poster.jpg'; // Default poster
            
            if (isset($_FILES['poster']) && $_FILES['poster']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = '../uploads/posters/';
                
                // Create directory if it doesn't exist
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                // Generate unique filename
                $file_extension = pathinfo($_FILES['poster']['name'], PATHINFO_EXTENSION);
                $new_filename = uniqid('poster_') . '.' . $file_extension;
                $upload_path = $upload_dir . $new_filename;
                
                // Move uploaded file
                if (move_uploaded_file($_FILES['poster']['tmp_name'], $upload_path)) {
                    $poster_url = 'uploads/posters/' . $new_filename;
                } else {
                    $errors[] = "Failed to upload poster";
                    throw new Exception("Failed to upload poster");
                }
            }
            
            // Insert movie details
            $stmt = $pdo->prepare("
                INSERT INTO movies (
                    title, description, duration, release_date, genre, language,
                    director, cast_members, poster_url, trailer_url, status, featured
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $title, $description, $duration, $release_date, $genre, $language,
                $director, $cast_members, $poster_url, $trailer_url, $status, $featured
            ]);
            
            $movie_id = $pdo->lastInsertId();
            
            $pdo->commit();
            $success = "Movie added successfully";
            
            // Redirect to edit page or clear form
            if (isset($_POST['save_and_add_showtime'])) {
                header("Location: add_showtime.php?movie_id=" . $movie_id);
                exit;
            } elseif (isset($_POST['save_and_edit'])) {
                header("Location: edit_movie.php?id=" . $movie_id);
                exit;
            } else {
                // Clear form data for new entry
                $title = $description = $genre = $language = $director = $cast_members = $trailer_url = '';
                $duration = 0;
                $release_date = '';
                $status = 'Coming Soon';
                $featured = false;
            }
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Error adding movie: " . $e->getMessage();
        }
    }
}

// Include header
include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3">Add New Movie</h1>
        <a href="movies.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Movies
        </a>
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
        <div class="col-md-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold">Movie Information</h6>
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label for="title" class="form-label">Movie Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="title" name="title" value="<?php echo isset($title) ? htmlspecialchars($title) : ''; ?>" required>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label for="duration" class="form-label">Duration (minutes) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="duration" name="duration" value="<?php echo isset($duration) ? $duration : '120'; ?>" min="1" required>
                            </div>
                            <div class="col-md-4">
                                <label for="release_date" class="form-label">Release Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="release_date" name="release_date" value="<?php echo isset($release_date) ? $release_date : date('Y-m-d'); ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label for="language" class="form-label">Language <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="language" name="language" value="<?php echo isset($language) ? htmlspecialchars($language) : 'English'; ?>" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="genre" class="form-label">Genre <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="genre" name="genre" value="<?php echo isset($genre) ? htmlspecialchars($genre) : ''; ?>" required placeholder="Action, Adventure, Comedy, etc.">
                            <small class="form-text text-muted">Separate multiple genres with commas</small>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Description <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="description" name="description" rows="4" required><?php echo isset($description) ? htmlspecialchars($description) : ''; ?></textarea>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="director" class="form-label">Director</label>
                                <input type="text" class="form-control" id="director" name="director" value="<?php echo isset($director) ? htmlspecialchars($director) : ''; ?>">
                            </div>
                            <div class="col-md-6">
                                <label for="cast_members" class="form-label">Cast Members</label>
                                <input type="text" class="form-control" id="cast_members" name="cast_members" value="<?php echo isset($cast_members) ? htmlspecialchars($cast_members) : ''; ?>" placeholder="Separate with commas">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="trailer_url" class="form-label">Trailer URL (YouTube)</label>
                            <input type="url" class="form-control" id="trailer_url" name="trailer_url" value="<?php echo isset($trailer_url) ? htmlspecialchars($trailer_url) : ''; ?>" placeholder="https://www.youtube.com/embed/...">
                            <small class="form-text text-muted">Use the embed URL format (https://www.youtube.com/embed/VIDEO_ID)</small>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="poster" class="form-label">Movie Poster</label>
                                <input type="file" class="form-control" id="poster" name="poster" accept="image/*">
                                <small class="form-text text-muted">Recommended size: 300x450 pixels</small>
                            </div>
                            <div class="col-md-6">
                                <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                                <select class="form-select" id="status" name="status" required>
                                    <option value="Coming Soon" <?php echo (isset($status) && $status === 'Coming Soon') ? 'selected' : ''; ?>>Coming Soon</option>
                                    <option value="Now Showing" <?php echo (isset($status) && $status === 'Now Showing') ? 'selected' : ''; ?>>Now Showing</option>
                                    <option value="Archived" <?php echo (isset($status) && $status === 'Archived') ? 'selected' : ''; ?>>Archived</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="featured" name="featured" <?php echo (isset($featured) && $featured) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="featured">
                                    Featured Movie (show on homepage)
                                </label>
                            </div>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <button type="submit" name="save_and_add_more" class="btn btn-secondary me-md-2">Save & Add Another</button>
                            <button type="submit" name="save_and_edit" class="btn btn-info me-md-2">Save & Continue Editing</button>
                            <button type="submit" name="save_and_add_showtime" class="btn btn-primary">Save & Add Showtimes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold">Tips for Adding Movies</h6>
                </div>
                <div class="card-body">
                    <h5>Movie Poster</h5>
                    <p>Upload a high-quality poster image for the movie. Recommended size is 300x450 pixels.</p>
                    
                    <h5>YouTube Trailer URL</h5>
                    <p>For the trailer URL, use the YouTube embed URL format:</p>
                    <code>https://www.youtube.com/embed/VIDEO_ID</code>
                    <p class="mt-2">To get this URL:</p>
                    <ol>
                        <li>Go to the YouTube video</li>
                        <li>Click "Share" then "Embed"</li>
                        <li>Copy the URL from the iframe src attribute</li>
                    </ol>
                    
                    <h5>Genre Format</h5>
                    <p>Enter genres separated by commas, for example:</p>
                    <code>Action, Adventure, Sci-Fi</code>
                    
                    <h5>After Adding a Movie</h5>
                    <p>After adding a movie, you can:</p>
                    <ul>
                        <li>Add showtimes for the movie</li>
                        <li>Continue editing the movie details</li>
                        <li>Add another movie</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?> 