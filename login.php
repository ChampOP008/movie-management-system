<?php
require_once 'config.php';
require 'db.php';

$error = '';
$success = '';

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    // Redirect based on role
    if ($_SESSION['role'] === 'admin') {
        header('Location: admin/index.php');
    } else {
        header('Location: index.php');
    }
    exit;
}

// Store redirect URL if provided
if (isset($_GET['redirect'])) {
    $_SESSION['redirect_after_login'] = $_GET['redirect'];
}

// Process registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $phone = trim($_POST['phone']);
    
    // Validate input
    if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = 'Please fill in all required fields';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long';
    } else {
        // Check if username or email already exists
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? OR email = ?');
        $stmt->execute([$username, $email]);
        $existing_user = $stmt->fetch();
        
        if ($existing_user) {
            $error = 'Username or email already exists';
        } else {
            // Insert new user
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $full_name = trim($first_name . ' ' . $last_name);
            
            $stmt = $pdo->prepare('INSERT INTO users (username, email, password, full_name, first_name, last_name, phone, role) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $result = $stmt->execute([$username, $email, $hashed_password, $full_name, $first_name, $last_name, $phone, 'user']);
            
            if ($result) {
                $success = 'Registration successful! You can now log in.';
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}

// Process login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password';
    } else {
        // Check if user exists
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            // Clear any existing session data
            session_unset();
            
            // Set new session data
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            
            // Redirect based on role
            if ($user['role'] === 'admin') {
                // Redirect directly to admin dashboard
                header('Location: admin/index.php');
            } else {
                $redirect = isset($_SESSION['redirect_after_login']) ? $_SESSION['redirect_after_login'] : 'index.php';
                unset($_SESSION['redirect_after_login']);
                header("Location: $redirect");
            }
            exit;
        } else {
            $error = 'Invalid email or password';
        }
    }
}

// Set page title for header
$pageTitle = 'Login or Register';

// Include header
include 'header.php';
?>

<main>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-10">
                <div class="card shadow-lg border-0">
                    <div class="row g-0">
                        <div class="col-md-6 bg-primary text-white d-flex flex-column justify-content-center p-4">
                            <div class="text-center p-4">
                                <h2 class="fw-bold mb-4">Welcome to MovieBooking</h2>
                                <p class="lead mb-5">Book your favorite movies with ease and enjoy the best cinema experience.</p>
                                <div class="d-none d-md-block">
                                    <i class="fas fa-film fa-5x mb-4"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card-body p-4 p-md-5">
                                <!-- Login/Register Tabs -->
                                <ul class="nav nav-tabs mb-4" id="authTabs" role="tablist">
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link active" id="login-tab" data-bs-toggle="tab" data-bs-target="#login-form" type="button" role="tab" aria-controls="login-form" aria-selected="true">Login</button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="register-tab" data-bs-toggle="tab" data-bs-target="#register-form" type="button" role="tab" aria-controls="register-form" aria-selected="false">Register</button>
                                    </li>
                                </ul>
                                
                                <!-- Tab Content -->
                                <div class="tab-content" id="authTabsContent">
                                    <!-- Login Form -->
                                    <div class="tab-pane fade show active" id="login-form" role="tabpanel" aria-labelledby="login-tab">
                                        <h3 class="fw-bold mb-4 text-primary">Login to Your Account</h3>
                                        
                                        <?php if (!empty($error) && isset($_POST['login'])): ?>
                                            <div class="alert alert-danger"><?php echo $error; ?></div>
                                        <?php endif; ?>
                                        
                                        <form method="post" action="">
                                            <div class="mb-3">
                                                <label for="email" class="form-label">Email</label>
                                                <input type="email" class="form-control" id="email" name="email" required>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label for="password" class="form-label">Password</label>
                                                <input type="password" class="form-control" id="password" name="password" required>
                                            </div>
                                            
                                            <div class="mb-3 form-check">
                                                <input type="checkbox" class="form-check-input" id="remember-me">
                                                <label class="form-check-label" for="remember-me">Remember me</label>
                                            </div>
                                            
                                            <button type="submit" name="login" class="btn btn-primary w-100 py-2 mb-3">Login</button>
                                        </form>
                                        
                                        <div class="text-center mt-4">
                                            <p class="text-muted">Or login with</p>
                                            <div class="d-flex justify-content-center gap-2">
                                                <button class="btn btn-outline-secondary">
                                                    <i class="fab fa-google me-2"></i>Google
                                                </button>
                                                <button class="btn btn-outline-primary">
                                                    <i class="fab fa-facebook-f me-2"></i>Facebook
                                                </button>
                                            </div>
                                            <div class="mt-3">
                                                <a href="admin/login.php" class="text-decoration-none">Admin Login</a>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Register Form -->
                                    <div class="tab-pane fade" id="register-form" role="tabpanel" aria-labelledby="register-tab">
                                        <h3 class="fw-bold mb-4 text-primary">Create a New Account</h3>
                                        
                                        <?php if (!empty($error) && isset($_POST['register'])): ?>
                                            <div class="alert alert-danger"><?php echo $error; ?></div>
                                        <?php endif; ?>
                                        
                                        <?php if (!empty($success)): ?>
                                            <div class="alert alert-success"><?php echo $success; ?></div>
                                        <?php endif; ?>
                                        
                                        <form method="post" action="">
                                            <div class="mb-3">
                                                <label for="username" class="form-label">Username*</label>
                                                <input type="text" class="form-control" id="username" name="username" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" required>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label for="register-email" class="form-label">Email*</label>
                                                <input type="email" class="form-control" id="register-email" name="email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                                            </div>
                                            
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label for="first-name" class="form-label">First Name</label>
                                                    <input type="text" class="form-control" id="first-name" name="first_name" value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>">
                                                </div>
                                                
                                                <div class="col-md-6 mb-3">
                                                    <label for="last-name" class="form-label">Last Name</label>
                                                    <input type="text" class="form-control" id="last-name" name="last_name" value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>">
                                                </div>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label for="phone" class="form-label">Phone Number</label>
                                                <input type="tel" class="form-control" id="phone" name="phone" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label for="register-password" class="form-label">Password*</label>
                                                <input type="password" class="form-control" id="register-password" name="password" required>
                                                <div class="form-text">Password must be at least 6 characters long</div>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label for="confirm-password" class="form-label">Confirm Password*</label>
                                                <input type="password" class="form-control" id="confirm-password" name="confirm_password" required>
                                            </div>
                                            
                                            <button type="submit" name="register" class="btn btn-primary w-100 py-2">Create Account</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?> 