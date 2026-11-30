<?php
require '../db.php';
require 'includes/auth.php';

// Set default user role if not set
if (!isset($_SESSION['user_role'])) {
    $_SESSION['user_role'] = 'admin'; // Default to regular admin
}

// Handle user deletion
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $user_id = $_GET['delete'];
    
    try {
        // Begin transaction
        $pdo->beginTransaction();
        
        // Delete related bookings first
        $stmt = $pdo->prepare("DELETE FROM bookings WHERE user_id = ?");
        $stmt->execute([$user_id]);
        
        // Delete the user
        $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->execute([$user_id]);
        
        // Commit transaction
        $pdo->commit();
        
        $success = "User deleted successfully";
    } catch (PDOException $e) {
        // Rollback transaction on error
        $pdo->rollBack();
        $error = "Error deleting user: " . $e->getMessage();
    }
}

// Get all users - no filtering by role since the column doesn't exist
$query = "SELECT * FROM users ORDER BY username";
$stmt = $pdo->prepare($query);
$stmt->execute();
$users = $stmt->fetchAll();

// Include header
include 'includes/header.php';

// Check for session messages
if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}

if (isset($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}

// Special handling for password reset
$showPassword = false;
if (isset($_SESSION['show_password']) && $_SESSION['show_password']) {
    $showPassword = true;
    unset($_SESSION['show_password']);
}
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3">Users Management</h1>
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
    
    <?php if ($showPassword): ?>
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <strong>Important!</strong> Please note down the new password as it won't be shown again.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold">All Users</h6>
        </div>
        <div class="card-body">
            <?php if (empty($users)): ?>
                <p class="text-center text-muted my-4">No users found</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered datatable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Name</th>
                                <th>Phone</th>
                                <th>Registered</th>
                                <th>Bookings</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <?php
                                // Format registration date
                                $regDate = new DateTime($user['created_at']);
                                $formattedDate = $regDate->format('d M Y');
                                
                                // Get full name
                                $fullName = trim($user['first_name'] . ' ' . $user['last_name']);
                                if (empty($fullName)) {
                                    $fullName = 'N/A';
                                }
                                
                                // Get booking count
                                $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ?");
                                $stmt->execute([$user['user_id']]);
                                $bookingCount = $stmt->fetchColumn();
                                ?>
                                <tr>
                                    <td><?php echo $user['user_id']; ?></td>
                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo htmlspecialchars($fullName); ?></td>
                                    <td><?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></td>
                                    <td><?php echo $formattedDate; ?></td>
                                    <td>
                                        <?php if ($bookingCount > 0): ?>
                                            <a href="user_bookings.php?id=<?php echo $user['user_id']; ?>" class="btn btn-sm btn-info">
                                                <?php echo $bookingCount; ?> Booking<?php echo $bookingCount > 1 ? 's' : ''; ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">No Bookings</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?> 