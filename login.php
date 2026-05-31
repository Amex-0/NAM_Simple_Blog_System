<?php

require 'includes/db.php';
require 'includes/functions.php';
require_once 'includes/csrf.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        $message = 'Invalid security token.';
    } else {

        $identifier = sanitize($_POST['identifier'] ?? '');
        $password = $_POST['password'] ?? '';

        $stmt = $pdo->prepare(
            "SELECT * FROM users
            WHERE email = ? OR username = ?"
        );

        $stmt->execute([$identifier, $identifier]);

        $user = $stmt->fetch();

        if (
            $user &&
            password_verify(
                $password,
                $user['password']
            )
        ) {

            $requestStatus = null;
            if (($user['role'] ?? 'reader') === 'reader') {
                $requestStmt = $pdo->prepare(
                    "SELECT status
                    FROM author_requests
                    WHERE user_id = ?
                    ORDER BY created_at DESC
                    LIMIT 1"
                );
                $requestStmt->execute([(int) $user['id']]);
                $requestStatus = $requestStmt->fetchColumn() ?: null;
            }

            $_SESSION['user_id'] =
            $user['id'];

            $_SESSION['username'] =
            $user['username'];

            $_SESSION['role'] =
            $user['role'];

            if (in_array($user['role'], ['author', 'admin'], true)) {
                $redirectPath = 'admin/dashboard.php';
            } elseif ($requestStatus === 'pending') {
                $redirectPath = 'author-request-status.php';
            } elseif ($requestStatus === 'rejected') {
                $_SESSION['flash_notice'] = 'Your author request was rejected by admin.';
                $redirectPath = 'index.php';
            } else {
                $redirectPath = 'index.php';
            }

            header('Location: ' . BASE_URL . '/' . $redirectPath);
            exit();

        } else {

            $message = "Invalid credentials.";
        }
    }
}
?>

<?php include 'includes/header.php'; ?>

<section class="auth-shell">
    <form method="POST" class="auth-card auth-card--center">
        <?= csrf_field() ?>

        <div class="auth-card__header">
            <p class="eyebrow">Login</p>
            <h1>Login</h1>
        </div>

        <?php if (!empty($message)): ?>
            <p class="message message--error"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>

        <label>Email or Username</label>
        <input type="text" name="identifier" placeholder="Email or Username" autocomplete="username">

        <label>Password</label>
        <input type="password" name="password" placeholder="Password" autocomplete="current-password">

        <div class="auth-row">
            <label class="checkbox-field"><input type="checkbox" name="remember_me" value="1"> Remember me</label>
            <a href="forgot-password.php">Forgot password?</a>
        </div>

        <button type="submit">Login</button>

        <p class="auth-note">Register or <a href="register.php">Create Account</a></p>
    </form>
</section>

<?php include 'includes/footer.php'; ?>