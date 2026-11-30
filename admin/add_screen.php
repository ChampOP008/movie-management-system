<?php
require '../db.php';
require 'includes/auth.php';

// Check if theater ID is provided
if (!isset($_GET['theater_id']) || empty($_GET['theater_id'])) {
    header('Location: theaters.php');
    exit;
}

$theater_id = $_GET['theater_id'];

// Get theater details
$stmt = $pdo->prepare("SELECT * FROM theaters WHERE theater_id = ?");
$stmt->execute([$theater_id]);
$theater = $stmt->fetch();

if (!$theater) {
    header('Location: theaters.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $screen_name = trim($_POST['screen_name']);
    $seating_capacity = (int)$_POST['seating_capacity'];
    
    // Validate required fields
    $errors = [];
    
    if (empty($screen_name)) {
        $errors[] = "Screen name is required";
    }
    
    if ($seating_capacity <= 0) {
        $errors[] = "Seating capacity must be a positive number";
    }
    
    // Check if screen name already exists in this theater
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM screens WHERE theater_id = ? AND screen_name = ?");
    $stmt->execute([$theater_id, $screen_name]);
    if ($stmt->fetchColumn() > 0) {
        $errors[] = "A screen with this name already exists in this theater";
    }
    
    // If no errors, add the screen
    if (empty($errors)) {
        try {
            $sql = "INSERT INTO screens (theater_id, screen_name, seating_capacity) VALUES (?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$theater_id, $screen_name, $seating_capacity]);
            
            $screen_id = $pdo->lastInsertId();
            $success = "Screen added successfully";
            
            // Redirect based on button clicked
            if (isset($_POST['save_and_add_more'])) {
                // Clear form data for new entry but keep success message
                $screen_name = '';
                $seating_capacity = 100;
            } elseif (isset($_POST['save_and_return'])) {
                header("Location: edit_theater.php?id=" . $theater_id);
                exit;
            } elseif (isset($_POST['save_and_add_seats'])) {
                header("Location: manage_seats.php?screen_id=" . $screen_id);
                exit;
            }
            
        } catch (PDOException $e) {
            $errors[] = "Error adding screen: " . $e->getMessage();
        }
    }
}

// Set default values if not set
if (!isset($screen_name)) $screen_name = '';
if (!isset($seating_capacity)) $seating_capacity = 100;

// Include header
include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3">Add New Screen</h1>
        <a href="edit_theater.php?id=<?php echo $theater_id; ?>" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Theater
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
        <div class="col-lg-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold">Screen Information for <?php echo htmlspecialchars($theater['name']); ?></h6>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label for="screen_name" class="form-label">Screen Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="screen_name" name="screen_name" value="<?php echo htmlspecialchars($screen_name); ?>" required>
                            <small class="form-text text-muted">Example: Screen 1, Screen 2, etc.</small>
                        </div>
                        
                        <div class="mb-3">
                            <label for="seating_capacity" class="form-label">Seating Capacity <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="seating_capacity" name="seating_capacity" value="<?php echo $seating_capacity; ?>" min="1" required>
                            <small class="form-text text-muted">Enter the total number of seats for this screen</small>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <button type="submit" name="save_and_add_more" class="btn btn-secondary me-md-2">Save & Add Another</button>
                            <button type="submit" name="save_and_return" class="btn btn-info me-md-2">Save & Return</button>
                            <button type="submit" name="save_and_add_seats" class="btn btn-primary">Save & Manage Seats</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold">Theater Details</h6>
                </div>
                <div class="card-body">
                    <h5><?php echo htmlspecialchars($theater['name']); ?></h5>
                    <p><strong>Location:</strong> <?php echo htmlspecialchars($theater['location']); ?></p>
                    <p><strong>Address:</strong> <?php echo htmlspecialchars($theater['address']); ?></p>
                    <p><strong>Total Screens:</strong> <?php echo $theater['total_screens']; ?></p>
                    
                    <?php
                    // Get count of screens already added
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM screens WHERE theater_id = ?");
                    $stmt->execute([$theater_id]);
                    $screenCount = $stmt->fetchColumn();
                    ?>
                    
                    <div class="progress mb-2">
                        <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo ($screenCount / $theater['total_screens']) * 100; ?>%" 
                             aria-valuenow="<?php echo $screenCount; ?>" aria-valuemin="0" aria-valuemax="<?php echo $theater['total_screens']; ?>"></div>
                    </div>
                    <p class="text-center"><?php echo $screenCount; ?> of <?php echo $theater['total_screens']; ?> screens added</p>
                </div>
            </div>
            
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold">Tips for Adding Screens</h6>
                </div>
                <div class="card-body">
                    <h5>Screen Name</h5>
                    <p>Choose a clear, descriptive name that helps identify the screen within the theater.</p>
                    
                    <h5>Seating Capacity</h5>
                    <p>Enter the total number of seats available in this screen/auditorium.</p>
                    
                    <h5>After Adding a Screen</h5>
                    <p>You can:</p>
                    <ul>
                        <li>Add more screens to this theater</li>
                        <li>Return to the theater details page</li>
                        <li>Set up the seating arrangement for this screen</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?> 