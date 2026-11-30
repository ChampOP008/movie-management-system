<?php
require_once 'config.php';

require 'db.php';

// Set page title for header
$pageTitle = 'Book Movie Tickets Online';

// Include header
include 'header.php';
?>

<main>
    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <div class="hero-content text-center py-5">
                <h1 class="display-4 fw-bold mb-3">Book Your Movie Tickets Online</h1>
                <p class="lead mb-4">Experience the latest blockbusters in the best theaters near you</p>
                <a href="#now-showing" class="btn btn-danger btn-lg px-4 py-2">Book Now</a>
            </div>
        </div>
    </section>
    
    <!-- Now Showing Section -->
    <section id="now-showing" class="now-showing py-5 bg-light">
        <div class="container">
            <h2 class="section-title text-center mb-4">Now Showing</h2>
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4">
                <?php
                function fetchNowShowingMovies($pdo) {
                    $stmt = $pdo->query("SELECT * FROM movies WHERE status = 'Now Showing' ORDER BY release_date DESC LIMIT 8");
                    return $stmt->fetchAll();
                }

                $nowShowingMovies = fetchNowShowingMovies($pdo);
                foreach ($nowShowingMovies as $movie) {
                    ?>
                    <div class="col">
                        <div class="card h-100 movie-card shadow-sm">
                            <div class="movie-poster position-relative">
                                <?php if (!empty($movie['poster_url'])): ?>
                                    <img src="<?php echo htmlspecialchars($movie['poster_url']); ?>" 
                                         class="card-img-top" 
                                         alt="<?php echo htmlspecialchars($movie['title']); ?>">
                                    <?php if ($movie['featured']): ?>
                                        <span class="position-absolute top-0 start-0 badge bg-warning m-2">Featured</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <img src="https://via.placeholder.com/300x450?text=<?php echo urlencode($movie['title']); ?>" 
                                         class="card-img-top" 
                                         alt="<?php echo htmlspecialchars($movie['title']); ?>">
                                    <?php if ($movie['featured']): ?>
                                        <span class="position-absolute top-0 start-0 badge bg-warning m-2">Featured</span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($movie['title']); ?></h5>
                                <p class="card-text mb-1">
                                    <i class="fas fa-film text-muted me-2"></i><?php echo htmlspecialchars($movie['genre']); ?>
                                </p>
                                <p class="card-text mb-3">
                                    <i class="far fa-clock text-muted me-2"></i><?php echo $movie['duration']; ?> mins
                                </p>
                                <a href="movie_details.php?id=<?php echo $movie['movie_id']; ?>" 
                                   class="btn btn-danger w-100">Book Now</a>
                            </div>
                        </div>
                    </div>
                    <?php
                }
                ?>
            </div>
        </div>
    </section>
    
    <!-- Upcoming Movies Section -->
    <section class="upcoming py-5">
        <div class="container">
            <h2 class="section-title text-center mb-4">Upcoming Movies</h2>
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4">
                <?php
                function fetchUpcomingMovies($pdo) {
                    $stmt = $pdo->query("SELECT * FROM movies WHERE status = 'Coming Soon' ORDER BY release_date ASC LIMIT 8");
                    return $stmt->fetchAll();
                }

                $upcomingMovies = fetchUpcomingMovies($pdo);
                foreach ($upcomingMovies as $movie) {
                    ?>
                    <div class="col">
                        <div class="card h-100 movie-card shadow-sm">
                            <div class="movie-poster position-relative">
                                <?php if (!empty($movie['poster_url'])): ?>
                                    <img src="<?php echo htmlspecialchars($movie['poster_url']); ?>" 
                                         class="card-img-top" 
                                         alt="<?php echo htmlspecialchars($movie['title']); ?>">
                                    <span class="position-absolute top-0 start-0 badge bg-info m-2">Coming Soon</span>
                                <?php else: ?>
                                    <div class="no-poster d-flex align-items-center justify-content-center bg-secondary text-white" style="height: 300px;">
                                        <span>No Poster Available</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($movie['title']); ?></h5>
                                <p class="card-text mb-1">
                                    <i class="fas fa-film text-muted me-2"></i><?php echo htmlspecialchars($movie['genre']); ?>
                                </p>
                                <p class="card-text mb-1">
                                    <i class="far fa-clock text-muted me-2"></i><?php echo $movie['duration']; ?> mins
                                </p>
                                <p class="card-text">
                                    <i class="far fa-calendar-alt text-muted me-2"></i><?php echo date('d M Y', strtotime($movie['release_date'])); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    <?php
                }
                ?>
            </div>
        </div>
    </section>
</main>

<?php include 'footer.php'; ?>
