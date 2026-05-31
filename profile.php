<?php

require 'includes/db.php';
require_once 'includes/csrf.php';
require_once 'includes/upload.php';
require_once 'includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/login.php');
    exit();
}

$stmt = $pdo->prepare(
    "SELECT *
    FROM users
    WHERE id = ?"
);
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

$postsCountStmt = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE author_id = ?");
$postsCountStmt->execute([$_SESSION['user_id']]);
$authorPostCount = (int) $postsCountStmt->fetchColumn();

$viewsCountStmt = $pdo->prepare(
    "SELECT COUNT(*)
    FROM post_views
    JOIN posts ON post_views.post_id = posts.id
    WHERE posts.author_id = ?"
);
$viewsCountStmt->execute([$_SESSION['user_id']]);
$authorViewCount = (int) $viewsCountStmt->fetchColumn();

$likesCountStmt = $pdo->prepare(
    "SELECT COUNT(*)
    FROM post_likes
    JOIN posts ON post_likes.post_id = posts.id
    WHERE posts.author_id = ?"
);
$likesCountStmt->execute([$_SESSION['user_id']]);
$authorLikeCount = (int) $likesCountStmt->fetchColumn();

$postsStmt = $pdo->prepare(
    "SELECT *
    FROM posts
    WHERE author_id = ?
    ORDER BY created_at DESC"
);
$postsStmt->execute([$_SESSION['user_id']]);
$posts = $postsStmt->fetchAll();

include 'includes/header.php';
?>

<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SESSION['user_id'])) {
    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        $flash = 'Invalid security token.';
    } else {
        $username = sanitize($_POST['username'] ?? $user['username']);
        $bio = sanitize($_POST['bio'] ?? $user['bio']);
        $website = sanitize($_POST['website'] ?? $user['website']);

        $profileImage = $user['profile_image'] ?? null;
        $uploaded = handleUpload($_FILES['profile_image'] ?? [], __DIR__ . '/uploads/profiles');
        if ($uploaded) {
            $profileImage = $uploaded;
        }

        $update = $pdo->prepare("UPDATE users SET username = ?, bio = ?, website = ?, profile_image = ? WHERE id = ?");
        $update->execute([$username, $bio ?: null, $website ?: null, $profileImage, $_SESSION['user_id']]);

        $_SESSION['username'] = $username;
        $flash = 'Profile updated.';

        // reload user
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
    }
}
?>

<section class="profile-shell">
    <section class="profile-hero">
        <div class="profile-card profile-card--cover">
            <div class="profile-card__top">
                <?php if (!empty($user['profile_image'])): ?>
                    <img class="profile-avatar" src="<?= BASE_URL ?>/uploads/profiles/<?= htmlspecialchars($user['profile_image']) ?>" alt="avatar">
                <?php else: ?>
                    <div class="profile-avatar profile-avatar--fallback"><?= strtoupper(substr($user['username'] ?? 'U', 0, 1)) ?></div>
                <?php endif; ?>

                <div class="profile-heading">
                    <p class="eyebrow">Profile</p>
                    <h1><?= htmlspecialchars($user['username'] ?? 'Profile') ?></h1>
                    <p class="hero-copy"><?= htmlspecialchars($user['bio'] ?? 'No bio yet.') ?></p>
                    <?php if (!empty($user['website'])): ?>
                        <p><a href="<?= htmlspecialchars($user['website']) ?>" target="_blank" rel="noreferrer"><?= htmlspecialchars($user['website']) ?></a></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="profile-stats">
                <div><strong><?= $authorPostCount ?></strong><span>Posts</span></div>
                <div><strong><?= $authorViewCount ?></strong><span>Views</span></div>
                <div><strong><?= $authorLikeCount ?></strong><span>Likes</span></div>
            </div>
        </div>
    </section>

    <?php if (!empty($flash)): ?>
        <p class="message message--success"><?= htmlspecialchars($flash) ?></p>
    <?php endif; ?>

    <section class="profile-grid">
        <div class="profile-card">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">Posts</p>
                    <h2>Authored Posts</h2>
                </div>
                <span class="muted"><?= $authorPostCount ?> total</span>
            </div>

            <?php if (empty($posts)): ?>
                <p class="muted">No posts yet.</p>
            <?php else: ?>
                <div class="grid-two profile-post-grid">
                    <?php foreach ($posts as $post): ?>
                        <?php $postCardClass = 'post-card--compact'; ?>
                        <?php include 'templates/post-card.php'; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <form method="POST" enctype="multipart/form-data" class="profile-card profile-form">
            <?= csrf_field() ?>

            <div class="section-heading">
                <div>
                    <p class="eyebrow">Edit</p>
                    <h2>Edit Profile</h2>
                </div>
            </div>

            <?php if (!empty($flash)): ?>
                <p class="message message--success"><?= htmlspecialchars($flash) ?></p>
            <?php endif; ?>

            <label>Username</label>
            <input type="text" name="username" value="<?= htmlspecialchars($user['username'] ?? '') ?>">

            <label>Bio</label>
            <textarea name="bio"><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>

            <label>Website</label>
            <input type="url" name="website" value="<?= htmlspecialchars($user['website'] ?? '') ?>">

            <label>Profile Image</label>
            <input type="file" name="profile_image" accept="image/*">

            <button type="submit">Save Profile</button>
        </form>
    </section>
</section>

<?php include 'includes/footer.php'; ?>