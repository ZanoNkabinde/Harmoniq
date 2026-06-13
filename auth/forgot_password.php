<?php
/**
 * Harmoniq - Forgot Password Page (MySQLi)
 * 
 * Allows users to request a password reset link.
 * A reset token is generated and stored in the database.
 * In production, this would email the link to the user.
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';

// Ensure $conn is available (some configs use different variable names)
if (!isset($conn)) {
    if (isset($con)) {
        $conn = $con;
    } elseif (isset($mysqli)) {
        $conn = $mysqli;
    } elseif (isset($link)) {
        $conn = $link;
    } else {
        // Provide a clear error for debugging in development
        trigger_error('Database connection variable $conn not found. Check config/database.php', E_USER_ERROR);
    }
}

$error = '';
$success = '';
$resetLink = ''; 

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    
    // Validate email
    if (empty($email)) {
        $error = 'Please enter your email address.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        // ============================================
        // Check if user exists
        // ============================================
        $stmt = mysqli_prepare($conn, 
            "SELECT user_id, full_name FROM users WHERE email = ? AND is_active = TRUE"
        );
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($user = mysqli_fetch_assoc($result)) {
            // ============================================
            // Generate unique reset token
            // ============================================
            $token = bin2hex(random_bytes(32)); // 64-character secure token
            $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour')); // Token expires in 1 hour
            
            // Delete any existing unused tokens for this user
            $deleteStmt = mysqli_prepare($conn, 
                "DELETE FROM password_resets WHERE user_id = ? AND is_used = FALSE"
            );
            mysqli_stmt_bind_param($deleteStmt, "i", $user['user_id']);
            mysqli_stmt_execute($deleteStmt);
            mysqli_stmt_close($deleteStmt);
            
            // Insert new token
            $insertStmt = mysqli_prepare($conn,
                "INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)"
            );
            mysqli_stmt_bind_param($insertStmt, "iss", $user['user_id'], $token, $expiresAt);
            mysqli_stmt_execute($insertStmt);
            mysqli_stmt_close($insertStmt);
            
            // ============================================
            // In production: Send email with reset link
            // ============================================
            $resetLink = "http://localhost/harmoniq/auth/reset_password.php?token=" . $token;
            
            $success = 'Password reset link generated! Since this is a development environment, the link is displayed below.';
            
        } else {
            // Don't reveal whether email exists
            // But still show success message to prevent email enumeration
            $success = 'If an account with that email exists, a password reset link will be sent.';
        }
        mysqli_stmt_close($stmt);
    }
}

include '../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-5 col-md-7 col-sm-12">
            
            <h2 class="mb-2"><i class="bi bi-key"></i> Forgot Password</h2>
            <p class="text-muted mb-4">Enter your email address and we'll send you a link to reset your password.</p>
            
            <!-- Error Message -->
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="bi bi-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Success Message -->
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="bi bi-check-circle"></i> <?= htmlspecialchars($success) ?>
                </div>
                
                <!-- Show reset link in development mode -->
                <?php if ($resetLink): ?>
                    <div class="card mb-3 border-primary">
                        <div class="card-header bg-primary text-white">
                            <i class="bi bi-link-45deg"></i> Development Mode - Reset Link
                        </div>
                        <div class="card-body">
                            <p class="small text-muted mb-2">In production, this link would be emailed to the user.</p>
                            <div class="input-group">
                                <input type="text" class="form-control" value="<?= htmlspecialchars($resetLink) ?>" 
                                       id="resetLink" readonly>
                                <button class="btn btn-outline-primary" onclick="copyResetLink()">
                                    <i class="bi bi-clipboard"></i> Copy
                                </button>
                            </div>
                            <a href="<?= htmlspecialchars($resetLink) ?>" class="btn btn-success mt-2 w-100">
                                <i class="bi bi-arrow-right-circle"></i> Go to Reset Page
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            
            <!-- Forgot Password Form -->
            <form method="post" class="bg-white p-4 rounded shadow-sm border">
                
                <!-- Email Field -->
                <div class="mb-3">
                    <label for="email" class="form-label">Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input type="email" class="form-control" id="email" name="email" 
                               required placeholder="your@email.com"
                               value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                    </div>
                </div>
                
                <!-- Submit -->
                <button type="submit" class="btn btn-primary w-100 btn-lg">
                    <i class="bi bi-send"></i> Send Reset Link
                </button>
                
                <!-- Back to Login -->
                <p class="mt-3 text-center mb-0">
                    <a href="login.php" class="text-decoration-none">
                        <i class="bi bi-arrow-left"></i> Back to Login
                    </a>
                </p>
            </form>
            
        </div>
    </div>
</div>

<!-- Copy to Clipboard Script -->
<script>
function copyResetLink() {
    var copyText = document.getElementById("resetLink");
    copyText.select();
    copyText.setSelectionRange(0, 99999);
    document.execCommand("copy");
    alert("Reset link copied to clipboard!");
}
</script>

<?php include '../includes/footer.php'; ?>