<?php

/**
 * Harmoniq - Messages Page (MySQLi)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$databaseConnection = require_once __DIR__ . '/../config/database.php';
if (!isset($conn) && $databaseConnection instanceof mysqli) {
    $conn = $databaseConnection;
}

if (!isset($conn)) {
    die('Database connection not available.');
}

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// ============================================
// Get all distinct conversation partners
// ============================================
$conversations = [];
$convQuery = "SELECT DISTINCT 
                CASE WHEN sender_id = $user_id THEN receiver_id ELSE sender_id END AS other_user_id
              FROM messages 
              WHERE sender_id = $user_id OR receiver_id = $user_id";
$convResult = mysqli_query($conn, $convQuery);

while ($row = mysqli_fetch_assoc($convResult)) {
    $other_id = $row['other_user_id'];

    // Get user info
    $userQuery = "SELECT full_name FROM users WHERE user_id = $other_id";
    $userResult = mysqli_query($conn, $userQuery);
    $userData = mysqli_fetch_assoc($userResult);

    // Get last message
    $lastQuery = "SELECT message, created_at FROM messages 
                  WHERE (sender_id = $user_id AND receiver_id = $other_id) 
                     OR (sender_id = $other_id AND receiver_id = $user_id) 
                  ORDER BY created_at DESC LIMIT 1";
    $lastResult = mysqli_query($conn, $lastQuery);
    $lastData = mysqli_fetch_assoc($lastResult);

    // Get unread count
    $unreadQuery = "SELECT COUNT(*) AS count FROM messages 
                    WHERE sender_id = $other_id AND receiver_id = $user_id AND is_read = FALSE";
    $unreadResult = mysqli_query($conn, $unreadQuery);
    $unreadData = mysqli_fetch_assoc($unreadResult);

    $conversations[] = [
        'other_user_id' => $other_id,
        'full_name' => $userData['full_name'] ?? 'Unknown',
        'last_message' => $lastData['message'] ?? '',
        'last_time' => $lastData['created_at'] ?? '',
        'unread_count' => $unreadData['count'] ?? 0
    ];
}

// ============================================
// Get selected conversation
// ============================================
$other_user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$listing_id = isset($_GET['listing_id']) ? (int)$_GET['listing_id'] : null;
$chatMessages = [];
$otherUserName = '';

if ($other_user_id > 0) {
    // Get other user's name
    $nameResult = mysqli_query($conn, "SELECT full_name FROM users WHERE user_id = $other_user_id");
    if ($nameRow = mysqli_fetch_assoc($nameResult)) {
        $otherUserName = $nameRow['full_name'];
    }

    // Mark messages as read
    mysqli_query(
        $conn,
        "UPDATE messages SET is_read = TRUE 
         WHERE sender_id = $other_user_id AND receiver_id = $user_id AND is_read = FALSE"
    );

    // Get chat messages
    $msgResult = mysqli_query(
        $conn,
        "SELECT m.*, u.full_name AS sender_name
         FROM messages m
         JOIN users u ON m.sender_id = u.user_id
         WHERE (m.sender_id = $user_id AND m.receiver_id = $other_user_id) 
            OR (m.sender_id = $other_user_id AND m.receiver_id = $user_id)
         ORDER BY m.created_at ASC"
    );
    while ($msgRow = mysqli_fetch_assoc($msgResult)) {
        $chatMessages[] = $msgRow;
    }
}

// ============================================
// Handle sending a message
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $receiver_id = (int)$_POST['receiver_id'];
    $msg_listing_id = !empty($_POST['listing_id']) ? (int)$_POST['listing_id'] : null;
    $message = trim($_POST['message']);

    if ($receiver_id > 0 && !empty($message)) {
        $escapedMessage = mysqli_real_escape_string($conn, $message);
        $listingVal = $msg_listing_id ? $msg_listing_id : 'NULL';

        mysqli_query(
            $conn,
            "INSERT INTO messages (sender_id, receiver_id, listing_id, message) 
             VALUES ($user_id, $receiver_id, $listingVal, '$escapedMessage')"
        );

        // Notify receiver
        $notifMsg = "You have a new message from " . $_SESSION['full_name'];
        $notifLink = "/harmoniq/dashboard/messages.php?user_id=" . $user_id;
        mysqli_query(
            $conn,
            "INSERT INTO notifications (user_id, title, message, type, related_link) 
             VALUES ($receiver_id, 'New Message', '$notifMsg', 'system', '$notifLink')"
        );

        $redirect = "messages.php?user_id=$receiver_id";
        if ($msg_listing_id) $redirect .= "&listing_id=$msg_listing_id";
        header("Location: $redirect");
        exit;
    }
}

include '../includes/header.php';
?>

<div class="container py-4">
    <h2 class="mb-3"><i class="bi bi-chat-dots"></i> Messages</h2>

    <div class="row">
        <!-- Conversation List -->
        <div class="col-lg-4 col-md-5 col-sm-12 mb-3">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Conversations</h5>
                </div>
                <div class="list-group list-group-flush" style="max-height: 500px; overflow-y: auto;">
                    <?php if (empty($conversations)): ?>
                        <div class="list-group-item text-center text-muted py-4">
                            <i class="bi bi-chat display-1"></i>
                            <p class="mb-0">No conversations yet</p>
                            <small>Messages with buyers/sellers will appear here</small>
                        </div>
                    <?php else: ?>
                        <?php foreach ($conversations as $conv): ?>
                            <a href="messages.php?user_id=<?= $conv['other_user_id'] ?>"
                                class="list-group-item list-group-item-action <?= $other_user_id == $conv['other_user_id'] ? 'active' : '' ?>">
                                <div class="d-flex justify-content-between">
                                    <strong><?= htmlspecialchars($conv['full_name']) ?></strong>
                                    <small><?= $conv['last_time'] ? date('d M', strtotime($conv['last_time'])) : '' ?></small>
                                </div>
                                <small class="text-muted d-block text-truncate" style="max-width: 250px;">
                                    <?= htmlspecialchars(substr($conv['last_message'], 0, 50)) ?>
                                </small>
                                <?php if ($conv['unread_count'] > 0): ?>
                                    <span class="badge bg-danger"><?= $conv['unread_count'] ?> new</span>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Chat Window -->
        <div class="col-lg-8 col-md-7 col-sm-12">
            <?php if ($other_user_id > 0): ?>
                <div class="card">
                    <div class="card-header d-flex justify-content-between">
                        <h5 class="mb-0"><i class="bi bi-person-circle"></i> <?= htmlspecialchars($otherUserName) ?></h5>
                        <?php if ($listing_id): ?>
                            <a href="../listings/details.php?id=<?= $listing_id ?>" class="btn btn-sm btn-outline-primary">View Listing</a>
                        <?php endif; ?>
                    </div>
                    <div class="card-body" style="height: 400px; overflow-y: auto;" id="chatMessages">
                        <?php if (empty($chatMessages)): ?>
                            <p class="text-center text-muted py-5">Start a conversation with <?= htmlspecialchars($otherUserName) ?>!</p>
                        <?php else: ?>
                            <?php foreach ($chatMessages as $msg): ?>
                                <div class="mb-2 <?= $msg['sender_id'] == $user_id ? 'text-end' : '' ?>">
                                    <div class="d-inline-block p-2 rounded <?= $msg['sender_id'] == $user_id ? 'bg-primary text-white' : 'bg-light border' ?>"
                                        style="max-width: 70%;">
                                        <p class="mb-0"><?= nl2br(htmlspecialchars($msg['message'])) ?></p>
                                        <small style="font-size: 0.7rem;"><?= date('H:i', strtotime($msg['created_at'])) ?></small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer">
                        <form method="post" class="d-flex">
                            <input type="hidden" name="receiver_id" value="<?= $other_user_id ?>">
                            <input type="hidden" name="listing_id" value="<?= $listing_id ?>">
                            <input type="text" class="form-control me-2" name="message" placeholder="Type your message..." required>
                            <button type="submit" class="btn btn-primary"><i class="bi bi-send"></i></button>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="bi bi-chat-dots display-1 text-muted"></i>
                        <h4>Select a Conversation</h4>
                        <p class="text-muted">Choose a conversation from the left to view messages.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        var chatDiv = document.getElementById('chatMessages');
        if (chatDiv) chatDiv.scrollTop = chatDiv.scrollHeight;
    });
</script>

<?php include '../includes/footer.php'; ?>