<?php

session_start();

require_once __DIR__ . '/includes/csrf.php';

if (empty($_SESSION['reset_email'])) {
    header('Location: forgot-password.php');
    exit;
}

$message = $_SESSION['reset_message'] ?? '';
$error = '';

unset($_SESSION['reset_message']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token.';
    } else {
        $otp = trim((string) ($_POST['otp'] ?? ''));
        $isExpired = !empty($_SESSION['reset_otp_expires']) && time() > (int) $_SESSION['reset_otp_expires'];

        if ($isExpired) {
            $error = 'The verification code has expired. Please request a new one.';
            unset($_SESSION['reset_otp'], $_SESSION['reset_otp_expires'], $_SESSION['verified']);
        } elseif ($otp !== '' && hash_equals((string) ($_SESSION['reset_otp'] ?? ''), $otp)) {
            $_SESSION['verified'] = true;
            header('Location: reset-password.php');
            exit;
        } else {
            $error = 'Invalid verification code.';
        }
    }
}

include 'includes/header.php';
?>

<section class="auth-shell">
    <form action="" method="POST" class="auth-card auth-card--center">
        <?= csrf_field() ?>

        <div class="auth-card__header">
            <p class="eyebrow">Verify Code</p>
            <h1>Enter verification code</h1>
        </div>

        <?php if (!empty($message)): ?>
            <p class="message message--success"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <p class="message message--error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <label>Verification Code</label>
        <input type="text" name="otp" inputmode="numeric" autocomplete="one-time-code" required>

        <button type="submit">Verify</button>
    </form>
</section>

<?php include 'includes/footer.php'; ?>
