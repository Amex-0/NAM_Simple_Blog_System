<?php

require 'includes/db.php';
require_once 'includes/csrf.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$message = '';
$error = $_SESSION['reset_error'] ?? '';

unset($_SESSION['reset_error']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        $message = 'Invalid security token.';
    } else {
        $message = 'If the email exists, a reset link would be sent here.';
    }
}

include 'includes/header.php';
?>

<section class="auth-shell">
    <form action= "send_otp.php" method="POST" class="auth-card auth-card--center">
        <?= csrf_field() ?>

        <div class="auth-card__header">
            <p class="eyebrow">Forgot Password</p>
            <h1>Forgot Password</h1>
        </div>

        <?php if (!empty($message)): ?>
            <p class="message message--success"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <p class="message message--error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <label>Email</label>
        <input type="email" name="email" placeholder="Email" autocomplete="email" required>

        <button type="submit">Send Reset Link</button>
    </form>
</section>

<?php include 'includes/footer.php'; ?>