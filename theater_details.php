<?php
require_once 'config.php';

session_start();
require 'db.php';

// Check if theater ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: theaters.php');
    exit;
}

$theater_id = $_GET['id'];

// Fetch theater details
$stmt = $pdo->prepare("SELECT * FROM theaters WHERE theater_id = ?");
$stmt->execute([$theater_id]);
$theater = $stmt->fetch();

if (!$theater) {
    header('Location: theaters.php');
    exit;
}

// Set page title for header
$pageTitle = $theater['name'] . ' - Theater Details';

// Include header
include 'header.php';

// Fetch screens for this theater
$stmt = $pdo->prepare("SELECT * FROM screens WHERE theater_id = ? ORDER BY screen_id");
$stmt->execute([$theater_id]);
$screens = $stmt->fetchAll();

// Fetch movies showing at this theater
$stmt = $pdo->prepare("
    SELECT DISTINCT m.*, COUNT(DISTINCT s.showtime_id) as showtime_count 
    FROM movies m
    JOIN showtimes s ON m.movie_id = s.movie_id
    JOIN screens sc ON s.screen_id = sc.screen_id
    WHERE sc.theater_id = ? AND m.status = 'Now Showing'
    GROUP BY m.movie_id
    ORDER BY m.release_date DESC
");
$stmt->execute([$theater_id]);
$movies = $stmt->fetchAll();
?>

<main>
    <div class="container py-5">
        <div class="mb-4">
            <a href="theaters.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back to Theaters
            </a>
        </div>
        
        <div class="card shadow-sm mb-5">
            <div class="card-body">
                <h1 class="card-title"><?php echo htmlspecialchars($theater['name']); ?></h1>
                <p class="card-text fs-5">
                    <i class="fas fa-map-marker-alt text-danger me-2"></i>
                    <?php echo htmlspecialchars($theater['location']); ?>
                </p>
                
                <?php if (!empty($theater['description'])): ?>
                    <p class="card-text"><?php echo htmlspecialchars($theater['description']); ?></p>
                <?php endif; ?>
                
                <div class="row mt-4">
                    <div class="col-md-6">
                        <h5><i class="fas fa-tv me-2 text-danger"></i>Screens</h5>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($screens as $screen): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    Screen <?php echo $screen['screen_id']; ?>
                                    <span class="badge bg-danger rounded-pill">
                                        <?php echo isset($screen['capacity']) ? $screen['capacity'] : '100'; ?> seats
                                    </span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    
                    <div class="col-md-6">
                        <h5><i class="fas fa-info-circle me-2 text-danger"></i>Facilities</h5>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item"><i class="fas fa-parking text-secondary me-2"></i>Parking Available</li>
                            <li class="list-group-item"><i class="fas fa-wheelchair text-secondary me-2"></i>Wheelchair Accessible</li>
                            <li class="list-group-item"><i class="fas fa-utensils text-secondary me-2"></i>Food & Beverages</li>
                            <li class="list-group-item"><i class="fas fa-wifi text-secondary me-2"></i>Free Wi-Fi</li>
                            <li class="list-group-item"><i class="fas fa-couch text-secondary me-2"></i>Premium Seating</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        
        <h2 class="mb-4">Now Showing at <?php echo htmlspecialchars($theater['name']); ?></h2>
        
        <?php if (!empty($movies)): ?>
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4">
                <?php foreach ($movies as $movie): ?>
                    <div class="col">
                        <div class="card h-100 movie-card">
                            <div class="position-relative">
                                <?php if (!empty($movie['poster_url'])): ?>
                                    <img src="<?php echo htmlspecialchars($movie['poster_url']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($movie['title']); ?>">
                                <?php else: ?>
                                    <div class="poster-placeholder card-img-top">
                                        <div class="poster-title"><?php echo htmlspecialchars($movie['title']); ?></div>
                                        <div class="poster-genre"><?php echo htmlspecialchars($movie['genre']); ?></div>
                                        <div class="poster-year"><?php echo date('Y', strtotime($movie['release_date'])); ?></div>
                                        <div class="poster-label">No Poster</div>
                                    </div>
                                <?php endif; ?>
                                <span class="position-absolute top-0 end-0 badge bg-danger m-2">
                                    <?php echo $movie['showtime_count']; ?> showtimes
                                </span>
                            </div>
                            
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($movie['title']); ?></h5>
                                <p class="card-text">
                                    <small class="text-muted">
                                        <i class="fas fa-film me-1"></i> <?php echo htmlspecialchars($movie['genre']); ?><br>
                                        <i class="far fa-clock me-1"></i> <?php echo $movie['duration']; ?> mins
                                    </small>
                                </p>
                            </div>
                            
                            <div class="card-footer bg-transparent border-top-0">
                                <a href="movie_details.php?id=<?php echo $movie['movie_id']; ?>" class="btn btn-danger w-100">View Details</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>
                No movies are currently showing at this theater.
            </div>
        <?php endif; ?>
    </div>
</main>

<?php include 'footer.php'; ?> 