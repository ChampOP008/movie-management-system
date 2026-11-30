<?php
require_once 'config.php';
require 'db.php';

// Set page title for header
$pageTitle = 'All Movies';

// Include header
include 'header.php';

// Function to fetch all movies
function fetchAllMovies($pdo) {
    $stmt = $pdo->query("SELECT * FROM movies ORDER BY 
                         CASE WHEN status = 'Now Showing' THEN 1
                              WHEN status = 'Coming Soon' THEN 2
                              ELSE 3 END, 
                         release_date DESC");
    return $stmt->fetchAll();
}

$movies = fetchAllMovies($pdo);
?>

<main>
    <div class="container py-5">
        <h1 class="mb-4">All Movies</h1>
        
        <div class="mb-4">
            <ul class="nav nav-pills" id="movieTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="all-tab" data-bs-toggle="pill" data-bs-target="#all" type="button" role="tab">All Movies</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="now-showing-tab" data-bs-toggle="pill" data-bs-target="#now-showing" type="button" role="tab">Now Showing</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="coming-soon-tab" data-bs-toggle="pill" data-bs-target="#coming-soon" type="button" role="tab">Coming Soon</button>
                </li>
            </ul>
        </div>
        
        <div class="tab-content" id="movieTabsContent">
            <div class="tab-pane fade show active" id="all" role="tabpanel">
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
                                    
                                    <?php if ($movie['status'] == 'Now Showing'): ?>
                                        <span class="position-absolute top-0 end-0 badge bg-success m-2">Now Showing</span>
                                    <?php elseif ($movie['status'] == 'Coming Soon'): ?>
                                        <span class="position-absolute top-0 end-0 badge bg-warning text-dark m-2">Coming Soon</span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo htmlspecialchars($movie['title']); ?></h5>
                                    <p class="card-text">
                                        <small class="text-muted">
                                            <i class="fas fa-film me-1"></i> <?php echo htmlspecialchars($movie['genre']); ?><br>
                                            <i class="far fa-clock me-1"></i> <?php echo $movie['duration']; ?> mins<br>
                                            <i class="far fa-calendar-alt me-1"></i> <?php echo date('d M Y', strtotime($movie['release_date'])); ?>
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
            </div>
            
            <div class="tab-pane fade" id="now-showing" role="tabpanel">
                <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4">
                    <?php foreach ($movies as $movie): ?>
                        <?php if ($movie['status'] == 'Now Showing'): ?>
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
                                        <span class="position-absolute top-0 end-0 badge bg-success m-2">Now Showing</span>
                                    </div>
                                    
                                    <div class="card-body">
                                        <h5 class="card-title"><?php echo htmlspecialchars($movie['title']); ?></h5>
                                        <p class="card-text">
                                            <small class="text-muted">
                                                <i class="fas fa-film me-1"></i> <?php echo htmlspecialchars($movie['genre']); ?><br>
                                                <i class="far fa-clock me-1"></i> <?php echo $movie['duration']; ?> mins<br>
                                                <i class="far fa-calendar-alt me-1"></i> <?php echo date('d M Y', strtotime($movie['release_date'])); ?>
                                            </small>
                                        </p>
                                    </div>
                                    
                                    <div class="card-footer bg-transparent border-top-0">
                                        <a href="movie_details.php?id=<?php echo $movie['movie_id']; ?>" class="btn btn-danger w-100">View Details</a>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="tab-pane fade" id="coming-soon" role="tabpanel">
                <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4">
                    <?php foreach ($movies as $movie): ?>
                        <?php if ($movie['status'] == 'Coming Soon'): ?>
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
                                        <span class="position-absolute top-0 end-0 badge bg-warning text-dark m-2">Coming Soon</span>
                                    </div>
                                    
                                    <div class="card-body">
                                        <h5 class="card-title"><?php echo htmlspecialchars($movie['title']); ?></h5>
                                        <p class="card-text">
                                            <small class="text-muted">
                                                <i class="fas fa-film me-1"></i> <?php echo htmlspecialchars($movie['genre']); ?><br>
                                                <i class="far fa-clock me-1"></i> <?php echo $movie['duration']; ?> mins<br>
                                                <i class="far fa-calendar-alt me-1"></i> <?php echo date('d M Y', strtotime($movie['release_date'])); ?>
                                            </small>
                                        </p>
                                    </div>
                                    
                                    <div class="card-footer bg-transparent border-top-0">
                                        <a href="movie_details.php?id=<?php echo $movie['movie_id']; ?>" class="btn btn-danger w-100">View Details</a>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?> 