<?php

session_start();

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/mail.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: forgot-password.php');
    exit;
}

if (!csrf_validate($_POST['csrf_token'] ?? '')) {
    $_SESSION['reset_error'] = 'Invalid security token.';
    header('Location: forgot-password.php');
    exit;
}

$email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);

if (!$email) {
    $_SESSION['reset_error'] = 'Please enter a valid email address.';
    header('Location: forgot-password.php');
    exit;
}

$domain = strtolower((string) substr(strrchr($email, '@'), 1));

if (
    $domain === '' ||
    str_ends_with($domain, '.local') ||
    (function_exists('checkdnsrr') && !checkdnsrr($domain, 'MX') && !checkdnsrr($domain, 'A'))
) {
    $_SESSION['reset_error'] = 'That email domain cannot receive internet mail. Use a deliverable email address.';
    header('Location: forgot-password.php');
    exit;
}

$sql = 'SELECT id, email FROM users WHERE email = ? LIMIT 1';
$stmt = $pdo->prepare($sql);
$stmt->execute([$email]);

$user = $stmt->fetch();

if ($user) {
    $otp = random_int(100000, 999999);

    $_SESSION['reset_email'] = $email;
    $_SESSION['reset_otp'] = (string) $otp;
    $_SESSION['reset_otp_expires'] = time() + 600;
    unset($_SESSION['verified']);

    if (sendOTP($email, $otp)) {
        $_SESSION['reset_message'] = 'Verification code generated. Check your inbox, spam, or promotions folders.';
        header('Location: verify_otp.php');
        exit;
    }

    $_SESSION['reset_error'] = 'Unable to send the verification code. Please try again and then check logs/otp-mail.log.';
    header('Location: forgot-password.php');
    exit;
}

$_SESSION['reset_error'] = 'Email not found.';
header('Location: forgot-password.php');
exit;