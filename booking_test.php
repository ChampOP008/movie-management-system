<?php
// Turn on all error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Set user ID for testing
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
}

// Set page title
$pageTitle = 'Test Booking Page';

// Show debug info
echo "<h2>Before Header</h2>";
echo "Session user_id: " . $_SESSION['user_id'];

// Include header
require 'header.php';
?>

<div class="container py-5">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h3>Test Booking Page</h3>
                    <p>This is a simple test page to identify the redirect issue.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer
include 'footer.php';
?> 