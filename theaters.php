<?php
require_once 'config.php';
require 'db.php';

// Set page title for header
$pageTitle = 'Our Theaters';

// Include header
include 'header.php';

// Function to fetch all theaters
function fetchAllTheaters($pdo) {
    $stmt = $pdo->query("SELECT * FROM theaters ORDER BY name");
    return $stmt->fetchAll();
}

// Function to fetch movies showing at a specific theater
function fetchMoviesAtTheater($pdo, $theaterId) {
    $stmt = $pdo->prepare("
        SELECT DISTINCT m.* 
        FROM movies m
        JOIN showtimes s ON m.movie_id = s.movie_id
        JOIN screens sc ON s.screen_id = sc.screen_id
        WHERE sc.theater_id = ? AND m.status = 'Now Showing'
        ORDER BY m.release_date DESC
    ");
    $stmt->execute([$theaterId]);
    return $stmt->fetchAll();
}

$theaters = fetchAllTheaters($pdo);
?>

<main>
    <div class="container py-5">
        <h1 class="mb-4">Our Theaters</h1>
        
        <div class="row g-4">
            <?php foreach ($theaters as $theater): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 shadow-sm theater-card">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($theater['name']); ?></h5>
                            <p class="card-text">
                                <i class="fas fa-map-marker-alt text-danger me-2"></i>
                                <?php echo htmlspecialchars($theater['location']); ?>
                            </p>
                            
                            <?php if (!empty($theater['description'])): ?>
                                <p class="card-text"><?php echo htmlspecialchars($theater['description']); ?></p>
                            <?php endif; ?>
                            
                            <?php
                            // Fetch movies showing at this theater
                            $moviesAtTheater = fetchMoviesAtTheater($pdo, $theater['theater_id']);
                            if (!empty($moviesAtTheater)):
                            ?>
                                <div class="mt-3">
                                    <h6 class="mb-2">Now Showing:</h6>
                                    <div class="d-flex flex-wrap gap-2">
                                        <?php foreach ($moviesAtTheater as $movie): ?>
                                            <a href="movie_details.php?id=<?php echo $movie['movie_id']; ?>" class="badge bg-danger text-decoration-none">
                                                <?php echo htmlspecialchars($movie['title']); ?>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="card-footer bg-transparent border-top-0">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <?php
                                    // Count screens at this theater
                                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM screens WHERE theater_id = ?");
                                    $stmt->execute([$theater['theater_id']]);
                                    $screenCount = $stmt->fetchColumn();
                                    ?>
                                    <span class="badge bg-secondary">
                                        <i class="fas fa-tv me-1"></i> <?php echo $screenCount; ?> Screens
                                    </span>
                                </div>
                                <a href="theater_details.php?id=<?php echo $theater['theater_id']; ?>" class="btn btn-outline-danger">
                                    View Details
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- Theater Facilities Section -->
    <section class="bg-light py-5">
        <div class="container">
            <h2 class="text-center mb-5">Theater Facilities</h2>
            
            <div class="row g-4 text-center">
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body">
                            <div class="display-4 text-danger mb-3">
                                <i class="fas fa-couch"></i>
                            </div>
                            <h4>Comfortable Seating</h4>
                            <p class="text-muted">Enjoy our premium recliner seats with extra legroom for the ultimate comfort.</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body">
                            <div class="display-4 text-danger mb-3">
                                <i class="fas fa-volume-up"></i>
                            </div>
                            <h4>Dolby Atmos Sound</h4>
                            <p class="text-muted">Experience immersive audio with our state-of-the-art Dolby Atmos sound systems.</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body">
                            <div class="display-4 text-danger mb-3">
                                <i class="fas fa-utensils"></i>
                            </div>
                            <h4>Gourmet Concessions</h4>
                            <p class="text-muted">Savor delicious snacks and beverages from our premium concession stands.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include 'footer.php'; ?> 