<?php

/**
 * Harmoniq - Reset Password Page (MySQLi)
 * 
 * Validates the reset token and allows user to set a new password.
 * Token must be valid, not expired, and not previously used.
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

// Ensure the database connection variable is available.
if (!isset($conn) && isset($db)) {
    $conn = $db;
}
if (!isset($conn) && isset($mysqli)) {
    $conn = $mysqli;
}

/** @var mysqli $conn */
if (!isset($conn)) {
    die('Database connection not initialized. Please check your configuration.');
}

$error = '';
$success = '';
$validToken = false;
$token = $_GET['token'] ?? '';

// ============================================
// Validate the reset token
// ============================================
if (empty($token)) {
    $error = 'No reset token provided. Please use the link from your email.';
} else {
    // Check if token exists and is valid
    $stmt = mysqli_prepare(
        $conn,
        "SELECT pr.*, u.full_name, u.email 
         FROM password_resets pr
         JOIN users u ON pr.user_id = u.user_id
         WHERE pr.token = ? AND pr.is_used = FALSE AND pr.expires_at > NOW()"
    );
    mysqli_stmt_bind_param($stmt, "s", $token);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($resetData = mysqli_fetch_assoc($result)) {
        $validToken = true;
        $userId = $resetData['user_id'];
        $userName = $resetData['full_name'];
        $resetId = $resetData['reset_id'];
    } else {
        // Check if token is expired
        $expiredStmt = mysqli_prepare(
            $conn,
            "SELECT * FROM password_resets WHERE token = ? AND is_used = FALSE AND expires_at <= NOW()"
        );
        mysqli_stmt_bind_param($expiredStmt, "s", $token);
        mysqli_stmt_execute($expiredStmt);
        $expiredResult = mysqli_stmt_get_result($expiredStmt);

        if (mysqli_num_rows($expiredResult) > 0) {
            $error = 'This reset link has expired. Please request a new one.';
        } else {
            $error = 'Invalid or already used reset link. Please request a new one.';
        }
        mysqli_stmt_close($expiredStmt);
    }
    mysqli_stmt_close($stmt);
}

// ============================================
// Process new password submission
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $validToken) {
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Validate passwords
    if (empty($newPassword)) {
        $error = 'Please enter a new password.';
    } elseif (strlen($newPassword) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        // Hash new password
        $passwordHash = password_hash($newPassword, PASSWORD_BCRYPT);

        // Update user's password
        $updateStmt = mysqli_prepare(
            $conn,
            "UPDATE users SET password_hash = ? WHERE user_id = ?"
        );
        mysqli_stmt_bind_param($updateStmt, "si", $passwordHash, $userId);

        if (mysqli_stmt_execute($updateStmt)) {
            // Mark token as used
            $markStmt = mysqli_prepare(
                $conn,
                "UPDATE password_resets SET is_used = TRUE WHERE reset_id = ?"
            );
            mysqli_stmt_bind_param($markStmt, "i", $resetId);
            mysqli_stmt_execute($markStmt);
            mysqli_stmt_close($markStmt);

            $success = 'Your password has been reset successfully! You can now login with your new password.';
        } else {
            $error = 'Failed to update password. Please try again.';
        }
        mysqli_stmt_close($updateStmt);
    }
}

include '../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-5 col-md-7 col-sm-12">

            <h2 class="mb-2"><i class="bi bi-shield-lock"></i> Reset Password</h2>

            <!-- Error Message -->
            <?php if ($error && !$validToken): ?>
                <div class="alert alert-danger text-center py-4">
                    <i class="bi bi-exclamation-circle display-1"></i>
                    <h4>Invalid Link</h4>
                    <p><?= htmlspecialchars($error) ?></p>
                    <a href="forgot_password.php" class="btn btn-primary">
                        Request New Reset Link
                    </a>
                </div>
            <?php elseif ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="bi bi-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Success Message -->
            <?php if ($success): ?>
                <div class="alert alert-success text-center py-4">
                    <i class="bi bi-check-circle display-1"></i>
                    <h4>Password Reset!</h4>
                    <p><?= htmlspecialchars($success) ?></p>
                    <a href="login.php" class="btn btn-primary btn-lg">
                        <i class="bi bi-box-arrow-in-right"></i> Go to Login
                    </a>
                </div>
            <?php endif; ?>

            <!-- Reset Password Form (only shown if token is valid) -->
            <?php if ($validToken && !$success): ?>
                <p class="text-muted mb-4">
                    Resetting password for: <strong><?= htmlspecialchars($userName) ?></strong>
                </p>

                <form method="post" class="bg-white p-4 rounded shadow-sm border">

                    <!-- New Password -->
                    <div class="mb-3">
                        <label for="new_password" class="form-label">New Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" class="form-control" id="new_password"
                                name="new_password" required minlength="8"
                                placeholder="Min. 8 characters">
                            <span class="input-group-text" onclick="togglePassword('new_password', this)" style="cursor: pointer;">
                                <i class="bi bi-eye"></i>
                            </span>
                        </div>
                    </div>

                    <!-- Confirm Password -->
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Confirm New Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                            <input type="password" class="form-control" id="confirm_password"
                                name="confirm_password" required placeholder="Re-enter password">
                            <span class="input-group-text" onclick="togglePassword('confirm_password', this)" style="cursor: pointer;">
                                <i class="bi bi-eye"></i>
                            </span>
                        </div>
                    </div>

                    <!-- Submit -->
                    <button type="submit" class="btn btn-success w-100 btn-lg">
                        <i class="bi bi-check-circle"></i> Reset Password
                    </button>
                </form>
            <?php endif; ?>

        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>