<?php
require_once 'config.php';
require 'db.php'; 

// Set page title for header
$pageTitle = 'Movie Details';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$movie_id = $_GET['id'];

$stmt = $pdo->prepare('SELECT * FROM movies WHERE movie_id = ?');
$stmt->execute([$movie_id]);
$movie = $stmt->fetch();

if (!$movie) {
    header('Location: index.php');
    exit;
}

// Get current date and time for filtering showtimes
$currentDateTime = date('Y-m-d H:i:s');

$stmt = $pdo->prepare('
    SELECT DISTINCT t.theater_id, t.name, t.location 
    FROM theaters t 
    JOIN screens s ON t.theater_id = s.theater_id 
    JOIN showtimes st ON s.screen_id = st.screen_id 
    WHERE st.movie_id = ? AND st.start_time > ?
');
$stmt->execute([$movie_id, $currentDateTime]);
$theaters = $stmt->fetchAll();

$release_date = date('d F Y', strtotime($movie['release_date']));

// Include header
include 'header.php';
?>

<main>
    <div class="container py-5">
        <div class="mb-4">
            <a href="index.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back to Movies
            </a>
        </div>
        
        <div class="row g-4 mb-5">
            <div class="col-md-4">
                <div class="position-relative h-100">
                    <?php if (!empty($movie['poster_url'])): ?>
                        <img src="<?php echo htmlspecialchars($movie['poster_url']); ?>" alt="<?php echo htmlspecialchars($movie['title']); ?>" class="img-fluid rounded shadow-sm h-100 w-100 object-fit-cover">
                        <?php if ($movie['status'] == 'Coming Soon'): ?>
                            <div class="position-absolute top-0 end-0 bg-warning text-dark py-1 px-3 m-2 rounded-pill fw-bold">
                                Coming Soon
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="poster-placeholder h-100 rounded">
                            <div class="poster-title"><?php echo htmlspecialchars($movie['title']); ?></div>
                            <div class="poster-genre"><?php echo htmlspecialchars($movie['genre']); ?></div>
                            <div class="poster-year"><?php echo date('Y', strtotime($movie['release_date'])); ?></div>
                            <div class="poster-label">No Poster Available</div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="col-md-8">
                <h1 class="display-5 fw-bold text-danger mb-3"><?php echo htmlspecialchars($movie['title']); ?></h1>
                
                <?php 
                // Debug information
                error_log("Trailer URL: " . print_r($movie['trailer_url'], true));
                if (!empty($movie['trailer_url'])): 
                ?>
                <!-- Trailer Section -->
                <div class="mb-4">
                    <h3 class="text-secondary mb-3">Watch Trailer</h3>
                    <div class="ratio ratio-16x9 shadow-sm bg-light">
                        <iframe 
                            src="<?php echo htmlspecialchars($movie['trailer_url']); ?>" 
                            title="<?php echo htmlspecialchars($movie['title']); ?> Trailer"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                            allowfullscreen
                            style="width: 100%; height: 100%; border: none;">
                        </iframe>
                    </div>
                </div>
                <?php else: ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    No trailer available for this movie.
                </div>
                <?php endif; ?>
                
                <div class="d-flex flex-wrap gap-3 mb-4">
                    <span class="badge bg-light text-dark p-2">
                        <i class="fas fa-film me-1"></i> <?php echo htmlspecialchars($movie['genre']); ?>
                    </span>
                    <span class="badge bg-light text-dark p-2">
                        <i class="far fa-clock me-1"></i> <?php echo $movie['duration']; ?> mins
                    </span>
                    <span class="badge bg-light text-dark p-2">
                        <i class="far fa-calendar-alt me-1"></i> <?php echo $release_date; ?>
                    </span>
                    <span class="badge bg-light text-dark p-2">
                        <i class="fas fa-language me-1"></i> <?php echo htmlspecialchars($movie['language']); ?>
                    </span>
                </div>
                
                <div class="mb-4">
                    <h5 class="text-secondary mb-2">Synopsis</h5>
                    <p class="lead"><?php echo nl2br(htmlspecialchars($movie['description'])); ?></p>
                </div>
                
                <div class="row mb-4">
                    <div class="col-md-6">
                        <h5 class="text-secondary mb-2">Director</h5>
                        <p><?php echo htmlspecialchars($movie['director']); ?></p>
                    </div>
                    
                    <div class="col-md-6">
                        <h5 class="text-secondary mb-2">Cast</h5>
                        <p><?php echo htmlspecialchars($movie['cast_members']); ?></p>
                    </div>
                </div>
                
                <?php if ($movie['status'] == 'Now Showing'): ?>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="#theaters" class="btn btn-danger btn-lg px-4 py-2">
                            <i class="fas fa-ticket-alt me-2"></i>Book Tickets
                        </a>
                    <?php else: ?>
                        <div class="alert alert-warning" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            Please <a href="login.php?redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" class="alert-link">login</a> or 
                            <a href="signup.php" class="alert-link">sign up</a> to book tickets
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="alert alert-info" role="alert">
                        <i class="fas fa-info-circle me-2"></i>
                        This movie is coming soon. Stay tuned for ticket availability!
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if ($movie['status'] == 'Now Showing' && isset($_SESSION['user_id'])): ?>
            <div id="theaters" class="mb-5">
                <h2 class="border-bottom border-danger pb-2 mb-4 text-danger">Select a Theater</h2>
                
                <?php if (count($theaters) > 0): ?>
                    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                        <?php foreach ($theaters as $theater): ?>
                            <div class="col">
                                <div class="card h-100 theater-card shadow-sm" data-theater-id="<?php echo $theater['theater_id']; ?>">
                                    <div class="card-body">
                                        <h5 class="card-title">
                                            <i class="fas fa-building me-2 text-danger"></i>
                                            <?php echo htmlspecialchars($theater['name']); ?>
                                        </h5>
                                        <p class="card-text text-muted mb-3">
                                            <i class="fas fa-map-marker-alt me-2"></i>
                                            <?php echo htmlspecialchars($theater['location']); ?>
                                        </p>
                                        
                                        <?php
                                        // Get only future showtimes
                                        $stmt = $pdo->prepare('
                                            SELECT st.showtime_id, st.start_time, st.price, s.screen_name 
                                            FROM showtimes st 
                                            JOIN screens s ON st.screen_id = s.screen_id 
                                            WHERE st.movie_id = ? AND s.theater_id = ? AND st.start_time > ?
                                            ORDER BY st.start_time ASC
                                        ');
                                        $stmt->execute([$movie_id, $theater['theater_id'], $currentDateTime]);
                                        $showtimes = $stmt->fetchAll();
                                        ?>
                                        
                                        <?php if (count($showtimes) > 0): ?>
                                            <h6 class="mb-3 text-secondary">Available Showtimes:</h6>
                                            <div class="d-flex flex-wrap gap-2 mb-3">
                                                <?php 
                                                // Group showtimes by date
                                                $showtimesByDate = [];
                                                foreach ($showtimes as $showtime) {
                                                    $date = date('Y-m-d', strtotime($showtime['start_time']));
                                                    if (!isset($showtimesByDate[$date])) {
                                                        $showtimesByDate[$date] = [];
                                                    }
                                                    $showtimesByDate[$date][] = $showtime;
                                                }
                                                
                                                // Display dates as tabs
                                                if (count($showtimesByDate) > 0):
                                                ?>
                                                    <div class="w-100 mb-3">
                                                        <ul class="nav nav-tabs" role="tablist">
                                                            <?php 
                                                            $firstDate = true;
                                                            foreach ($showtimesByDate as $date => $dateShowtimes): 
                                                                $tabId = 'date-' . $theater['theater_id'] . '-' . str_replace('-', '', $date);
                                                                $formattedDate = date('D, M d', strtotime($date));
                                                            ?>
                                                                <li class="nav-item" role="presentation">
                                                                    <button class="nav-link <?php echo $firstDate ? 'active' : ''; ?>" 
                                                                            id="<?php echo $tabId; ?>-tab" 
                                                                            data-bs-toggle="tab" 
                                                                            data-bs-target="#<?php echo $tabId; ?>" 
                                                                            type="button" 
                                                                            role="tab" 
                                                                            aria-controls="<?php echo $tabId; ?>" 
                                                                            aria-selected="<?php echo $firstDate ? 'true' : 'false'; ?>">
                                                                        <?php echo $formattedDate; ?>
                                                                    </button>
                                                                </li>
                                                            <?php 
                                                                $firstDate = false;
                                                            endforeach; 
                                                            ?>
                                                        </ul>
                                                        
                                                        <div class="tab-content mt-3">
                                                            <?php 
                                                            $firstDate = true;
                                                            foreach ($showtimesByDate as $date => $dateShowtimes): 
                                                                $tabId = 'date-' . $theater['theater_id'] . '-' . str_replace('-', '', $date);
                                                            ?>
                                                                <div class="tab-pane fade <?php echo $firstDate ? 'show active' : ''; ?>" 
                                                                     id="<?php echo $tabId; ?>" 
                                                                     role="tabpanel" 
                                                                     aria-labelledby="<?php echo $tabId; ?>-tab">
                                                                    <div class="d-flex flex-wrap gap-2">
                                                                        <?php foreach ($dateShowtimes as $showtime): ?>
                                                                            <button class="btn btn-outline-secondary showtime-btn" 
                                                                                    data-showtime-id="<?php echo $showtime['showtime_id']; ?>"
                                                                                    data-theater-id="<?php echo $theater['theater_id']; ?>">
                                                                                <?php echo date('h:i A', strtotime($showtime['start_time'])); ?>
                                                                                <span class="d-block small mt-1">₹<?php echo number_format($showtime['price'], 0); ?></span>
                                                                            </button>
                                                                        <?php endforeach; ?>
                                                                    </div>
                                                                </div>
                                                            <?php 
                                                                $firstDate = false;
                                                            endforeach; 
                                                            ?>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <a href="booking.php?movie_id=<?php echo $movie_id; ?>&theater_id=<?php echo $theater['theater_id']; ?>&showtime_id=<?php echo $showtimes[0]['showtime_id']; ?>" class="btn btn-danger w-100" id="booking-link-<?php echo $theater['theater_id']; ?>">
                                                <i class="fas fa-chair me-2"></i>Select Seats
                                            </a>
                                        <?php else: ?>
                                            <div class="alert alert-light text-center mb-0">
                                                No upcoming showtimes available at this theater.
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        No theaters are currently showing this movie with upcoming showtimes.
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Handle showtime button clicks
        document.querySelectorAll('.showtime-btn').forEach(button => {
            button.addEventListener('click', function() {
                // Remove active class from all showtime buttons
                document.querySelectorAll('.showtime-btn').forEach(btn => {
                    btn.classList.remove('active');
                    btn.classList.remove('btn-danger');
                    btn.classList.add('btn-outline-secondary');
                });
                
                // Add active class to clicked button
                this.classList.add('active');
                this.classList.remove('btn-outline-secondary');
                this.classList.add('btn-danger');
                
                const showtimeId = this.getAttribute('data-showtime-id');
                const theaterId = this.getAttribute('data-theater-id');
                
                // Update the booking link for the selected theater
                const bookingLink = document.getElementById('booking-link-' + theaterId);
                if (bookingLink) {
                    let href = bookingLink.getAttribute('href');
                    href = href.replace(/&showtime_id=\d+/, '');
                    bookingLink.setAttribute('href', href + '&showtime_id=' + showtimeId);
                }
                
                // Show the booking link for the selected theater and hide for others
                const allTheaters = document.querySelectorAll('.theater-card');
                allTheaters.forEach(theater => {
                    const currentTheaterId = theater.getAttribute('data-theater-id');
                    const currentBookingLink = document.getElementById('booking-link-' + currentTheaterId);
                    
                    if (currentTheaterId === theaterId) {
                        // Show the booking link for selected theater
                        if (currentBookingLink) {
                            currentBookingLink.style.display = 'block';
                        }
                    } else {
                        // Hide booking link for other theaters
                        if (currentBookingLink) {
                            currentBookingLink.style.display = 'none';
                        }
                    }
                });
            });
        });
        
        // Select the first showtime of the first date tab by default
        const firstShowtimeBtn = document.querySelector('.showtime-btn');
        if (firstShowtimeBtn) {
            firstShowtimeBtn.click();
        }
    });
</script>

<?php include 'footer.php'; ?> 