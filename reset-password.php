<?php

session_start();

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/csrf.php';

if (empty($_SESSION['verified']) || empty($_SESSION['reset_email'])) {
    header('Location: forgot-password.php');
    exit;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token.';
    } else {
        $password = (string) ($_POST['password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters long.';
        } elseif ($password !== $confirmPassword) {
            $error = 'Passwords do not match.';
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE email = ?');
            $stmt->execute([$hashedPassword, $_SESSION['reset_email']]);

            unset($_SESSION['verified'], $_SESSION['reset_email'], $_SESSION['reset_otp'], $_SESSION['reset_otp_expires']);
            $message = 'Password updated successfully. You can now sign in with your new password.';
        }
    }
}

include 'includes/header.php';
?>

<section class="auth-shell">
    <form method="POST" class="auth-card auth-card--center">
        <?= csrf_field() ?>

        <div class="auth-card__header">
            <p class="eyebrow">Reset Password</p>
            <h1>Create a new password</h1>
        </div>

        <?php if (!empty($message)): ?>
            <p class="message message--success"><?= htmlspecialchars($message) ?></p>
            <p><a href="login.php">Go to login</a></p>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <p class="message message--error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <label>New Password</label>
        <input type="password" name="password" placeholder="New password" autocomplete="new-password" required>

        <label>Confirm Password</label>
        <input type="password" name="confirm_password" placeholder="Confirm password" autocomplete="new-password" required>

        <button type="submit">Update Password</button>
    </form>
</section>

<?php include 'includes/footer.php'; ?>
