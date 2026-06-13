<?php

/**
 * Harmoniq - User Registration Page (MySQLi)
 * 
 * Handles new user registration.
 * Regular users register normally.
 * Admin registration requires a valid admin code.
 */

// Include database connection
require_once '../config/database.php';

// Ensure $conn is available 
if (!isset($conn) || !$conn) {
    // Fallback local development connection
    $conn = mysqli_connect('localhost', 'root', '', 'harmoniq');
}

// Initialize message variables
$error = '';
$success = '';

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ============================================
    // STEP 1: Get and sanitize form inputs
    // ============================================
    $fullName    = trim($_POST['full_name']);          // User's full name
    $email       = trim($_POST['email']);               // Email address
    $password    = $_POST['password'];                   // Password (keep spaces if any)
    $confirmPass = $_POST['confirm_password'];           // Password confirmation
    $phone       = trim($_POST['phone'] ?? '');         // Phone number (optional)
    $userType    = $_POST['user_type'] ?? 'both';       // buyer, seller, or both
    $adminCode   = trim($_POST['admin_code'] ?? '');    // Admin registration code (optional)

    // ============================================
    // STEP 2: Server-side validation
    // ============================================
    if (empty($fullName) || empty($email) || empty($password)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirmPass) {
        $error = 'Passwords do not match.';
    } else {

        // ============================================
        // STEP 3: Check if email already exists
        // ============================================
        // Prepared statement to prevent SQL injection
        $stmt = mysqli_prepare($conn, "SELECT user_id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        // If rows found, email is already registered
        if (mysqli_stmt_num_rows($stmt) > 0) {
            $error = 'An account with this email already exists.';
        } else {
            // ============================================
            // STEP 4: Determine user role
            // ============================================
            $role = $userType; // Default: buyer, seller, or both

            // Check if admin code was provided
            if (!empty($adminCode)) {
                // Verify admin code in database
                $stmt2 = mysqli_prepare(
                    $conn,
                    "SELECT role FROM admin_codes WHERE code = ? AND is_used = FALSE"
                );
                mysqli_stmt_bind_param($stmt2, "s", $adminCode);
                mysqli_stmt_execute($stmt2);
                $result = mysqli_stmt_get_result($stmt2);

                if ($adminRow = mysqli_fetch_assoc($result)) {
                    // Valid code found - assign admin role
                    $role = $adminRow['role'];
                } else {
                    $error = 'Invalid or already used admin registration code.';
                }
                mysqli_stmt_close($stmt2);
            }

            // ============================================
            // STEP 5: Create the user account
            // ============================================
            if (empty($error)) {
                // Hash the password using bcrypt
                $passwordHash = password_hash($password, PASSWORD_BCRYPT);

                // Insert new user
                $stmt3 = mysqli_prepare(
                    $conn,
                    "INSERT INTO users (full_name, email, password_hash, phone, role) 
                     VALUES (?, ?, ?, ?, ?)"
                );
                mysqli_stmt_bind_param(
                    $stmt3,
                    "sssss",
                    $fullName,
                    $email,
                    $passwordHash,
                    $phone,
                    $role
                );

                if (mysqli_stmt_execute($stmt3)) {
                    // Get the new user's ID
                    $newUserId = mysqli_insert_id($conn);

                    // ============================================
                    // STEP 6: Mark admin code as used (if applicable)
                    // ============================================
                    if (!empty($adminCode) && $role !== $userType) {
                        $stmt4 = mysqli_prepare(
                            $conn,
                            "UPDATE admin_codes SET is_used = TRUE, used_by = ? WHERE code = ?"
                        );
                        mysqli_stmt_bind_param($stmt4, "is", $newUserId, $adminCode);
                        mysqli_stmt_execute($stmt4);
                        mysqli_stmt_close($stmt4);
                    }

                    // Success message
                    $success = 'Registration successful! You can now <a href="login.php" class="alert-link">login</a> to your account.';
                    if (strpos($role, 'admin') !== false || $role === 'super_admin') {
                        $success .= ' You are registered as an <strong>Administrator</strong>.';
                    }
                } else {
                    $error = 'Registration failed. Please try again.';
                }
                mysqli_stmt_close($stmt3);
            }
        }
        mysqli_stmt_close($stmt);
    }
}

// Include header
include '../includes/header.php';
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8 col-sm-12">

            <h2 class="mb-2">Create Your Harmoniq Account</h2>
            <p class="text-muted mb-4">Join South Africa's trusted music marketplace</p>

            <!-- Error Alert -->
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Success Alert -->
            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle"></i> <?= $success ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Registration Form -->
            <form method="post" class="bg-white p-4 rounded shadow-sm border">

                <!-- Full Name -->
                <div class="mb-3">
                    <label for="full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" class="form-control" id="full_name" name="full_name"
                            required placeholder="Enter your full name"
                            value="<?= isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : '' ?>">
                    </div>
                </div>

                <!-- Email -->
                <div class="mb-3">
                    <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input type="email" class="form-control" id="email" name="email"
                            required placeholder="your@email.com"
                            value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                    </div>
                </div>

                <!-- Phone (Optional) -->
                <div class="mb-3">
                    <label for="phone" class="form-label">Phone Number</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                        <input type="tel" class="form-control" id="phone" name="phone"
                            placeholder="e.g., 082 123 4567"
                            value="<?= isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : '' ?>">
                    </div>
                </div>

                <!-- Password -->
                <div class="mb-3">
                    <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" class="form-control" id="password" name="password"
                            required minlength="8" placeholder="Min. 8 characters">
                        <span class="input-group-text" onclick="togglePassword('password', this)" style="cursor: pointer;">
                            <i class="bi bi-eye"></i>
                        </span>
                    </div>
                </div>

                <!-- Confirm Password -->
                <div class="mb-3">
                    <label for="confirm_password" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                        <input type="password" class="form-control" id="confirm_password"
                            name="confirm_password" required minlength="8" placeholder="Re-enter password">
                        <span class="input-group-text" onclick="togglePassword('confirm_password', this)" style="cursor: pointer;">
                            <i class="bi bi-eye"></i>
                        </span>
                    </div>
                </div>

                <!-- Account Type -->
                <div class="mb-3">
                    <label class="form-label">Account Type <span class="text-danger">*</span></label>
                    <select class="form-select" name="user_type">
                        <option value="both">Buyer & Seller (Full Access)</option>
                        <option value="buyer">Buyer Only</option>
                        <option value="seller">Seller Only</option>
                    </select>
                </div>

                <!-- Admin Code (Collapsible) -->
                <div class="mb-3">
                    <button type="button" class="btn btn-outline-secondary btn-sm"
                        data-bs-toggle="collapse" data-bs-target="#adminCodeSection">
                        <i class="bi bi-shield-lock"></i> Register as Administrator
                    </button>
                    <div class="collapse mt-2" id="adminCodeSection">
                        <div class="card card-body bg-light">
                            <label for="admin_code" class="form-label">Admin Registration Code</label>
                            <input type="text" class="form-control" id="admin_code" name="admin_code"
                                placeholder="Enter admin code"
                                value="<?= isset($_POST['admin_code']) ? htmlspecialchars($_POST['admin_code']) : '' ?>">
                            <small class="text-muted">Only if you have been given an administrator code.</small>
                        </div>
                    </div>
                </div>

                <!-- Terms Checkbox -->
                <div class="mb-3 form-check">
                    <input type="checkbox" class="form-check-input" id="terms" required>
                    <label class="form-check-label" for="terms">
                        I agree to the Terms & Conditions and Privacy Policy
                    </label>
                </div>

                <!-- Submit -->
                <button type="submit" class="btn btn-primary w-100 btn-lg">
                    <i class="bi bi-person-plus"></i> Create Account
                </button>

                <!-- Login Link -->
                <p class="mt-3 text-center mb-0">
                    Already have an account? <a href="login.php" class="fw-bold">Login here</a>
                </p>
            </form>

        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>