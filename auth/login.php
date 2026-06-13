<?php

/**
 * Harmoniq - User Login Page (MySQLi)
 * 
 * Authenticates users and creates session.
 * Redirects admins to admin panel.
 */

require_once '../config/database.php';

$session_started = session_status() === PHP_SESSION_ACTIVE;
if (! $session_started) {
    session_start();
}

// Obtain database connection. Support several possible helpers or fall back to constants.
if (function_exists('getDatabaseConnection')) {
    $conn = getDatabaseConnection();
} elseif (function_exists('get_db_connection')) {
    $conn = get_db_connection();
} elseif (function_exists('db_connect')) {
    $conn = db_connect();
} elseif (isset($conn) && ($conn instanceof mysqli || is_resource($conn))) {
    // $conn already provided by included file
} elseif (defined('DB_HOST') && defined('DB_USER') && defined('DB_PASS') && defined('DB_NAME')) {
    $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
} else {
    die('Database connection function not found.');
}
$error = '';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

// Process login form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password.';
    } else {
        // Fetch user by email
        $stmt = mysqli_prepare(
            $conn,
            "SELECT user_id, full_name, email, password_hash, role, is_active 
             FROM users WHERE email = ?"
        );
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($user = mysqli_fetch_assoc($result)) {
            // Verify password
            if (password_verify($password, $user['password_hash'])) {
                // Check if account is active
                if (!$user['is_active']) {
                    $error = 'Your account has been deactivated. Contact support.';
                } else {
                    // Create session
                    $_SESSION['user_id']   = $user['user_id'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['email']     = $user['email'];
                    $_SESSION['role']      = $user['role'];

                    // Redirect admins to admin panel, others to homepage
                    if (strpos($user['role'], 'admin') !== false || $user['role'] === 'super_admin') {
                        header('Location: ../admin/index.php');
                    } else {
                        header('Location: ../index.php');
                    }
                    exit;
                }
            } else {
                $error = 'Invalid email or password.';
            }
        } else {
            $error = 'Invalid email or password.';
        }
        mysqli_stmt_close($stmt);
    }
}

include '../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-5 col-md-7 col-sm-12">

            <h2 class="mb-2">Welcome Back</h2>
            <p class="text-muted mb-4">Login to your Harmoniq account</p>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="bi bi-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <form method="post" class="bg-white p-4 rounded shadow-sm border">

                <!-- Email -->
                <div class="mb-3">
                    <label for="email" class="form-label">Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input type="email" class="form-control" id="email" name="email"
                            required placeholder="your@email.com"
                            value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                    </div>
                </div>

                <!-- Password -->
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" class="form-control" id="password" name="password" required minlength="8"
                            required placeholder="Enter your password">
                        <span class="input-group-text" onclick="togglePassword('password', this)" style="cursor: pointer;">
                            <i class="bi bi-eye"></i>
                        </span>
                    </div>
                </div>

                <!-- Submit -->
                <button type="submit" class="btn btn-primary w-100 btn-lg">
                    <i class="bi bi-box-arrow-in-right"></i> Login
                </button>

                <div class="mt-3 text-center">
                    <p class="mb-1">
                        <a href="forgot_password.php" class="text-decoration-none small">
                            <i class="bi bi-key"></i> Forgot your password?
                        </a>
                    </p>
                    <p class="mb-0">
                        Don't have an account? <a href="register.php" class="fw-bold">Register here</a>
                    </p>
                </div>
            </form>

        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>