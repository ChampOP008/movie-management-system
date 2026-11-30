<?php
require '../db.php';
require 'includes/auth.php';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $name = trim($_POST['name']);
    $location = trim($_POST['location']);
    $address = trim($_POST['address']);
    $total_screens = isset($_POST['total_screens']) ? (int)$_POST['total_screens'] : 1;
    
    // Validate required fields
    $errors = [];
    
    if (empty($name)) {
        $errors[] = "Theater name is required";
    }
    
    if (empty($location)) {
        $errors[] = "Location is required";
    }
    
    if (empty($address)) {
        $errors[] = "Address is required";
    }
    
    if ($total_screens <= 0) {
        $errors[] = "Total screens must be a positive number";
    }
    
    // If no errors, add the theater
    if (empty($errors)) {
        try {
            $sql = "INSERT INTO theaters (name, location, address, total_screens) VALUES (?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$name, $location, $address, $total_screens]);
            
            $theater_id = $pdo->lastInsertId();
            $success = "Theater added successfully";
            
            // Redirect to add screens or clear form
            if (isset($_POST['save_and_add_screens'])) {
                header("Location: add_screen.php?theater_id=" . $theater_id);
                exit;
            } elseif (isset($_POST['save_and_view'])) {
                header("Location: theaters.php");
                exit;
            } else {
                // Clear form data for new entry
                $name = $location = $address = '';
                $total_screens = 1;
            }
            
        } catch (PDOException $e) {
            $errors[] = "Error adding theater: " . $e->getMessage();
        }
    }
}

// Include header
include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3">Add New Theater</h1>
        <a href="theaters.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Theaters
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
                    <h6 class="m-0 font-weight-bold">Theater Information</h6>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label for="name" class="form-label">Theater Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name" value="<?php echo isset($name) ? htmlspecialchars($name) : ''; ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="location" class="form-label">Location <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="location" name="location" value="<?php echo isset($location) ? htmlspecialchars($location) : ''; ?>" required>
                            <small class="form-text text-muted">Area or neighborhood (e.g., Downtown, West Mall)</small>
                        </div>
                        
                        <div class="mb-3">
                            <label for="address" class="form-label">Full Address <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="address" name="address" rows="2" required><?php echo isset($address) ? htmlspecialchars($address) : ''; ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="total_screens" class="form-label">Total Screens <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="total_screens" name="total_screens" value="<?php echo isset($total_screens) ? $total_screens : '1'; ?>" min="1" required>
                            <small class="form-text text-muted">Number of screens/auditoriums in this theater</small>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <button type="submit" name="save_and_add_more" class="btn btn-secondary me-md-2">Save & Add Another</button>
                            <button type="submit" name="save_and_view" class="btn btn-info me-md-2">Save & View All</button>
                            <button type="submit" name="save_and_add_screens" class="btn btn-primary">Save & Add Screens</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold">Tips for Adding Theaters</h6>
                </div>
                <div class="card-body">
                    <h5>Theater Information</h5>
                    <p>Add complete and accurate information about the theater to help users find it easily.</p>
                    
                    <h5>Screens</h5>
                    <p>After adding a theater, you can add individual screens with their seating arrangements.</p>
                    
                    <h5>Location vs. Address</h5>
                    <ul>
                        <li><strong>Location:</strong> General area or neighborhood (e.g., "Downtown", "Westside Mall")</li>
                        <li><strong>Address:</strong> Complete street address with landmarks if needed</li>
                    </ul>
                    
                    <h5>Total Screens</h5>
                    <p>Enter the total number of screens/auditoriums in this theater. You'll be able to add details for each screen later.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?> 