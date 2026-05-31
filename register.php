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

        $username = sanitize($_POST['username'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $requestAuthorAccess = !empty($_POST['request_author_access']);
        $requestMessage = sanitize($_POST['author_request_message'] ?? '');

        if (
            empty($username) ||
            empty($email) ||
            empty($password) ||
            empty($confirmPassword)
        ) {

            $message = "All fields required.";
        } elseif ($password !== $confirmPassword) {

            $message = "Passwords do not match.";

        } else {

            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare(
                    "INSERT INTO users
                    (username, email, password, role)
                    VALUES (?, ?, ?, ?)"
                );

                $stmt->execute([
                    $username,
                    $email,
                    $hashedPassword,
                    'reader'
                ]);

                $userId = (int) $pdo->lastInsertId();

                if ($requestAuthorAccess) {
                    $_SESSION['user_id'] = $userId;
                    $_SESSION['username'] = $username;
                    $_SESSION['role'] = 'reader';

                    $requestStmt = $pdo->prepare(
                        "INSERT INTO author_requests (user_id, message, status)
                        VALUES (?, ?, 'pending')"
                    );
                    $requestStmt->execute([
                        $userId,
                        $requestMessage !== '' ? $requestMessage : null
                    ]);
                }

                $pdo->commit();

                if ($requestAuthorAccess) {
                    header("Location: " . BASE_URL . "/author-request-status.php");
                } else {
                    header("Location: " . BASE_URL . "/login.php");
                }
                exit();
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                if (stripos($e->getMessage(), 'duplicate') !== false) {
                    $message = 'Username or email already exists.';
                } else {
                    $message = 'Registration failed. Please try again.';
                }
            }
        }
    }
}
?>

<?php include 'includes/header.php'; ?>

<section class="auth-shell">
    <form method="POST" class="auth-card auth-card--center">
        <?= csrf_field() ?>

        <div class="auth-card__header">
            <p class="eyebrow">Create Account</p>
            <h1>Register</h1>
        </div>

        <?php if (!empty($message)): ?>
            <p class="message message--error"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>

        <label>Username</label>
        <input type="text" name="username" placeholder="Username" autocomplete="username">

        <label>Email</label>
        <input type="email" name="email" placeholder="Email" autocomplete="email">

        <label>Password</label>
        <input type="password" name="password" placeholder="Password" autocomplete="new-password">

        <label>Confirm Password</label>
        <input type="password" name="confirm_password" placeholder="Confirm Password" autocomplete="new-password">

        <label class="checkbox-field">
            <input type="checkbox" name="request_author_access" value="1" <?= !empty($_POST['request_author_access']) ? 'checked' : '' ?>>
            Request Author Access
        </label>

        <label>Author Request Message</label>
        <textarea name="author_request_message" placeholder="Optional message for the admin review"><?= htmlspecialchars($_POST['author_request_message'] ?? '') ?></textarea>

        <button type="submit">Register</button>

        <p class="auth-note">Already have an account? <a href="<?= BASE_URL ?>/login.php">Login</a></p>
    </form>
</section>

<?php include 'includes/footer.php'; ?>