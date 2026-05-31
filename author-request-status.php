<?php

require 'includes/db.php';
require 'includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/login.php');
    exit();
}

$requestStmt = $pdo->prepare(
    "SELECT status, created_at, reviewed_at
    FROM author_requests
    WHERE user_id = ?
    ORDER BY created_at DESC
    LIMIT 1"
);
$requestStmt->execute([(int) $_SESSION['user_id']]);
$request = $requestStmt->fetch() ?: null;

if (!$request) {
    header('Location: ' . BASE_URL . '/index.php');
    exit();
}

if ($request['status'] === 'approved') {
    $_SESSION['role'] = 'author';
    header('Location: ' . BASE_URL . '/admin/dashboard.php');
    exit();
}

if ($request['status'] === 'rejected') {
    $_SESSION['flash_notice'] = 'Your author request was rejected by admin.';
    header('Location: ' . BASE_URL . '/index.php');
    exit();
}

include 'includes/header.php';
?>

<section class="auth-shell">
    <div class="card">
        <span class="badge">AUTHOR ACCESS</span>
        <h1 class="heading">Waiting for<br>approval</h1>

        <p class="text">Your author request is waiting for admin approval.</p>

        <p class="text">We’ll move you to the author dashboard as soon as the request is approved.</p>

        <p class="text footer-text">You can keep browsing as a reader while the request is pending.</p>
    </div>
</section>

<?php include 'includes/footer.php'; ?>